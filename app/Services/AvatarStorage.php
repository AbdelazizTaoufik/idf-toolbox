<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

/**
 * Stores profile pictures publicly (served directly via URL) and crops/
 * compresses them server-side so users don't need to worry about file size.
 */
class AvatarStorage
{
    private const DIMENSION = 512;
    private const JPEG_QUALITY = 85;

    public function store(UploadedFile $file): string
    {
        $image = Image::make($file->getRealPath());

        $image->orientate();
        $image->fit(self::DIMENSION, self::DIMENSION);

        $path = 'avatars/'.Str::uuid()->toString().'.jpg';

        Storage::disk('public')->put($path, (string) $image->encode('jpg', self::JPEG_QUALITY));

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
