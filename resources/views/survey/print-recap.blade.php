<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekap - {{ $survey->title }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            margin: 0;
            padding: 24px 16px;
        }

        .heading-font {
            font-family: 'Outfit', sans-serif;
        }

        .sheet {
            max-width: 1120px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 28px 32px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        }

        .recap-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }

        .recap-table th,
        .recap-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            vertical-align: middle;
        }

        .recap-table th {
            background: #f8fafc;
            color: #1e293b;
            font-weight: 700;
            text-align: left;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .recap-table tbody tr:nth-child(even) {
            background: #fcfdff;
        }

        .recap-table tbody tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .sig-cell {
            text-align: center;
            min-width: 130px;
            background: #ffffff !important;
        }

        .sig-img {
            max-height: 52px;
            max-width: 140px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: inline-block;
            vertical-align: middle;
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .sheet {
                max-width: 100% !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
            .recap-table thead {
                display: table-header-group;
            }
        }
    </style>
</head>
<body>

    <!-- Action & Filter Toolbar -->
    <div class="max-w-[1120px] mx-auto mb-4 space-y-3 no-print">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ \App\Filament\Resources\Survey\SurveyResource::getUrl('submissions', ['record' => $survey]) }}"
                class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-slate-900 transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Kembali ke Panel Admin
            </a>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('survey.export-recap', $survey) }}"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-xs transition"
                >
                    Export Excel
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-sm font-bold shadow-xs transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('survey.print-recap', $survey) }}" class="bg-white border border-slate-200 rounded-xl p-3.5 flex flex-wrap items-end gap-3 shadow-2xs">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Dari Tanggal</label>
                <input type="date" name="submitted_from" value="{{ $submittedFrom }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-800">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Sampai Tanggal</label>
                <input type="date" name="submitted_until" value="{{ $submittedUntil }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-800">
            </div>
            <div class="flex-1 min-w-[180px]">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Nama / Instansi / Keperluan</label>
                <input type="text" name="q" value="{{ $search }}" placeholder="Ketik kata kunci..." class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-800">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Urutan</label>
                <select name="sort" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-800">
                    <option value="asc" @selected($sort === 'asc')>Terlama → Terbaru</option>
                    <option value="desc" @selected($sort === 'desc')>Terbaru → Terlama</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-sm font-semibold cursor-pointer">
                    Terapkan
                </button>
                @if($submittedFrom || $submittedUntil || $search !== '' || $sort !== 'asc')
                    <a href="{{ route('survey.print-recap', $survey) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-semibold">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Printable Sheet -->
    <div class="sheet">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-slate-800 pb-4 mb-5">
            <div>
                <div class="text-xs font-extrabold uppercase tracking-wider text-sky-700">
                    Badan Pusat Statistik Kabupaten Demak
                </div>
                <h1 class="text-xl font-extrabold text-slate-900 heading-font mt-0.5">
                    {{ $survey->title }}
                </h1>
                @if($survey->description)
                    <p class="text-xs text-slate-500 mt-1 max-w-2xl">{{ $survey->description }}</p>
                @endif
            </div>

            <div class="text-right text-xs text-slate-600 space-y-1">
                <div>
                    <span class="font-semibold">Periode:</span>
                    @if($submittedFrom || $submittedUntil)
                        {{ $submittedFrom ? \Carbon\Carbon::parse($submittedFrom)->translatedFormat('d M Y') : 'Awal' }}
                        s.d.
                        {{ $submittedUntil ? \Carbon\Carbon::parse($submittedUntil)->translatedFormat('d M Y') : 'Sekarang' }}
                    @else
                        Semua Periode
                    @endif
                </div>
                <div>
                    <span class="font-semibold">Total Catatan:</span> {{ number_format($submissions->count()) }}
                </div>
                <div class="text-[11px] text-slate-400">
                    Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB
                </div>
            </div>
        </div>

        <table class="recap-table">
            <thead>
                <tr>
                    <th style="width: 42px; text-align: center;">No</th>
                    <th style="width: 125px;">Tanggal &amp; Jam</th>
                    @foreach($fields as $fieldKey => $fieldTitle)
                        <th @if(($typesMap[$fieldKey] ?? null) === 'signaturepad') style="text-align: center; width: 145px;" @endif>
                            {{ $fieldTitle }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($submissions as $index => $submission)
                    @php
                        $payload = is_array($submission->payload) ? $submission->payload : [];
                    @endphp
                    <tr>
                        <td style="text-align: center; font-weight: 600;">{{ $index + 1 }}</td>
                        <td style="white-space: nowrap; font-size: 11.5px;">
                            {{ $submission->submitted_at ? $submission->submitted_at->format('d/m/Y H:i') : '-' }}
                        </td>
                        @foreach($fields as $fieldKey => $fieldTitle)
                            @php
                                $val = $payload[$fieldKey] ?? null;
                                $isSignature = ($typesMap[$fieldKey] ?? null) === 'signaturepad' || \App\Models\Survey::isImageDataUri($val);
                            @endphp

                            @if($isSignature)
                                <td class="sig-cell">
                                    @if(\App\Models\Survey::isImageDataUri($val))
                                        <img src="{{ $val }}" alt="Tanda Tangan" class="sig-img">
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            @else
                                <td>
                                    @if(is_bool($val))
                                        {{ $val ? 'Ya' : 'Tidak' }}
                                    @elseif(is_array($val))
                                        @php
                                            $mapped = array_map(function ($item) use ($choicesMap, $fieldKey) {
                                                if (is_array($item) || is_object($item)) {
                                                    return json_encode($item, JSON_UNESCAPED_UNICODE);
                                                }

                                                return $choicesMap[$fieldKey][$item] ?? (string) $item;
                                            }, $val);
                                        @endphp
                                        {{ implode(', ', $mapped) ?: '-' }}
                                    @elseif($val === null || $val === '')
                                        <span class="text-slate-400">-</span>
                                    @else
                                        @php
                                            $display = (is_scalar($val) && isset($choicesMap[$fieldKey][$val]))
                                                ? $choicesMap[$fieldKey][$val]
                                                : (string) $val;
                                        @endphp
                                        <span class="whitespace-pre-line">{{ html_entity_decode($display, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</span>
                                    @endif
                                </td>
                            @endif
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 2 + count($fields) }}" style="text-align: center; padding: 28px; color: #64748b;">
                            Belum ada data tanggapan pada periode yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</body>
</html>
