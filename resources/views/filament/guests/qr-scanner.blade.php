{{-- Gaya inline: kelas Tailwind aplikasi tidak ikut dikompilasi ke tema panel Filament. --}}
<div wire:ignore x-data="guestQrScanner(@js($expectedGuestId))" x-on:modal-closed.window="stop()"
    style="display: flex; flex-direction: column; align-items: center; gap: 1rem; text-align: center;">

    <div x-show="scanning" style="width: 100%; max-width: 22rem; overflow: hidden; border-radius: 0.75rem; background: #000;">
        <video x-ref="video" muted playsinline style="display: block; width: 100%;"></video>
    </div>

    <p x-show="scanning" style="font-size: 0.875rem; opacity: 0.7;">Arahkan kamera ke QR code tamu.</p>

    <p x-show="processing" x-cloak style="font-size: 0.875rem;">Memverifikasi...</p>

    <template x-if="result">
        <div role="status" style="width: 100%; padding: 1rem; border-radius: 0.75rem; border: 2px solid;"
            x-bind:style="{ borderColor: { success: '#16a34a', info: '#2563eb', danger: '#dc2626' }[result.status] }">
            <p style="font-weight: 700; font-size: 1.125rem;" x-text="result.title"></p>
            <p style="font-size: 0.875rem; margin-top: 0.25rem;" x-text="result.message"></p>
        </div>
    </template>

    <p x-show="error" x-cloak x-text="error" role="alert" style="font-size: 0.875rem; color: #dc2626;"></p>

    <div x-show="result || error" x-cloak>
        <x-filament::button type="button" icon="heroicon-o-arrow-path" x-on:click="start()">
            Scan Lagi
        </x-filament::button>
    </div>
</div>
