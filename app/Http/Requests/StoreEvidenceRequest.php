<?php

namespace App\Http\Requests;

use App\Models\Evidence;
use App\Models\Indicator;
use finfo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreEvidenceRequest extends FormRequest
{
    private const ALLOWED_EXTENSIONS = [
        'pdf', 'zip', 'jpg', 'jpeg', 'png', 'webp',
        'doc', 'docx', 'ppt', 'pptx', 'sql',
    ];

    private const ALLOWED_MIMES = [
        'application/pdf',
        'application/zip',
        'application/x-zip-compressed',
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain',
        'application/sql',
        'application/x-sql',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['nullable', 'file', 'max:10240'],
            'file_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'student_notes' => ['nullable', 'string', 'max:2000'],
            'clear_file' => ['nullable', 'boolean'],
            'clear_url' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
            'file_url.url' => 'Tautan bukti harus berupa URL HTTP atau HTTPS yang valid.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $file = $this->file('file');
            if ($file && $file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension());
                if (! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                    $validator->errors()->add('file', 'Format berkas tidak diizinkan. Gunakan PDF, ZIP, JPG/PNG/WEBP, DOC/DOCX, PPT/PPTX, atau SQL.');

                    return;
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $detectedMime = (string) $finfo->file($file->getRealPath());

                if ($detectedMime === 'application/x-empty' || str_contains($detectedMime, 'php') || str_contains($detectedMime, 'html') || str_contains($detectedMime, 'executable')) {
                    $validator->errors()->add('file', 'Isi berkas terdeteksi tidak aman atau kosong.');

                    return;
                }

                if (! in_array($detectedMime, self::ALLOWED_MIMES, true)) {
                    $validator->errors()->add('file', "Tipe konten berkas ({$detectedMime}) tidak didukung.");

                    return;
                }
            }

            /** @var Indicator|null $indicator */
            $indicator = $this->route('indicator');
            $existing = $indicator
                ? Evidence::where('user_id', $this->user()->id)->where('indicator_id', $indicator->id)->first()
                : null;

            $hasNewFile = (bool) ($file && $file->isValid());
            $keepsOldFile = (bool) ($existing?->file_path && ! $this->boolean('clear_file'));
            $hasUrl = $this->filled('file_url')
                || (bool) ($existing?->file_url && ! $this->boolean('clear_url'));

            if (! $hasNewFile && ! $keepsOldFile && ! $hasUrl) {
                $validator->errors()->add('file', 'Harap unggah berkas bukti atau cantumkan tautan eksternal.');
            }
        });
    }
}
