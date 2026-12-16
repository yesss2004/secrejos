@php
    $isAnnual = $taxType === 'annual';
    $amountField = $isAnnual ? 'annual_tax' : 'five_year_tax_cost';
    $noteField = $isAnnual ? 'details' : 'five_year_tax_note';
    $title = $isAnnual ? 'Pajak Tahunan (1 Tahun)' : 'Pajak 5 Tahunan';
    $amountLabel = $isAnnual ? 'Pajak Tahunan' : 'Pajak 5 Tahunan';
    $noteLabel = $isAnnual ? 'Catatan Pajak 1 Tahun' : 'Catatan Pajak 5 Tahunan';
@endphp

<div class="border-t border-slate-100">
    <div class="flex flex-col gap-2 border-b border-slate-100 bg-slate-50/60 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-sm font-extrabold uppercase tracking-wide text-slate-700">{{ $title }}</h3>
            <p class="mt-0.5 text-xs text-slate-500">{{ $records->total() }} data</p>
        </div>
        <p class="text-sm text-slate-600">
            Total:
            <strong class="whitespace-nowrap text-slate-900">Rp{{ number_format((float) $total, 0, ',', '.') }}</strong>
        </p>
    </div>

    @if($records->isNotEmpty())
        <div class="asset-table-scroll max-w-full" tabindex="0" role="region" aria-label="Tabel {{ $title }}">
            <p class="px-4 py-2 text-[10px] font-medium text-slate-400 xl:hidden">Geser tabel ke kiri atau kanan jika ada kolom yang belum terlihat.</p>
            <table class="asset-records-table w-full table-fixed text-left text-xs">
                <colgroup>
                    <col style="width: 12%">
                    <col style="width: 18%">
                    <col style="width: 16%">
                    <col style="width: 8%">
                    <col style="width: 20%">
                    <col style="width: 26%">
                    @if($canManage)<col style="width: 8%">@endif
                </colgroup>
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-2 py-3 sm:px-3">Tanggal</th>
                        <th class="px-2 py-3 sm:px-3">Merk</th>
                        <th class="px-2 py-3 sm:px-3">Nomor Plat</th>
                        <th class="px-2 py-3 sm:px-3">Jenis</th>
                        <th class="px-2 py-3 sm:px-3">{{ $amountLabel }}</th>
                        <th class="px-2 py-3 sm:px-3">{{ $noteLabel }}</th>
                        @if($canManage)<th class="px-2 py-3 text-right sm:px-3">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($records as $record)
                        <tr class="align-top">
                            <td class="break-words px-2 py-3 text-xs font-medium text-slate-600 sm:px-3">
                                {{ $record->activity_date?->locale('id')->translatedFormat('d M Y') ?? '—' }}
                            </td>
                            <td class="break-words px-2 py-3 font-bold text-slate-800 sm:px-3">{{ $record->vehicle_brand ?: '—' }}</td>
                            <td class="break-words px-2 py-3 font-bold text-slate-800 sm:px-3">{{ $record->license_plate }}</td>
                            <td class="break-words px-2 py-3 sm:px-3"><span class="badge badge-sky">{{ $record->vehicle_type }}</span></td>
                            <td class="whitespace-nowrap px-2 py-3 text-xs font-semibold text-slate-700 sm:px-3">
                                Rp{{ number_format((float) $record->{$amountField}, 0, ',', '.') }}
                            </td>
                            <td class="break-words whitespace-pre-line px-2 py-3 text-xs text-slate-600 sm:px-3">{{ $record->{$noteField} ?: '—' }}</td>
                            @if($canManage)
                                <td class="whitespace-nowrap px-2 py-3 text-right sm:px-3">
                                    <a href="{{ route('assets.index', array_filter(['section' => $section, 'tab' => $category, 'vehicle_type' => $record->vehicle_type, 'edit' => $record->id], fn ($v) => $v !== null && $v !== '')) }}"
                                       class="inline-flex rounded-lg p-2 text-slate-400 transition hover:bg-amber-50 hover:text-amber-700"
                                       title="Edit data">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                    <form method="POST" action="{{ route('assets.destroy', ['section' => $section, 'assetRecord' => $record]) }}"
                                          class="inline" data-confirm="Hapus data aset ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title="Hapus data">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $records->links() }}</div>
    @else
        <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada data {{ strtolower($title) }}.</div>
    @endif
</div>
