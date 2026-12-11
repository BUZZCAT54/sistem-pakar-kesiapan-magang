<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEvidenceRequest;
use App\Models\Evidence;
use App\Models\Indicator;
use App\Services\EvaluationService;
use finfo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class EvidenceController extends Controller
{
    public function store(
        StoreEvidenceRequest $request,
        Indicator $indicator,
        EvaluationService $evaluationService
    ): RedirectResponse {
        $student = $request->user();
        $disk = Storage::disk('private_evidences');

        $evidence = Evidence::firstOrNew([
            'user_id' => $student->id,
            'indicator_id' => $indicator->id,
        ]);

        $oldFilePath = $evidence->file_path;
        $filePath = $oldFilePath;
        $originalFilename = $evidence->original_filename;
        $mimeType = $evidence->mime_type;
        $fileSize = $evidence->file_size;

        if ($request->boolean('clear_file') && $oldFilePath) {
            $disk->delete($oldFilePath);
            $filePath = null;
            $originalFilename = null;
            $mimeType = null;
            $fileSize = null;
        }

        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            if ($oldFilePath && $disk->exists($oldFilePath)) {
                $disk->delete($oldFilePath);
            }
            $filePath = $uploaded->store("user_{$student->id}", 'private_evidences');
            $originalFilename = $uploaded->getClientOriginalName();
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = (string) ($finfo->file($uploaded->getRealPath()) ?: $uploaded->getMimeType());
            $fileSize = $uploaded->getSize();
        }

        $fileUrl = $request->boolean('clear_url') ? null : $evidence->file_url;
        if ($request->filled('file_url')) {
            $fileUrl = $request->string('file_url')->trim()->toString();
        }

        $evidence->fill([
            'file_path' => $filePath,
            'file_url' => $fileUrl,
            'original_filename' => $originalFilename,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'student_notes' => $request->filled('student_notes')
                ? $request->string('student_notes')->trim()->toString()
                : $evidence->student_notes,
            'notes' => null,
            'status' => Evidence::STATUS_BELUM_DIVERIFIKASI,
            'score' => null,
            'verified_by' => null,
            'verified_at' => null,
        ]);
        $evidence->save();

        $evaluationService->evaluateStudent($student);

        return redirect()
            ->route('mahasiswa.dashboard')
            ->with('sakuga_done', "upload-{$indicator->code}")
            ->with('sakuga_toast', "Bukti {$indicator->code} disimpan dan menunggu verifikasi penilai.");
    }
}
