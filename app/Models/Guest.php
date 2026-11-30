<?php

namespace App\Models;

use chillerlan\QRCode\Output\QRMarkupSVG;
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
}
