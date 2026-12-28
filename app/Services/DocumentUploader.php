<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentUploader
{
    // simpan ke storage/app/{dir}, balikin path publik
    public static function upload(UploadedFile $file, string $dir = 'documents'): string
    {
        $name = now()->format('Ymd_His').'_'.preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());

        return $file->storeAs($dir, $name, 'public');
    }

    public static function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
