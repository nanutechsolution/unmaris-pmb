<?php

namespace App\Http\Controllers;

use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\Announcement;
use App\Models\ContactPerson;
use App\Models\DocumentRequirement;
use App\Models\Faq;
use App\Models\StudyProgram;
use App\Services\SettingService;

class PublicController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function home()
    {
        return view('public.home', $this->baseData() + [
            'announcements' => Announcement::query()
                ->where('is_published', true)
                ->whereNotNull('published_at')
                ->latest('published_at')
                ->take(3)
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
        return view('public.contact', $this->baseData() + [
            'contacts' => ContactPerson::where('is_active', true)->orderBy('sort_order')->get(),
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
            'programs' => StudyProgram::active()->orderBy('sort_order')->orderBy('name')->get(),
            'paths' => AdmissionPath::active()->orderBy('sort_order')->get(),
            'contacts' => ContactPerson::where('is_active', true)->orderBy('sort_order')->get(),
        ];
    }
}
