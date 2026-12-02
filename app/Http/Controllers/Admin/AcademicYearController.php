<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gelombang;
use App\Services\AcademicYearContext;
use Illuminate\Http\Request;

class AcademicYearController extends Controller
{
    /**
     * Switch the admin academic-year context.
     *
     * The value is validated against the academic years that actually exist,
     * so a manipulated request cannot introduce an arbitrary context.
     */
    public function set(Request $request, AcademicYearContext $context)
    {
        $value = (string) $request->input('tahun_akademik', '');

        $allowed = array_merge(
            [AcademicYearContext::ALL, AcademicYearContext::UNMAPPED],
            Gelombang::tahunAkademikList()
        );

        if (!in_array($value, $allowed, true)) {
            abort(422, 'Tahun akademik tidak valid.');
        }

        $context->set($value);

        return back();
    }
}
