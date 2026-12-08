<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Kendaraan untuk Dicetak</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e8edf2; color: #172033; font: 13px Arial, sans-serif; }
        .page { width: min(1100px, 100%); margin: 24px auto; padding: 24px; background: #fff; box-shadow: 0 10px 35px #0f172a25; }
        h1 { margin: 0; font-size: 22px; }
        .muted { color: #64748b; }
        .actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 20px 0 12px; }
        .actions a, .actions button { border: 1px solid #cbd5e1; border-radius: 6px; padding: 9px 13px; color: #172033; background: #fff; text-decoration: none; font-weight: 700; cursor: pointer; }
        .actions button { border-color: #059669; background: #059669; color: #fff; }
        .actions button:disabled { border-color: #cbd5e1; background: #cbd5e1; cursor: not-allowed; }
        .select-all { display: flex; align-items: center; gap: 8px; margin-right: auto; font-weight: 700; }
        .error { margin-top: 16px; border-radius: 6px; padding: 10px 12px; color: #9f1239; background: #fff1f2; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d5dbe3; padding: 10px 12px; text-align: left; }
        th { background: #f0f3f6; }
        td:first-child, th:first-child { width: 48px; text-align: center; }
        @media print { .actions, .error { display: none; } }
        @media (max-width: 700px) { .page { margin: 0; padding: 16px; } }
    </style>
</head>
<body>
    <main class="page">
        <h1>Pilih Kendaraan untuk Dicetak</h1>
        <p class="muted">{{ $vehicles->count() }} kendaraan tersedia. Pilih satu atau beberapa data.</p>

        @if($errors->has('vehicles'))
            <p class="error" role="alert">{{ $errors->first('vehicles') }}</p>
        @endif

        <form method="POST" action="{{ route('vehicles.print.selected') }}" id="vehicle-print-form">
            @csrf
            <div class="actions">
                <label class="select-all">
                    <input type="checkbox" id="select-all-vehicles" @disabled($vehicles->isEmpty())>
                    Pilih semua
                </label>
                <a href="{{ route('vehicles.index') }}">Kembali</a>
                <a href="{{ route('vehicles.print.all') }}">Cetak semua</a>
                <button type="submit" id="print-selected" disabled>Cetak pilihan (<span id="selected-count">0</span>)</button>
            </div>

            @if($vehicles->isNotEmpty())
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Pilih</th>
                                <th>Jenis</th>
                                <th>Merk</th>
                                <th>Nomor Plat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($vehicles as $vehicle)
                                <tr>
                                    <td>
                                        <input
                                            type="checkbox"
                                            name="vehicles[]"
                                            value="{{ $vehicle->id }}"
                                            class="vehicle-choice"
                                            @checked(in_array($vehicle->id, (array) old('vehicles', [])))
                                            aria-label="Pilih {{ $vehicle->vehicle_brand }} {{ $vehicle->license_plate }}"
                                        >
                                    </td>
                                    <td>{{ $vehicle->vehicle_type }}</td>
                                    <td>{{ $vehicle->vehicle_brand }}</td>
                                    <td>{{ $vehicle->license_plate }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">Belum ada kendaraan untuk dicetak.</p>
            @endif
        </form>
    </main>
    <script>
        const vehicleChoices = Array.from(document.querySelectorAll('.vehicle-choice'));
        const selectAllVehicles = document.getElementById('select-all-vehicles');
        const printSelectedButton = document.getElementById('print-selected');
        const selectedCount = document.getElementById('selected-count');

        function updateSelection() {
            const selected = vehicleChoices.filter((choice) => choice.checked).length;
            selectedCount.textContent = selected;
            printSelectedButton.disabled = selected === 0;
            selectAllVehicles.checked = vehicleChoices.length > 0 && selected === vehicleChoices.length;
            selectAllVehicles.indeterminate = selected > 0 && selected < vehicleChoices.length;
        }

        selectAllVehicles.addEventListener('change', () => {
            vehicleChoices.forEach((choice) => {
                choice.checked = selectAllVehicles.checked;
            });
            updateSelection();
        });

        vehicleChoices.forEach((choice) => choice.addEventListener('change', updateSelection));
        updateSelection();
    </script>
</body>
</html>
