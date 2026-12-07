<?php

namespace App\Modules\Core\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores uploads on the private disk with random file names (the client file name is kept
 * only as metadata), returning the attributes for a documents / partner_documents row.
 */
class PrivateFileStore
{
    /** @return array{disk: string, path: string, original_name: string, mime_type: string, size: int, checksum: string} */
    public function store(UploadedFile $file, string $directory): array
    {
        $disk = config('inspireone.uploads.disk', 'local');
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $path = Storage::disk($disk)->putFileAs($directory, $file, Str::ulid()->toBase32().'.'.$extension);

        return [
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($this->safeName($file->getClientOriginalName()), 250, ''),
            'mime_type' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
        ];
    }

    private function safeName(string $name): string
    {
        $name = preg_replace('/[^\pL\pN._ -]+/u', '_', $name) ?? 'file';

        return trim($name, ' .') ?: 'file';
    }
}
