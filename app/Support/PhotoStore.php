<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Foto disimpan di disk privat (storage/app/private) dan disajikan lewat route ber-login,
 * jadi tidak perlu `storage:link` dan foto barang rumah sakit tidak bisa diakses publik.
 */
class PhotoStore
{
    public const RULES = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'];

    public static function put(?UploadedFile $file): ?string
    {
        if (! $file) {
            return null;
        }

        $ext = strtolower($file->guessExtension() ?: 'jpg');

        return $file->storeAs('photos/'.now()->format('Y/m'), Str::uuid7().'.'.$ext, 'local') ?: null;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }
}
