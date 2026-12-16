<?php

namespace App\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class TherapeuticActivityUploads
{
    public const array RULES = [
        'attachments' => ['nullable', 'array', 'max:5'],
        'attachments.*' => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp,docx,xlsx,txt', 'extensions:pdf,jpg,jpeg,png,webp,docx,xlsx,txt'],
    ];

    /**
     * @param  list<UploadedFile>  $uploads
     * @param  Closure(list<array{name: string, path: string, kind: string}>): void  $save
     */
    public function store(array $uploads, string $kind, Closure $save): void
    {
        $disk = Storage::disk('local');
        $files = [];

        try {
            foreach ($uploads as $file) {
                $path = $disk->putFile('therapeutic-activities', $file, 'private');
                if ($path === false) {
                    throw ValidationException::withMessages(['attachments' => 'No se pudo guardar el archivo adjunto.']);
                }
                $files[] = ['name' => $file->getClientOriginalName(), 'path' => $path, 'kind' => $kind];
            }

            DB::transaction(fn () => $save($files), 3);
        } catch (Throwable $error) {
            $disk->delete(array_column($files, 'path'));

            throw $error;
        }
    }
}
