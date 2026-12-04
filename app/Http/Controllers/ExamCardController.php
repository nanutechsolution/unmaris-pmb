<?php

namespace App\Http\Controllers;

use App\Models\ExamParticipant;
use Barryvdh\DomPDF\Facade\Pdf;

class ExamCardController extends Controller
{
    public function __invoke(ExamParticipant $participant)
    {
        $this->authorize('view', $participant);

        $participant->load([
            'application.snapshotProfile',
            'application.admissionPeriod',
            'application.admissionPath',
            'application.firstChoice',
            'application.secondChoice',
            'examSession.examSchedule',
        ]);

        $schedule = $participant->examSession?->examSchedule;

        abort_unless(
            $participant->isActive() && $schedule?->isPublished(),
            404,
            'Kartu ujian belum tersedia. Jadwal harus sudah dipublikasikan dan penempatan masih aktif.',
        );

        $pdf = Pdf::loadView('pdf.exam-card', [
            'participant' => $participant,
            'application' => $participant->application,
            'session' => $participant->examSession,
            'schedule' => $schedule,
        ])->setPaper('a4');

        $filename = 'kartu-ujian-'.($participant->application?->registration_number ?? $participant->id).'.pdf';

        return $pdf->download($filename);
    }
}
