<?php

namespace App\Models;

use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\Output\QRMarkupSVG;
use Illuminate\Support\Str;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;



#[Fillable(['name', 'is_private_cat', 'is_attending', 'wishes', 'amount_of_guest', 'uuid', 'is_checked_in', 'checked_in_at'])]
class Guest extends Model
{
    protected function casts(): array
    {
        return [
            'is_checked_in' => 'boolean',
            'checked_in_at' => 'datetime',
        ];
    }

    /** QR masuk hanya untuk tamu private (Lantai 2) yang sudah konfirmasi hadir. */
    public function hasEntryQr(): bool
    {
        return $this->is_private_cat && $this->has_answer && $this->is_attending;
    }

    /** Gambar QR (data URI SVG) berisi uuid tamu, atau null jika tamu belum berhak. */
    public function entryQrDataUri(): ?string
    {
        if (! $this->hasEntryQr()) {
            return null;
        }

        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
        ]);

        return (new QRCode($options))->render($this->uuid);
    }

    /** Tandai tamu sebagai sudah RSVP & hadir agar QR-nya sah di scanner. */
    public function grantEntryQr(): void
    {
        $this->forceFill([
            'has_answer' => true,
            'is_attending' => true,
            'amount_of_guest' => max(1, (int) $this->amount_of_guest),
        ])->save();
    }

    /** Nama berkas unduhan QR, mis. "qr-lantai2-budi-santoso-12.png". */
    public function entryQrFilename(): string
    {
        return 'qr-lantai2-' . Str::slug($this->name ?: 'tamu') . '-' . $this->id . '.png';
    }

    /** PNG siap kirim: QR di atas, nama tamu di bawahnya. Null jika tamu belum berhak. */
    public function entryQrPng(): ?string
    {
        if (! $this->hasEntryQr()) {
            return null;
        }

        $qr = (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => false,
            'scale' => 10,
            'quietzoneSize' => 4,
        ])))->render($this->uuid);

        $qrImage = imagecreatefromstring($qr);
        $size = imagesx($qrImage);

        $canvas = imagecreatetruecolor($size, $size + 70);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        $black = imagecolorallocate($canvas, 0, 0, 0);
        imagefill($canvas, 0, 0, $white);
        imagecopy($canvas, $qrImage, 0, 0, 0, 0, $size, $size);

        $lines = [
            Str::limit(Str::ascii($this->name), 40, '...'),
            'Lantai 2 Gedung - ' . max(1, (int) $this->amount_of_guest) . ' orang',
        ];
        foreach ($lines as $i => $line) {
            $font = $i === 0 ? 5 : 4;
            $x = (int) max(0, ($size - imagefontwidth($font) * strlen($line)) / 2);
            imagestring($canvas, $font, $x, $size + 10 + $i * 26, $line, $black);
        }

        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }
}
