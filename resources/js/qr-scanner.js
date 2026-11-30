import QrScanner from 'qr-scanner';

// Dipakai modal "Scan QR" di panel admin: x-data="guestQrScanner(expectedGuestId)".
window.guestQrScanner = (expectedGuestId = null) => ({
    scanner: null,
    scanning: false,
    processing: false,
    result: null,
    error: null,

    init() {
        this.$nextTick(() => this.start());
    },

    async start() {
        this.stop();
        this.result = null;
        this.error = null;

        if (!window.isSecureContext) {
            this.error = 'Kamera hanya bisa dibuka lewat HTTPS atau localhost.';
            return;
        }

        const scanner = new QrScanner(this.$refs.video, ({ data }) => this.verify(data), {
            preferredCamera: 'environment',
            highlightScanRegion: true,
            returnDetailedScanResult: true,
        });
        this.scanner = scanner;
        this.scanning = true;

        try {
            await scanner.start();
        } catch (e) {
            // Modal sudah ditutup selagi menunggu izin kamera.
            if (this.scanner !== scanner) return;

            this.stop();
            this.error = 'Kamera tidak bisa dibuka. Pastikan izin kamera sudah diberikan di browser.';
        }
    },

    async verify(code) {
        if (this.processing) return;

        this.processing = true;
        this.stop();

        try {
            this.result = await this.$wire.checkInByQr(code, expectedGuestId);
        } catch (e) {
            this.error = 'Gagal memverifikasi QR. Silakan coba lagi.';
        } finally {
            this.processing = false;
        }
    },

    stop() {
        this.scanning = false;
        this.scanner?.destroy();
        this.scanner = null;
    },

    destroy() {
        this.stop();
    },
});
