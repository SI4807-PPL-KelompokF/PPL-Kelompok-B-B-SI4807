
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">

    <title>Verifikasi LHU</title>

    <link href="{{ asset(mix('css/app.css')) }}" rel="stylesheet">
    <script src="{{ asset(mix('js/app.js')) }}" defer></script>
</head>

<body class="min-h-full bg-gray-100 px-4 py-10 text-gray-900 dark:bg-gray-950 dark:text-gray-100">

    <main class="mx-auto my-6 w-full max-w-2xl rounded-2xl bg-white p-6 shadow-lg sm:p-10 dark:bg-gray-900">

        {{-- Judul halaman --}}
        <header>
            <h1 class="text-center text-2xl font-bold text-green-700 sm:text-3xl dark:text-green-400">
                Verifikasi Laporan Hasil Uji
            </h1>
        </header>

        {{-- Status verifikasi --}}
        <section
            class="my-8 rounded-xl border border-green-300 bg-green-50 px-4 py-5 text-center text-lg font-bold text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-300"
            aria-label="Status verifikasi: LHU sah"
        >
            <span aria-hidden="true">&#10003;</span>
            LHU SAH
        </section>

        <p class="text-center leading-relaxed text-gray-600 dark:text-gray-300">
            Dokumen Laporan Hasil Uji berhasil diverifikasi.
            Integritas dokumen dinyatakan valid.
        </p>

        {{-- Informasi dokumen --}}
        <section class="mt-8" aria-label="Informasi verifikasi dokumen">

            {{-- Nomor tiket --}}
            <div class="border-b border-gray-200 py-4 dark:border-gray-700">
                <span class="mb-1 block text-sm text-gray-500 dark:text-gray-400">
                    Nomor Tiket
                </span>
                <span class="break-words font-semibold">
                    {{ $tiket->nomor_tiket }}
                </span>
            </div>

            {{-- Instrumen --}}
            <div class="border-b border-gray-200 py-4 dark:border-gray-700">
                <span class="mb-1 block text-sm text-gray-500 dark:text-gray-400">
                    Instrumen
                </span>
                <span class="break-words font-semibold">
                    {{ $tiket->instrumen ?? '-' }}
                </span>
            </div>

            {{-- Versi dokumen --}}
            <div class="border-b border-gray-200 py-4 dark:border-gray-700">
                <span class="mb-1 block text-sm text-gray-500 dark:text-gray-400">
                    Versi Dokumen
                </span>
                <span class="font-semibold">
                    v{{ $dokumen->versi }}
                </span>
            </div>

            {{-- Tanggal terbit --}}
            <div class="border-b border-gray-200 py-4 dark:border-gray-700">
                <span class="mb-1 block text-sm text-gray-500 dark:text-gray-400">
                    Tanggal Terbit
                </span>
                <span class="font-semibold">
                    {{ $dokumen->created_at
                        ? $dokumen->created_at->format('d-m-Y')
                        : '-' }}
                </span>
            </div>

            {{-- Potongan checksum --}}
            <div class="py-4">
                <span class="mb-1 block text-sm text-gray-500 dark:text-gray-400">
                    Potongan SHA-256
                </span>
                <span class="break-all font-mono text-sm font-semibold">
                    {{ $potonganChecksum }}
                </span>
            </div>

        </section>

        {{-- Informasi privasi --}}
        <footer class="mt-6 rounded-xl bg-gray-100 p-4 text-sm leading-relaxed text-gray-600 dark:bg-gray-800 dark:text-gray-300">
            Informasi ini hanya digunakan untuk memverifikasi keaslian
            dan integritas dokumen. File LHU dan informasi pribadi
            pemohon tidak ditampilkan pada halaman publik ini.
        </footer>

    </main>

</body>
</html>
