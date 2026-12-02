<?php

namespace App\Filament\Resources\Guests\Actions;

use App\Models\Guest;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use ZipArchive;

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
            ->modalContent(fn() => view('filament.guests.qr-scanner', ['expectedGuestId' => null]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    public static function verifyQr(): Action
    {
        return Action::make('verifyQr')
            ->label('Verifikasi')
            ->icon(Heroicon::OutlinedQrCode)
            ->visible(fn(Guest $record): bool => $record->is_private_cat)
            ->modalHeading(fn(Guest $record): string => 'Verifikasi ' . $record->name)
            ->modalWidth('md')
            ->modalContent(fn(Guest $record) => view('filament.guests.qr-scanner', ['expectedGuestId' => $record->id]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    /** Unduh QR satu tamu Lantai 2; sekaligus menandai RSVP & hadir jika belum. */
    public static function downloadQr(): Action
    {
        return Action::make('downloadQr')
            ->label('Unduh QR')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('warning')
            ->visible(fn(Guest $record): bool => $record->is_private_cat && !auth()->user()->isStaff())
            ->requiresConfirmation(fn(Guest $record): bool => !$record->hasEntryQr())
            ->modalHeading(fn(Guest $record): string => 'Buat QR untuk ' . $record->name . '?')
            ->modalDescription('Tamu ini akan ditandai Sudah RSVP dan Akan Hadir supaya QR-nya sah di scanner.')
            ->action(function (Guest $record) {
                $record->hasEntryQr() || $record->grantEntryQr();

                return response()->streamDownload(
                    fn() => print($record->entryQrPng()),
                    $record->entryQrFilename(),
                    ['Content-Type' => 'image/png'],
                );
            });
    }

    /** Unduh QR semua tamu Lantai 2 yang dicentang (ZIP), sekaligus menandai RSVP & hadir. */
    public static function bulkDownloadQr(): BulkAction
    {
        return BulkAction::make('bulkDownloadQr')
            ->label('Unduh QR (ZIP)')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('warning')
            ->visible(fn(): bool => !auth()->user()->isStaff())
            ->requiresConfirmation()
            ->modalHeading('Unduh QR tamu terpilih?')
            ->modalDescription('Hanya tamu Lantai 2 yang dibuatkan QR. Mereka akan ditandai Sudah RSVP dan Akan Hadir.')
            ->action(function (Collection $records) {
                $eligible = $records->where('is_private_cat', true);

                if ($eligible->isEmpty()) {
                    Notification::make()->title('Tidak ada tamu Lantai 2 yang dipilih')->warning()->send();

                    return null;
                }

                $skipped = $records->count() - $eligible->count();
                $path = tempnam(sys_get_temp_dir(), 'qr');
                $zip = new ZipArchive;
                $zip->open($path, ZipArchive::OVERWRITE);

                foreach ($eligible as $guest) {
                    $guest->hasEntryQr() || $guest->grantEntryQr();
                    $zip->addFromString($guest->entryQrFilename(), $guest->entryQrPng());
                }
                $zip->close();

                Notification::make()
                    ->title($eligible->count() . ' QR diunduh')
                    ->body($skipped ? "{$skipped} tamu Area Tenda dilewati (tidak memakai QR)." : null)
                    ->success()
                    ->send();

                return response()->download($path, 'qr-tamu-lantai2.zip')->deleteFileAfterSend(true);
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function confirmAttendance(): Action
    {
        return Action::make('confirmAttendance')
            ->label('Konfirmasi Hadir')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            // Tamu Lantai 2 check-in lewat tombol "Verifikasi" (scan QR).
            ->visible(fn(Guest $record): bool => !$record->is_checked_in)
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
            ->visible(fn(Guest $record): bool => $record->is_checked_in)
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
            ->visible(fn(): bool => !auth()->user()->isStaff())
            ->url(fn(Guest $record): string => rtrim(env('APP_DOMAIN_URL') ?: url('/'), '/') . '/' . $record->uuid)
            ->openUrlInNewTab();
    }
}
