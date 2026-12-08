<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Cetak</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e8edf2; color: #172033; font: 12px Arial, sans-serif; }
        .toolbar { position: sticky; top: 0; display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 20px; background: #10233b; color: #fff; }
        .toolbar a, .toolbar button { border: 1px solid #53667c; border-radius: 6px; padding: 8px 12px; color: #fff; background: transparent; text-decoration: none; font-weight: 700; cursor: pointer; }
        .toolbar button { background: #059669; border-color: #059669; }
        .page { width: 297mm; min-height: 210mm; margin: 18px auto; padding: 12mm; background: #fff; box-shadow: 0 10px 35px #0f172a25; }
        h1 { margin: 0; text-align: center; font-size: 20px; }
        .subtitle { margin: 6px 0 18px; text-align: center; color: #475569; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #737b86; padding: 7px 8px; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        th { background: #f0f3f6; }
        tfoot th { background: #e8edf2; }
        body.category-bbm th:nth-child(1) { width: 10%; }
        body.category-bbm th:nth-child(2) { width: 13%; }
        body.category-bbm th:nth-child(3) { width: 12%; }
        body.category-bbm th:nth-child(4) { width: 7%; }
        body.category-bbm th:nth-child(5) { width: 8%; }
        body.category-bbm th:nth-child(6) { width: 12%; }
        body.category-bbm th:nth-child(7) { width: 17%; }
        body.category-bbm th:nth-child(8) { width: 21%; }
        @media print {
            @page { size: A4 landscape; margin: 0; }
            body { background: #fff; }
            .toolbar { display: none; }
            .page { width: auto; min-height: auto; margin: 0; padding: 10mm 12mm; box-shadow: none; }
            h1 { font-size: 18pt; }
            .subtitle { margin-bottom: 12px; font-size: 9pt; }
            table { font-size: 10pt; }
            th, td { padding: 2mm; }
            thead { display: table-header-group; }
            tfoot { display: table-row-group; }
            tr { break-inside: avoid; page-break-inside: avoid; }
        }
        @media screen and (max-width: 1000px) {
            .page { width: 100%; margin: 0; padding: 18px; }
            .toolbar { position: static; }
        }
    </style>
</head>
<body @if(isset($category)) class="category-{{ $category }}" @endif>
    <div class="toolbar">
        <strong>Pratinjau cetak · {{ $title }}</strong>
        <div>
            <a href="{{ $backUrl }}">Kembali</a>
            <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>
    <main class="page">
        <h1>{{ $title }}</h1>
        <p class="subtitle">Dicetak {{ now()->locale('id')->translatedFormat('d F Y H:i') }}</p>
        <table id="print-table">
            <thead>
                <tr>
                    @foreach($columns as $column)
                        <th>{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($row as $value)
                            <td>
                                @if(is_numeric($value) && str_contains($columns[$loop->index] ?? '', '(Rp)'))
                                    Rp{{ number_format((float) $value, 0, ',', '.') }}
                                @else
                                    {{ $value === null || $value === '' ? '—' : $value }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) }}">Belum ada data.</td></tr>
                @endforelse
            </tbody>
            @if($totalRow)
                <tfoot>
                    <tr>
                        @foreach($totalRow as $value)
                            <th>
                                @if(is_numeric($value) && str_contains($columns[$loop->index] ?? '', '(Rp)'))
                                    Rp{{ number_format((float) $value, 0, ',', '.') }}
                                @elseif(is_numeric($value) && str_contains($columns[$loop->index] ?? '', 'Liter'))
                                    {{ number_format((float) $value, 2, ',', '.') }}
                                @else
                                    {{ $value ?? '' }}
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    </main>
</body>
</html>
