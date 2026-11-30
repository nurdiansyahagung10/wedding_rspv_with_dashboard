<?php

namespace App\Filament\Resources\Guests\Concerns;

use App\Models\Guest;
use Filament\Notifications\Notification;

/** Dipakai halaman yang membuka modal scanner QR. */
trait VerifiesGuestQr
{
    /**
     * Verifikasi tamu dari isi QR code: scan pertama sekaligus check-in, scan
     * berikutnya hanya memastikan QR itu milik tamu undangan. Jika $expectedGuestId diisi (tombol
     * "Verifikasi" di baris tabel), QR harus milik tamu tersebut.
     *
     * @return array{status: string, title: string, message: string}
     */
    public function checkInByQr(string $code, ?int $expectedGuestId = null): array
    {
        $result = $this->resolveCheckIn(trim($code), $expectedGuestId);

        Notification::make()
            ->title($result['title'])
            ->body(e($result['message']))
            ->status($result['status'])
            ->send();

        return $result;
    }

    /**
     * @return array{status: string, title: string, message: string}
     */
    private function resolveCheckIn(string $code, ?int $expectedGuestId): array
    {
        $guest = Guest::where('uuid', $code)->first();

        if (! $guest) {
            return $this->checkInResult('danger', 'QR tidak dikenali', 'QR code ini tidak terdaftar sebagai tamu undangan.');
        }

        if ($expectedGuestId !== null && $guest->id !== $expectedGuestId) {
            return $this->checkInResult('danger', 'QR tidak cocok', "QR ini milik {$guest->name}, bukan tamu yang dipilih.");
        }

        if (! $guest->is_private_cat) {
            return $this->checkInResult('danger', 'QR tidak berlaku', "{$guest->name} bukan tamu area Lantai 2.");
        }

        if ($guest->is_checked_in) {
            return $this->verifiedResult($guest);
        }

        if (! $guest->hasEntryQr()) {
            return $this->checkInResult('danger', 'QR tidak berlaku', "{$guest->name} belum mengonfirmasi akan hadir.");
        }

        // Update bersyarat supaya dua petugas yang scan bersamaan tidak sama-sama berhasil.
        $checkedIn = Guest::whereKey($guest->id)
            ->where('is_checked_in', false)
            ->update(['is_checked_in' => true, 'checked_in_at' => now()]);

        // Keduluan petugas lain di antara pengecekan dan update.
        if (! $checkedIn) {
            return $this->verifiedResult($guest->refresh());
        }

        return $this->checkInResult('success', 'Check-in berhasil', "{$guest->name} — {$guest->amount_of_guest} orang, Lantai 2 Gedung.");
    }

    /**
     * @return array{status: string, title: string, message: string}
     */
    private function verifiedResult(Guest $guest): array
    {
        $time = $guest->checked_in_at?->format('d M Y H:i') ?? '-';

        return $this->checkInResult('info', 'Tamu terverifikasi', "{$guest->name} adalah tamu undangan. Sudah check-in pada {$time}.");
    }

    /**
     * @return array{status: string, title: string, message: string}
     */
    private function checkInResult(string $status, string $title, string $message): array
    {
        return compact('status', 'title', 'message');
    }
}
