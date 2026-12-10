@php
    $series = $trend['series'] ?? [];
    $maxTrend = collect($series)->max('total') ?: 1;
    $labelStep = max(1, (int) ceil(count($series) / 6));
@endphp

@if ($series === [])
    <div class="rounded-xl border border-dashed border-slate-200 px-5 py-8 text-center text-sm text-slate-500">
        Belum ada data pendaftaran pada filter ini.
    </div>
@else
    <div class="flex h-44 items-end gap-1" role="img" aria-label="Grafik tren pendaftaran harian, total tertinggi {{ $maxTrend }} pendaftar dalam sehari">
        @foreach ($series as $i => $point)
            <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ $point['label'] }}: {{ $point['total'] }} pendaftar">
                @if ($point['total'] > 0)
                    <span class="text-[10px] font-semibold text-slate-500">{{ $point['total'] }}</span>
                @endif
                <div class="w-full rounded-t bg-unmaris-blue/80" style="height: {{ max(3, (int) round($point['total'] / $maxTrend * 88)) }}%"></div>
            </div>
        @endforeach
    </div>
    <div class="mt-1 flex gap-1" aria-hidden="true">
        @foreach ($series as $i => $point)
            <span class="flex-1 text-center text-[10px] text-slate-400">{{ $i % $labelStep === 0 ? $point['label'] : '' }}</span>
        @endforeach
    </div>
    @if (!empty($trend['truncated']))
        <p class="mt-2 text-[11px] text-slate-400">Rentang panjang ditampilkan untuk 62 hari terakhir.</p>
    @endif
@endif
