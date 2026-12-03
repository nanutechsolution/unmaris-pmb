<?php

namespace App\Http\Controllers;

use App\Models\Pendaftar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BuktiPembayaranController extends Controller
{
    /**
     * Sajikan bukti pembayaran dari disk privat.
     *
     * Hanya pemilik pendaftaran dan petugas (admin/keuangan/akademik) yang
     * boleh melihat. File lama yang masih tersimpan di disk publik tetap
     * dapat dibuka sebagai fallback.
     */
    public function __invoke(Request $request, Pendaftar $pendaftar)
    {
        $user = $request->user();

        abort_unless($user, 403);

        $isOwner = (int) $pendaftar->user_id === (int) $user->id;
        $isStaff = in_array($user->role, ['admin', 'keuangan', 'akademik'], true);

        abort_unless($isOwner || $isStaff, 403);

        $path = $pendaftar->bukti_pembayaran;

        abort_if(empty($path), 404);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path);
            }
        }

        abort(404);
    }
}
