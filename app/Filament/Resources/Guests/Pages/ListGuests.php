<?php

namespace App\Filament\Resources\Guests\Pages;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Guests\Actions\GuestActions;
use App\Filament\Resources\Guests\Concerns\VerifiesGuestQr;
use App\Filament\Resources\Guests\GuestResource;
use Auth;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListGuests extends ListRecords
{
    use VerifiesGuestQr;

    protected static string $resource = GuestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            GuestActions::scanQr(),
            CreateAction::make()
                ->label('Tambah Tamu')
                ->icon(Heroicon::OutlinedPlus)
                ->color('gray')
                ->visible(fn() => !Auth::user()->isStaff())
        ];
    }
}
