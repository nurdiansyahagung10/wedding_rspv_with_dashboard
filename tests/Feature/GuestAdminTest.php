<?php

use App\Filament\Resources\Guests\Pages\CreateGuest;
use App\Filament\Widgets\GuestLocationChart;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('saves the wishes entered on the create guest form', function () {
    Livewire::test(CreateGuest::class)
        ->fillForm(['name' => 'Tamu Baru', 'wishes' => 'Selamat berbahagia'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Guest::sole()->wishes)->toBe('Selamat berbahagia');
});

it('counts attending pax under the matching area', function () {
    foreach ([[false, 3], [true, 2]] as [$private, $pax]) {
        (new Guest)->forceFill([
            'name' => 'Tamu',
            'uuid' => (string) Str::uuid(),
            'is_private_cat' => $private,
            'is_attending' => true,
            'amount_of_guest' => $pax,
        ])->save();
    }

    $data = (fn (): array => $this->getData())->call(new GuestLocationChart);

    expect(array_combine($data['labels'], array_map('intval', $data['datasets'][0]['data'])))->toBe([
        'Area Tenda (Lantai Dasar)' => 3,
        'Lantai 2 Gedung' => 2,
    ]);
});
