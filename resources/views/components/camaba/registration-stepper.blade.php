@php
    // Single orientation source: Application::registrationStages() derives
    // every stage state from the actual application/payment/document/
    // selection data. This component only renders it; without an
    // application (new account) it renders nothing.
    $application = auth()->user() ? app(\App\Services\ApplicationService::class)->currentFor(auth()->user()) : null;
    $stages = $application?->registrationStages() ?? [];
    $doneCount = collect($stages)->where('state', 'done')->count();
    $total = count($stages);
    $highlight = collect($stages)->firstWhere('state', 'current') ?? collect($stages)->firstWhere('state', 'waiting');
    $highlightIndex = $highlight ? collect($stages)->search(fn ($stage) => $stage['key'] === $highlight['key']) : null;
@endphp

@if ($application && $stages !== [])
    <section aria-label="Tahap pendaftaran" {{ $attributes->merge(['class' => 'mb-5 rounded-2xl border border-slate-200 bg-white px-4 py-4 shadow-sm sm:px-5']) }}>
        {{-- Desktop: enam tahap ringkas dengan status manusiawi di bawahnya. --}}
        <div class="relative hidden lg:block">
            <div class="absolute left-[8%] right-[8%] top-6 h-0.5 bg-slate-200" aria-hidden="true"></div>
            <ol class="relative grid grid-cols-6">
                @foreach ($stages as $index => $stage)
                    <li class="min-w-0 px-1 text-center" @if ($stage['state'] === 'current') aria-current="step" @endif>
                        <a href="{{ route($stage['route']) }}" @class([
                            'group flex flex-col items-center rounded-xl px-1 py-1 transition-colors hover:bg-slate-50',
                            'bg-blue-50' => $stage['state'] === 'current',
                        ])>
                            <span @class([
                                'relative z-10 flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-2 text-sm font-bold',
                                'border-emerald-600 bg-emerald-600 text-white' => $stage['state'] === 'done',
                                'border-unmaris-blue bg-unmaris-blue text-white' => $stage['state'] === 'current',
                                'border-amber-500 bg-amber-500 text-white' => $stage['state'] === 'waiting',
                                'border-slate-300 bg-white text-slate-500' => $stage['state'] === 'pending',
                                'border-slate-200 bg-slate-100 text-slate-400' => $stage['state'] === 'locked',
                            ])>
                                @if ($stage['state'] === 'done')
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                @elseif ($stage['state'] === 'locked')
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path stroke-linecap="round" d="M8 11V7a4 4 0 118 0v4"/></svg>
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </span>
                            <span @class([
                                'mt-2 block text-xs font-semibold leading-tight sm:text-[13px]',
                                'text-unmaris-blue' => $stage['state'] === 'current',
                                'text-slate-800' => $stage['state'] === 'done',
                                'text-slate-600' => $stage['state'] === 'waiting' || $stage['state'] === 'pending',
                                'text-slate-400' => $stage['state'] === 'locked',
                            ])>{{ $stage['label'] }}</span>
                            <span @class([
                                'mt-0.5 block text-[11px] leading-snug line-clamp-2',
                                'text-slate-400' => $stage['state'] === 'locked',
                                'text-slate-500' => $stage['state'] !== 'locked',
                            ])>{{ $stage['hint'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>

        {{-- Mobile: ringkasan progres + tahap aktif, tanpa memaksa enam kolom. --}}
        <div class="lg:hidden">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Tahap pendaftaran</p>
                <p class="text-xs font-semibold text-slate-500">{{ $doneCount }}/{{ $total }} selesai</p>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $doneCount }}" aria-label="{{ $doneCount }} dari {{ $total }} tahap selesai">
                <div class="h-full rounded-full bg-emerald-600 transition-all" style="width: {{ $total ? round($doneCount / $total * 100) : 0 }}%"></div>
            </div>
            @if ($highlight)
                <p class="mt-2.5 text-sm leading-relaxed text-slate-700">
                    <span class="font-semibold text-slate-900">Tahap {{ $highlightIndex + 1 }} dari {{ $total }}: {{ $highlight['label'] }}.</span>
                    {{ $highlight['hint'] }}
                </p>
            @else
                <p class="mt-2.5 text-sm leading-relaxed text-slate-700">
                    <span class="font-semibold text-slate-900">Semua tahap pendaftaran selesai.</span>
                    {{ $stages[$total - 1]['hint'] ?? '' }}
                </p>
            @endif
        </div>
    </section>
@endif
