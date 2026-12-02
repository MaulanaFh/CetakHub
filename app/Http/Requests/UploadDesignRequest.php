<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class UploadDesignRequest extends FormRequest
{
    public const MAX_KIB = 20480;

    public function rules(): array
    {
        return [
            'design_file' => ['bail', 'required', 'file', 'max:'.self::MAX_KIB, 'extensions:pdf,png,jpg,jpeg',
                function (string $attribute, UploadedFile $file, Closure $fail): void {
                    $expected = match (strtolower($file->getClientOriginalExtension())) {
                        'pdf' => 'application/pdf',
                        'png' => 'image/png',
                        'jpg', 'jpeg' => 'image/jpeg',
                    };

                    if ($file->getMimeType() !== $expected) {
                        $fail('Isi file desain harus berupa PDF, PNG, atau JPEG dan cocok dengan ekstensinya.');
                    }
                }],
            'notes' => ['nullable', 'string', 'max:5000'],
            ...array_fill_keys(['order_id', 'user_id', 'file_path', 'version', 'approval_status', 'reviewed_by', 'reviewed_at'], ['missing']),
        ];
    }

    public function messages(): array
    {
        return [
            'design_file.required' => 'File desain wajib diunggah.',
            'design_file.file' => 'Unggahan harus berupa file.',
            'design_file.uploaded' => 'File gagal diunggah. Periksa batas ukuran unggahan pada server.',
            'design_file.max' => 'Ukuran file desain maksimal 20 MiB.',
            'design_file.extensions' => 'Ekstensi file desain harus PDF, PNG, JPG, atau JPEG.',
        ];
    }
}
