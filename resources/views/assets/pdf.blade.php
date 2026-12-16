<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 10pt; }
        h1 { margin: 0; text-align: center; font-size: 18pt; }
        .subtitle { margin: 5px 0 16px; text-align: center; color: #475569; font-size: 9pt; }
        .section-title { margin: 16px 0 6px; font-size: 12pt; }
        .section-title:first-of-type { margin-top: 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #737b86; padding: 6px; text-align: left; vertical-align: top; overflow-wrap: break-word; }
        th.rp, td.rp { white-space: nowrap; overflow-wrap: normal; }
        th { background: #f0f3f6; }
        tfoot th { background: #e8edf2; }
        .summary-table { width: 60%; margin-bottom: 6px; }
        .summary-table th { width: 55%; }
        .summary-table td { width: 45%; text-align: right; }
        .summary-note { margin: 0 0 12px; color: #475569; font-size: 8pt; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        body.category-pajak table.tax-table th:nth-child(1) { width: 12%; }
        body.category-pajak table.tax-table th:nth-child(2) { width: 18%; }
        body.category-pajak table.tax-table th:nth-child(3) { width: 16%; }
        body.category-pajak table.tax-table th:nth-child(4) { width: 8%; }
        body.category-pajak table.tax-table th:nth-child(5) { width: 20%; }
        body.category-pajak table.tax-table th:nth-child(6) { width: 26%; }
        body.category-bbm th:nth-child(1) { width: 10%; }
        body.category-bbm th:nth-child(2) { width: 13%; }
        body.category-bbm th:nth-child(3) { width: 12%; }
        body.category-bbm th:nth-child(4) { width: 7%; }
        body.category-bbm th:nth-child(5) { width: 8%; }
        body.category-bbm th:nth-child(6) { width: 12%; }
        body.category-bbm th:nth-child(7) { width: 17%; }
        body.category-bbm th:nth-child(8) { width: 21%; }
    </style>
</head>
<body @if(isset($category)) class="category-{{ $category }}" @endif>
    <h1>{{ $title }}</h1>
    <p class="subtitle">Dicetak {{ now()->locale('id')->translatedFormat('d F Y H:i') }}</p>
    @if(isset($pajakBudget))
        @php($formatRupiah = fn ($value) => ((float) $value < 0 ? '-Rp' : 'Rp').number_format(abs((float) $value), 0, ',', '.'))
        <h2 class="section-title">Ringkasan Dana Pajak{{ !empty($pajakBudget['vehicle_type']) ? ' - '.$pajakBudget['vehicle_type'] : '' }}</h2>
        <table class="summary-table">
            <tbody>
                @if(!empty($pajakBudget['vehicle_type']))
                    <tr><th>Jenis Kendaraan</th><td class="rp">{{ $pajakBudget['vehicle_type'] }}</td></tr>
                @endif
                <tr><th>Total Anggaran</th><td class="rp">{{ $formatRupiah($pajakBudget['income']) }}</td></tr>
                <tr><th>Total Pajak Tahunan</th><td class="rp">{{ $formatRupiah($pajakBudget['annual']) }}</td></tr>
                <tr><th>Total Pajak 5 Tahunan</th><td class="rp">{{ $formatRupiah($pajakBudget['five_year']) }}</td></tr>
                <tr><th>Total Anggaran yang Digunakan (Tahunan + 5 Tahunan)</th><td class="rp">{{ $formatRupiah($pajakBudget['tax_total']) }}</td></tr>
                <tr><th>Sisa Anggaran</th><td class="rp">{{ $formatRupiah($pajakBudget['remaining']) }}</td></tr>
            </tbody>
        </table>
        <p class="summary-note">Sisa anggaran = Total anggaran dikurangi total anggaran yang digunakan (pajak tahunan + pajak 5 tahunan).</p>
    @endif
    @foreach($sections ?? [] as $sectionReport)
        <h2 class="section-title">{{ $sectionReport['title'] }}</h2>
        <table class="tax-table">
            <thead>
                <tr>
                    @foreach($sectionReport['columns'] as $column)
                        <th>{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($sectionReport['rows'] as $row)
                    <tr>
                        @foreach($row as $value)
                            @php($column = $sectionReport['columns'][$loop->index] ?? '')
                            <td @class(['rp' => str_contains($column, '(Rp)')])>
                                @if(is_numeric($value) && str_contains($column, '(Rp)'))
                                    Rp{{ number_format((float) $value, 0, ',', '.') }}
                                @elseif(is_numeric($value) && str_contains($column, 'Liter'))
                                    {{ number_format((float) $value, 2, ',', '.') }}
                                @else
                                    {{ $value === null || $value === '' ? '—' : $value }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($sectionReport['columns']) }}">Belum ada data.</td></tr>
                @endforelse
            </tbody>
            @if($sectionReport['totalRow'])
                <tfoot>
                    <tr>
                        @foreach($sectionReport['totalRow'] as $value)
                            @php($column = $sectionReport['columns'][$loop->index] ?? '')
                            <th @class(['rp' => str_contains($column, '(Rp)')])>
                                @if(is_numeric($value) && str_contains($column, '(Rp)'))
                                    Rp{{ number_format((float) $value, 0, ',', '.') }}
                                @elseif(is_numeric($value) && str_contains($column, 'Liter'))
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
    @endforeach

    @if(empty($sections))
    <table>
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
                        @php($column = $columns[$loop->index] ?? '')
                        <td @class(['rp' => str_contains($column, '(Rp)')])>
                            @if(is_numeric($value) && str_contains($column, '(Rp)'))
                                Rp{{ number_format((float) $value, 0, ',', '.') }}
                            @elseif(is_numeric($value) && str_contains($column, 'Liter'))
                                {{ number_format((float) $value, 2, ',', '.') }}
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
                        @php($column = $columns[$loop->index] ?? '')
                        <th @class(['rp' => str_contains($column, '(Rp)')])>
                            @if(is_numeric($value) && str_contains($column, '(Rp)'))
                                Rp{{ number_format((float) $value, 0, ',', '.') }}
                            @elseif(is_numeric($value) && str_contains($column, 'Liter'))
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
    @endif
</body>
</html>
