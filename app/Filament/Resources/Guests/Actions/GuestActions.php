<?php

namespace App\Filament\Resources\Guests\Actions;

use App\Models\Guest;
use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class GuestActions
{
    public static function back(Closure $url, string $label = 'Kembali'): Action
    {
        return Action::make('back')
            ->label($label)
            ->icon(Heroicon::OutlinedArrowLeft)
            ->color('gray')
            ->url($url);
    }

    /** Scan langsung tanpa memilih tamu. Halamannya wajib memakai trait VerifiesGuestQr. */
    public static function scanQr(): Action
    {
        return Action::make('scanQr')
            ->label('Scan QR')
            ->icon(Heroicon::OutlinedQrCode)
            ->modalHeading('Scan QR Tamu')
            ->modalWidth('md')
            ->modalContent(fn () => view('filament.guests.qr-scanner', ['expectedGuestId' => null]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    public static function verifyQr(): Action
    {
        return Action::make('verifyQr')
            ->label('Verifikasi')
            ->icon(Heroicon::OutlinedQrCode)
            ->visible(fn (Guest $record): bool => $record->is_private_cat)
            ->modalHeading(fn (Guest $record): string => 'Verifikasi '.$record->name)
            ->modalWidth('md')
            ->modalContent(fn (Guest $record) => view('filament.guests.qr-scanner', ['expectedGuestId' => $record->id]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    public static function confirmAttendance(): Action
    {
        return Action::make('confirmAttendance')
            ->label('Konfirmasi Hadir')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            // Tamu Lantai 2 check-in lewat tombol "Verifikasi" (scan QR).
            ->visible(fn (Guest $record): bool => ! $record->is_private_cat && ! $record->is_checked_in)
            ->successNotificationTitle('Kehadiran dikonfirmasi')
            ->action(function (Guest $record, Action $action): void {
                $record->update(['is_checked_in' => true, 'checked_in_at' => now()]);
                $action->success();
            });
    }

    public static function cancelAttendance(): Action
    {
        return Action::make('cancelAttendance')
            ->label('Batalkan Check-in')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->requiresConfirmation()
            ->visible(fn (Guest $record): bool => $record->is_checked_in)
            ->successNotificationTitle('Check-in dibatalkan')
            ->action(function (Guest $record, Action $action): void {
                $record->update(['is_checked_in' => false, 'checked_in_at' => null]);
                $action->success();
            });
    }

    public static function viewInvitation(): Action
    {
        return Action::make('viewInvitation')
            ->label('Lihat Undangan')
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->visible(fn (): bool => ! auth()->user()->isStaff())
            ->url(fn (Guest $record): string => rtrim(env('APP_DOMAIN_URL') ?: url('/'), '/').'/'.$record->uuid)
            ->openUrlInNewTab();
    }
}
