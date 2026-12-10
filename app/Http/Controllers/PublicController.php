<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\Announcement;
use App\Models\CommitteeMember;
use App\Models\DocumentRequirement;
use App\Models\Facility;
use App\Models\Faq;
use App\Models\StudyProgram;
use App\Services\SettingService;

class PublicController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function home()
    {
        $period = $this->currentPeriod();

        return view('public.home', $this->baseData() + [
            'announcements' => Announcement::query()
                ->published()
                ->latest('published_at')
                ->take(3)
                ->get(),
            'facilities' => Facility::active()->orderBy('sort_order')->orderBy('name')->get(),
            'fees' => $period?->fees()->with('admissionPath')->where('is_active', true)->get() ?? collect(),
            'scheduleItems' => $period?->scheduleItems()->take(4)->get() ?? collect(),
            'faqs' => Faq::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->take(4)
                ->get(),
        ]);
    }

    public function programs()
    {
        return view('public.programs', $this->baseData() + [
            'programs' => StudyProgram::active()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function requirements()
    {
        $period = $this->currentPeriod();

        return view('public.requirements', $this->baseData() + [
            'requirements' => DocumentRequirement::active()
                ->with('admissionPeriod')
                ->where(function ($query) use ($period) {
                    $query->whereNull('admission_period_id');

                    if ($period) {
                        $query->orWhere('admission_period_id', $period->id);
                    }
                })
                ->orderBy('sort_order')
                ->get(),
        ]);
    }

    public function fees()
    {
        $period = $this->currentPeriod();

        return view('public.fees', $this->baseData() + [
            'paths' => AdmissionPath::active()->orderBy('sort_order')->get(),
            'fees' => $period?->fees()->with('admissionPath')->where('is_active', true)->get() ?? collect(),
        ]);
    }

    public function schedule()
    {
        $period = $this->currentPeriod();

        return view('public.schedule', $this->baseData() + [
            'period' => $period,
            'items' => $period?->scheduleItems ?? collect(),
        ]);
    }

    public function guide()
    {
        return view('public.guide', $this->baseData());
    }

    public function faq()
    {
        return view('public.faq', $this->baseData() + [
            'faqs' => Faq::where('is_active', true)->orderBy('sort_order')->get()->groupBy('category'),
        ]);
    }

    public function contact()
    {
        return view('public.contact', $this->baseData());
    }

    public function announcements()
    {
        return view('public.announcements', $this->baseData() + [
            'announcements' => Announcement::query()
                ->published()
                ->latest('published_at')
                ->paginate(9),
        ]);
    }

    public function announcement(string $slug)
    {
        $announcement = Announcement::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('public.announcement', $this->baseData() + [
            'announcement' => $announcement,
        ]);
    }

    private function currentPeriod(): ?AdmissionPeriod
    {
        return AdmissionPeriod::current();
    }

    /** @return array<string, mixed> */
    private function baseData(): array
    {
        $period = $this->currentPeriod();

        return [
            'settings' => $this->settings->all(),
            'period' => $period,
            'activeWave' => $period?->activeWave(),
            'programs' => StudyProgram::active()->orderBy('sort_order')->orderBy('name')->get(),
            'paths' => AdmissionPath::active()->orderBy('sort_order')->get(),
            'contacts' => $this->publicContacts($period),
        ];
    }

    /**
     * Active committee members of the active academic year that were
     * explicitly flagged for the public contact page.
     *
     * @return \Illuminate\Support\Collection<int, CommitteeMember>
     */
    private function publicContacts(?AdmissionPeriod $period)
    {
        $academicYearId = $period?->academic_year_id ?? AcademicYear::active()?->id;

        if (! $academicYearId) {
            return collect();
        }

        return CommitteeMember::query()
            ->with('user')
            ->publicContact()
            ->whereHas('committee', function ($query) use ($academicYearId) {
                $query->where('academic_year_id', $academicYearId)
                    ->where('is_active', true)
                    ->whereNull('archived_at');
            })
            ->get()
            ->sortBy(fn (CommitteeMember $member) => [
                $member->position->weight(),
                $member->user?->name ?? '',
            ])
            ->values();
    }
}
