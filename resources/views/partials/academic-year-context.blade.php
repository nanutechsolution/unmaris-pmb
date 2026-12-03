@php
    $academicContext = app(\App\Services\AcademicYearContext::class);
    $academicOptions = $academicContext->options();
    $academicCurrent = $academicContext->current();
@endphp

<form method="POST" action="{{ route('admin.academic-year.set') }}" class="flex items-center gap-2">
    @csrf
    <label for="academic-year-select" class="hidden text-[10px] font-semibold uppercase tracking-wide text-slate-400 xl:block">
        Tahun Akademik
    </label>
    <select id="academic-year-select" name="tahun_akademik" onchange="this.form.submit()"
        class="max-w-[190px] cursor-pointer rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-slate-400 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue"
        aria-label="Pilih tahun akademik">
        @foreach ($academicOptions as $option)
            <option value="{{ $option }}" @selected($academicCurrent === $option)>
                TA {{ $option }}
            </option>
        @endforeach
        <option value="{{ \App\Services\AcademicYearContext::UNMAPPED }}" @selected($academicCurrent === \App\Services\AcademicYearContext::UNMAPPED)>
            Belum Terpetakan
        </option>
        <option value="{{ \App\Services\AcademicYearContext::ALL }}" @selected($academicCurrent === \App\Services\AcademicYearContext::ALL)>
            Semua Tahun
        </option>
    </select>
</form>
