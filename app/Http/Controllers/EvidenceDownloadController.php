<?php

namespace App\Http\Controllers;

use App\Models\Evidence;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceDownloadController extends Controller
{
    public function __invoke(Request $request, Evidence $evidence): StreamedResponse
    {
        $user = $request->user();

        $allowed = $user->hasRole(User::ROLE_PENILAI, User::ROLE_ADMIN)
            || ($user->hasRole(User::ROLE_MAHASISWA) && (int) $evidence->user_id === (int) $user->id);

        if (! $allowed) {
            abort(403, 'Anda tidak berwenang mengunduh berkas bukti ini.');
        }

        $disk = Storage::disk('private_evidences');
        if (! $evidence->file_path || ! $disk->exists($evidence->file_path)) {
            abort(404, 'Berkas bukti tidak ditemukan.');
        }

        $filename = $evidence->original_filename ?: basename($evidence->file_path);
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'bukti.bin';

        return $disk->download($evidence->file_path, $safeFilename, [
            'Content-Type' => $evidence->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
