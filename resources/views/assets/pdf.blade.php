<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 10pt; }
        h1 { margin: 0; text-align: center; font-size: 18pt; }
        .subtitle { margin: 5px 0 16px; text-align: center; color: #475569; font-size: 9pt; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #737b86; padding: 6px; text-align: left; vertical-align: top; overflow-wrap: break-word; }
        th { background: #f0f3f6; }
        tfoot th { background: #e8edf2; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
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
                        <td>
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
                        <th>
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
</body>
</html>
