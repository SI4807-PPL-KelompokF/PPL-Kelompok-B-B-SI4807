```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi LHU</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            color: #1f2937;
        }

        .container {
            max-width: 650px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        h1 {
            margin-top: 0;
            text-align: center;
            color: #166534;
        }

        .status {
            margin: 25px 0;
            padding: 16px;
            text-align: center;
            color: #166534;
            background: #dcfce7;
            border: 1px solid #86efac;
            border-radius: 8px;
            font-size: 20px;
            font-weight: bold;
        }

        .info {
            margin-top: 20px;
        }

        .item {
            padding: 13px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .label {
            display: block;
            margin-bottom: 6px;
            color: #6b7280;
            font-size: 13px;
        }

        .value {
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .privacy {
            margin-top: 25px;
            padding: 13px;
            background: #f9fafb;
            border-radius: 8px;
            color: #6b7280;
            font-size: 13px;
            line-height: 1.6;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Verifikasi Laporan Hasil Uji</h1>

        <div class="status">
            ✓ LHU SAH
        </div>

        <p style="text-align: center;">
            Dokumen Laporan Hasil Uji berhasil diverifikasi.
            Integritas dokumen dinyatakan valid.
        </p>

        <div class="info">
            <div class="item">
                <span class="label">Nomor Tiket</span>
                <span class="value">
                    {{ $tiket->nomor_tiket }}
                </span>
            </div>

            <div class="item">
                <span class="label">Instrumen</span>
                <span class="value">
                    {{ $tiket->instrumen ?? '-' }}
                </span>
            </div>

            <div class="item">
                <span class="label">Versi Dokumen</span>
                <span class="value">
                    v{{ $dokumen->versi }}
                </span>
            </div>

            <div class="item">
                <span class="label">Tanggal Terbit</span>
                <span class="value">
                    {{ $dokumen->created_at
                        ? $dokumen->created_at->format('d-m-Y')
                        : '-' }}
                </span>
            </div>

            <div class="item">
                <span class="label">Potongan SHA-256</span>
                <span class="value">
                    {{ $potonganChecksum }}
                </span>
            </div>
        </div>

        <div class="privacy">
            Informasi ini hanya digunakan untuk memverifikasi keaslian
            dan integritas dokumen. File LHU dan informasi pribadi
            pemohon tidak ditampilkan pada halaman publik ini.
        </div>
    </div>
</body>
</html>
```