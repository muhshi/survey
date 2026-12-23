@php
    /** @var \App\Models\Survey $survey */
    $publicUrl = $survey->getPublicUrl();
    $qrDataUri = $survey->getQrCodeDataUri();
    $downloadName = \Illuminate\Support\Str::slug($survey->title ?: 'qr-survei').'-qr.png';
@endphp

<div
    class="space-y-5 text-center"
    x-data="{
        downloadPng() {
            const img = new Image();
            img.onload = () => {
                const canvas = document.createElement('canvas');
                const size = 900;
                const pad = 60;
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, size, size);
                ctx.drawImage(img, pad, pad, size - pad * 2, size - pad * 2);
                const link = document.createElement('a');
                link.download = @js($downloadName);
                link.href = canvas.toDataURL('image/png');
                link.click();
            };
            img.src = @js($qrDataUri);
        },
        printPoster() {
            const win = window.open('', '_blank', 'width=720,height=900');
            if (!win) return;
            const title = @js($survey->title);
            const url = @js($publicUrl);
            const qr = @js($qrDataUri);
            win.document.write(`
                <!DOCTYPE html>
                <html lang='id'>
                <head>
                    <meta charset='UTF-8'>
                    <title>Poster QR - ${title}</title>
                    <style>
                        * { box-sizing: border-box; }
                        body { font-family: system-ui, -apple-system, sans-serif; margin: 0; padding: 32px; display: flex; justify-content: center; align-items: center; min-height: 100vh; background: #f8fafc; color: #0f172a; }
                        .poster { width: 100%; max-width: 520px; background: #ffffff; border: 2px solid #e2e8f0; border-radius: 24px; padding: 40px 32px; text-align: center; }
                        .inst { font-size: 13px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #0284c7; margin-bottom: 8px; }
                        h1 { font-size: 24px; font-weight: 800; margin: 0 0 10px 0; line-height: 1.25; }
                        .sub { font-size: 14px; color: #475569; margin: 0 0 24px 0; }
                        .qr-box { display: inline-block; padding: 18px; border: 2px dashed #bae6fd; border-radius: 20px; background: #ffffff; margin-bottom: 20px; }
                        .qr-box img { width: 280px; height: 280px; display: block; }
                        .url { font-family: monospace; font-size: 12px; color: #0369a1; background: #f0f9ff; padding: 8px 14px; border-radius: 8px; word-break: break-all; display: inline-block; }
                        .foot { margin-top: 22px; font-size: 12px; color: #64748b; }
                        @media print {
                            body { background: #fff; padding: 0; }
                            .poster { border-color: #cbd5e1; box-shadow: none; }
                        }
                    </style>
                </head>
                <body>
                    <div class='poster'>
                        <div class='inst'>Badan Pusat Statistik Kabupaten Demak</div>
                        <h1>${title}</h1>
                        <p class='sub'>Scan QR Code di bawah ini menggunakan kamera HP untuk mengisi formulir.</p>
                        <div class='qr-box'><img src='${qr}' alt='QR Code'></div>
                        <div><span class='url'>${url}</span></div>
                        <div class='foot'>Terima kasih atas kunjungan dan partisipasi Anda.</div>
                    </div>
                    <script>window.onload = () => { window.print(); };<\/script>
                </body>
                </html>
            `);
            win.document.close();
        }
    }"
>
    <div class="mx-auto inline-flex flex-col items-center rounded-2xl border border-gray-200 bg-white p-5 shadow-xs">
        <img
            src="{{ $qrDataUri }}"
            alt="QR Code {{ $survey->title }}"
            class="h-60 w-60 object-contain"
        />
    </div>

    <div class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-xs font-mono text-sky-700 break-all dark:border-gray-700 dark:bg-gray-800 dark:text-sky-300">
        {{ $publicUrl }}
    </div>

    <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
        <button
            type="button"
            x-on:click="downloadPng()"
            class="inline-flex items-center gap-2 rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-sky-700 cursor-pointer"
        >
            <x-filament::icon icon="heroicon-o-arrow-down-tray" class="h-4 w-4" />
            Unduh PNG
        </button>

        <button
            type="button"
            x-on:click="printPoster()"
            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer"
        >
            <x-filament::icon icon="heroicon-o-printer" class="h-4 w-4" />
            Cetak Poster Meja
        </button>
    </div>
</div>
