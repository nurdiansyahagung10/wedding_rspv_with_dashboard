<?php

namespace App\Filament\Resources\Guests\Pages;

use App\Filament\Resources\Guests\Actions\GuestActions;
use App\Filament\Resources\Guests\Concerns\VerifiesGuestQr;
use App\Filament\Resources\Guests\GuestResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditGuest extends EditRecord
{
    use VerifiesGuestQr {
        checkInByQr as private verifyGuestQr;
    }

    protected static string $resource = GuestResource::class;

    /**
     * @return array{status: string, title: string, message: string}
     */
    public function checkInByQr(string $code, ?int $expectedGuestId = null): array
    {
        $result = $this->verifyGuestQr($code, $expectedGuestId);

        // Supaya tombol di header langsung mengikuti status check-in terbaru.
        $this->getRecord()->refresh();

        return $result;
    }

    protected function getHeaderActions(): array
    {
        return [
            GuestActions::back(fn (): string => GuestResource::getUrl('index')),
            GuestActions::verifyQr(),
            GuestActions::confirmAttendance(),
            GuestActions::cancelAttendance(),
            GuestActions::viewInvitation(),
            DeleteAction::make()
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn () => ! auth()->user()->isStaff()),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return GuestResource::getUrl('index');
    }
}
