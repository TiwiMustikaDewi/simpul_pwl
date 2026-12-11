<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UploadStorage
{
    public static function diskName(): string
    {
        return (string) config('filesystems.upload_disk', 'public');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    /**
     * Dapatkan instance disk yang benar-benar menyimpan file (disk aktif atau fallback 'public').
     */
    public static function resolveDiskWithFile(?string $path): ?Filesystem
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $primary = self::disk();
        if ($primary->exists($path)) {
            return $primary;
        }

        if (self::diskName() !== 'public') {
            $fallback = Storage::disk('public');
            if ($fallback->exists($path)) {
                return $fallback;
            }
        }

        return null;
    }

    public static function url(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return self::disk()->url($path);
    }

    public static function store(UploadedFile $file, string $directory): string|false
    {
        return $file->store($directory, self::diskName());
    }

    public static function exists(?string $path): bool
    {
        if (! is_string($path) || trim($path) === '') {
            return false;
        }

        return self::disk()->exists($path);
    }

    public static function delete(?string $path): bool
    {
        if (! is_string($path) || trim($path) === '') {
            return false;
        }

        $disk = self::disk();
        if (! $disk->exists($path)) {
            return false;
        }

        return $disk->delete($path);
    }
}
