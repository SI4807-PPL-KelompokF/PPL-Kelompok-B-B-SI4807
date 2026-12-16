<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;

class UploadHasilUjiRequest extends FormRequest
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'xlsx', 'xls'];
    public const MAX_SIZE_KB = 5120; // 5 MB

    private const MAGIC_SIGNATURES = [
        'pdf' => ['prefix' => '%PDF-', 'error' => 'Isi berkas tidak valid sebagai dokumen PDF.'],
        'xlsx' => ['prefix' => 'PK', 'error' => 'Isi berkas tidak valid sebagai dokumen Excel (.xlsx).'],
        'xls' => ['prefix' => "\xD0\xCF\x11\xE0", 'error' => 'Isi berkas tidak valid sebagai dokumen Excel (.xls).'],
    ];

    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isLaboran();
    }

    public function rules(): array
    {
        return [
            'berkas_hasil' => [
                'required',
                'file',
                'max:' . self::MAX_SIZE_KB,
                fn ($attribute, $value, $fail) => $this->validateUploadedFile($value, $fail),
            ],
            'catatan_laboran' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function validateUploadedFile($value, callable $fail): void
    {
        $ext = strtolower((string) $value->getClientOriginalExtension());

        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            $fail('Format berkas ditolak. Gunakan PDF atau Excel (.xlsx / .xls).');
            return;
        }

        if ((int) $value->getSize() <= 0) {
            $fail('Berkas hasil uji kosong atau rusak.');
            return;
        }

        $header = $this->readFileHeader($value->getRealPath());
        $magicError = $this->validateMagicBytes($ext, $header);

        if ($magicError !== null) {
            $fail($magicError);
        }
    }

    private function readFileHeader($realPath): string
    {
        if (!$realPath || !is_file($realPath)) {
            return '';
        }

        $handle = @fopen($realPath, 'rb');
        if (!$handle) {
            return '';
        }

        $header = (string) fread($handle, 8);
        fclose($handle);

        return $header;
    }

    private function validateMagicBytes(string $ext, string $header): ?string
    {
        if ($header === '' || trim($header, "\0") === '') {
            return null;
        }

        $rule = self::MAGIC_SIGNATURES[$ext] ?? null;
        if ($rule === null) {
            return null;
        }

        return strncmp($header, $rule['prefix'], strlen($rule['prefix'])) === 0
            ? null
            : $rule['error'];
    }

    public function messages(): array
    {
        return [
            'berkas_hasil.required' => 'Silakan pilih berkas hasil uji terlebih dahulu.',
            'berkas_hasil.file' => 'Berkas yang dikirim tidak valid.',
            'berkas_hasil.max' => 'Ukuran berkas melebihi batas maksimal 5 MB.',
            'catatan_laboran.max' => 'Catatan revisi maksimal 500 karakter.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson()) {
            throw new HttpResponseException(response()->json([
                'message' => $validator->errors()->first('berkas_hasil') ?: $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422));
        }

        $nomorTiket = (string) $this->route('nomorTiket');

        throw (new ValidationException($validator))
            ->redirectTo(route('laboran.pengujian.index', ['tiket' => $nomorTiket]));
    }
}
