<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Guests\Pages\EditGuest;
use App\Filament\Resources\Guests\Pages\ListGuests;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeGuest(array $attributes = []): Guest
{
    $guest = new Guest;
    $guest->forceFill([
        'name' => 'Tamu Uji',
        'uuid' => (string) Str::uuid(),
        'is_private_cat' => true,
        'has_answer' => true,
        'is_attending' => true,
        ...$attributes,
    ])->save();

    return $guest->refresh();
}

function actingAsStaff(): void
{
    test()->actingAs(User::factory()->create(['role' => 'staff']));
}

it('returns a QR after a private guest confirms attendance', function () {
    $guest = makeGuest(['has_answer' => false]);

    $this->putJson(route('Guest.update', $guest->uuid), ['is_attending' => '1', 'amount_of_guest' => 2])
        ->assertOk()
        ->assertJsonPath('data.qr', fn (?string $qr) => str_starts_with((string) $qr, 'data:image/svg+xml;base64,'));
});

it('returns no QR when the guest is not entitled to one', function (bool $private, string $attending) {
    $guest = makeGuest(['is_private_cat' => $private, 'has_answer' => false]);

    $this->putJson(route('Guest.update', $guest->uuid), ['is_attending' => $attending, 'amount_of_guest' => 1])
        ->assertOk()
        ->assertJsonPath('data.qr', null);
})->with([
    'regular guest' => [false, '1'],
    'private guest not attending' => [true, '0'],
]);

it('does not let a guest be updated through its sequential id', function () {
    $guest = makeGuest(['wishes' => 'Asli']);

    $this->putJson("/rsvp/guest/{$guest->id}/update", ['is_attending' => '0', 'wishes' => 'Diubah'])
        ->assertNotFound()
        ->assertJsonMissing(['uuid' => $guest->uuid]);

    expect($guest->refresh()->wishes)->toBe('Asli')
        ->and((bool) $guest->is_attending)->toBeTrue();
});

it('shows the QR on the invitation page only for a confirmed private guest', function () {
    $this->withoutVite();

    $this->get(route('Guest.index', makeGuest()->uuid))
        ->assertOk()
        ->assertSee('data:image/svg+xml;base64,', false);

    $this->get(route('Guest.index', makeGuest(['is_private_cat' => false])->uuid))
        ->assertOk()
        ->assertDontSee('entryQrBox', false);
});

it('checks a guest in on the first scan and only verifies afterwards', function () {
    actingAsStaff();
    $guest = makeGuest();

    $page = Livewire::test(ListGuests::class)->call('checkInByQr', $guest->uuid);

    expect($guest->refresh()->is_checked_in)->toBeTrue()
        ->and($guest->checked_in_at)->not->toBeNull();

    $checkedInAt = $guest->checked_in_at;
    $this->travel(5)->minutes();
    $page->call('checkInByQr', $guest->uuid, $guest->id)->assertNotified('Tamu terverifikasi');

    expect($guest->refresh()->checked_in_at->equalTo($checkedInAt))->toBeTrue();
});

it('rejects a QR that must not check anyone in', function (array $attributes, string $title) {
    actingAsStaff();
    $guest = makeGuest($attributes);

    Livewire::test(ListGuests::class)
        ->call('checkInByQr', $guest->uuid)
        ->assertNotified($title);

    expect($guest->refresh()->is_checked_in)->toBeFalse();
})->with([
    'regular guest' => [['is_private_cat' => false], 'QR tidak berlaku'],
    'confirmation withdrawn' => [['has_answer' => false], 'QR tidak berlaku'],
    'not attending' => [['is_attending' => false], 'QR tidak berlaku'],
]);

it('replaces manual confirmation with QR verification for private guests', function () {
    actingAsStaff();
    $private = makeGuest();
    $checkedIn = makeGuest(['is_checked_in' => true, 'checked_in_at' => now()]);
    $regular = makeGuest(['is_private_cat' => false]);

    Livewire::test(ListGuests::class)
        ->assertTableActionHidden('confirmAttendance', $private)
        ->assertTableActionVisible('verifyQr', $private)
        ->assertTableActionVisible('verifyQr', $checkedIn)
        ->assertTableActionVisible('confirmAttendance', $regular)
        ->assertTableActionHidden('verifyQr', $regular)
        ->callTableBulkAction('bulkConfirmAttendance', [$private, $regular]);

    expect($private->refresh()->is_checked_in)->toBeFalse()
        ->and($regular->refresh()->is_checked_in)->toBeTrue();
});

