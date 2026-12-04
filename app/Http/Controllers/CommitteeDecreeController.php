<?php

namespace App\Http\Controllers;

use App\Enums\CommitteeDecreeType;
use App\Models\CommitteeDecree;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class CommitteeDecreeController extends Controller
{
    public function __invoke(CommitteeDecree $decree)
    {
        Gate::authorize('committees.manage');

        // Render strictly from the stored snapshot. Live committee changes must
        // never alter a document that was already issued.
        $snapshot = $decree->snapshot;

        $pdf = Pdf::loadView('pdf.committee-decree', [
            'snapshot' => $snapshot,
        ])->setPaper('a4');

        $type = CommitteeDecreeType::tryFrom((string) data_get($snapshot, 'type', ''))
            ?? CommitteeDecreeType::Initial;
        $name = data_get($snapshot, 'committee.name', 'kepanitiaan');
        $year = data_get($snapshot, 'committee.academic_year', '');

        $filename = 'sk-'.Str::slug($type->label().'-'.$name.'-'.$year).'.pdf';

        return $pdf->download($filename);
    }
}
