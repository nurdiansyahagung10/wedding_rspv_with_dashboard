<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Guests\Actions\GuestActions;
use App\Filament\Resources\Guests\Concerns\VerifiesGuestQr;
use App\Filament\Resources\Guests\GuestResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    use VerifiesGuestQr;

    protected function getHeaderActions(): array
    {
        return [
            GuestActions::scanQr(),
            Action::make('guests')
                ->label('Daftar Tamu')
                ->icon(Heroicon::OutlinedUsers)
                ->color('gray')
                ->url(fn (): string => GuestResource::getUrl('index')),
            Action::make('createGuest')
                ->label('Tambah Tamu')
                ->icon(Heroicon::OutlinedPlus)
                ->color('gray')
                ->visible(fn (): bool => GuestResource::canCreate())
                ->url(fn (): string => GuestResource::getUrl('create')),
        ];
    }
}