it('offers back and check-in actions on the edit page', function () {
    actingAsStaff();
    $guest = makeGuest();

    Livewire::test(EditGuest::class, ['record' => $guest->id])
        ->assertActionVisible('back')
        ->assertActionVisible('verifyQr')
        ->assertActionHidden('confirmAttendance')
        ->assertActionHidden('cancelAttendance')
        ->assertActionHidden('viewInvitation')
        ->assertActionHidden('delete')
        ->call('checkInByQr', $guest->uuid, $guest->id)
        ->assertActionVisible('cancelAttendance')
        ->callAction('cancelAttendance');

    expect($guest->refresh()->is_checked_in)->toBeFalse();
});

it('scans straight from the dashboard', function () {
    actingAsStaff();
    $guest = makeGuest();

    Livewire::test(Dashboard::class)
        ->assertActionHidden('createGuest')
        ->mountAction('scanQr')
        ->assertMountedActionModalSeeHtml('guestQrScanner(null)')
        ->call('checkInByQr', $guest->uuid);

    expect($guest->refresh()->is_checked_in)->toBeTrue();
});

it('rejects an unknown QR', function () {
    actingAsStaff();

    Livewire::test(ListGuests::class)
        ->call('checkInByQr', 'bukan-uuid')
        ->assertNotified('QR tidak dikenali');
});

it('rejects another guest\'s QR when verifying a specific row', function () {
    actingAsStaff();
    $selected = makeGuest();
    $other = makeGuest();

    Livewire::test(ListGuests::class)
        ->call('checkInByQr', $other->uuid, $selected->id)
        ->assertNotified('QR tidak cocok');

    expect($selected->refresh()->is_checked_in)->toBeFalse()
        ->and($other->refresh()->is_checked_in)->toBeFalse();
});

it('opens the scanner from the header and from a guest row', function () {
    actingAsStaff();
    $guest = makeGuest();

    Livewire::test(ListGuests::class)
        ->mountAction('scanQr')
        ->assertMountedActionModalSeeHtml('guestQrScanner(null)')
        ->unmountAction()
        ->mountTableAction('verifyQr', $guest)
        ->assertMountedActionModalSeeHtml("guestQrScanner({$guest->id})");
});

it('lets an admin download a QR PNG and marks the guest as attending', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $guest = makeGuest(['has_answer' => false, 'is_attending' => false]);

    Livewire::test(ListGuests::class)
        ->callTableAction('downloadQr', $guest)
        ->assertFileDownloaded($guest->entryQrFilename());

    expect($guest->refresh()->hasEntryQr())->toBeTrue();
});

it('bulk downloads a QR zip for selected private guests only', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $private = makeGuest(['has_answer' => false, 'is_attending' => false]);
    $regular = makeGuest(['is_private_cat' => false, 'has_answer' => false, 'is_attending' => false]);

    Livewire::test(ListGuests::class)
        ->callTableBulkAction('bulkDownloadQr', [$private, $regular])
        ->assertFileDownloaded('qr-tamu-lantai2.zip');

    expect($private->refresh()->hasEntryQr())->toBeTrue()
        ->and((bool) $regular->refresh()->has_answer)->toBeFalse();
});

it('hides QR download from staff', function () {
    actingAsStaff();
    $guest = makeGuest();

    Livewire::test(ListGuests::class)->assertTableActionHidden('downloadQr', $guest);
});

it('shows readable indicator chips for active filters', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    makeGuest();

    Livewire::test(ListGuests::class)
        ->filterTable('is_private_cat', 1)
        ->filterTable('has_answer', true)
        ->assertSee('Lokasi: Lantai 2 Gedung')
        ->assertSee('RSVP: Sudah');
});

it('filters guests by attendance status', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $yes = makeGuest(['name' => 'Hadir Satu']);
    $no = makeGuest(['name' => 'Absen Dua', 'is_attending' => false]);

    Livewire::test(ListGuests::class)
        ->filterTable('is_attending', 1)
        ->assertCanSeeTableRecords([$yes])
        ->assertCanNotSeeTableRecords([$no]);
});
