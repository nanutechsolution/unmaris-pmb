@php
    $academicContext = app(\App\Services\AcademicYearContext::class);
    $academicOptions = $academicContext->options();
    $academicCurrent = $academicContext->current();
@endphp

<form method="POST" action="{{ route('admin.academic-year.set') }}" class="flex items-center gap-2">
    @csrf
    <label for="academic-year-select" class="hidden md:block text-[10px] font-black text-gray-500 uppercase tracking-widest">
        Tahun Akademik
    </label>
    <select id="academic-year-select" name="tahun_akademik" onchange="this.form.submit()"
        class="text-xs font-black border-2 border-black rounded px-2 py-1 bg-unmaris-yellow text-unmaris-blue uppercase cursor-pointer">
        @foreach ($academicOptions as $option)
            <option value="{{ $option }}" @selected($academicCurrent === $option)>
                TA {{ $option }}
            </option>
        @endforeach
        <option value="{{ \App\Services\AcademicYearContext::UNMAPPED }}" @selected($academicCurrent === \App\Services\AcademicYearContext::UNMAPPED)>
            Belum Terpetakan
        </option>
        <option value="{{ \App\Services\AcademicYearContext::ALL }}" @selected($academicCurrent === \App\Services\AcademicYearContext::ALL)>
            Semua Tahun Akademik
        </option>
    </select>
</form>
