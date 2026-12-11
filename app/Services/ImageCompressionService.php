<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

class ImageCompressionService
{
    public function compressAndStoreImage(
        UploadedFile $file,
        string $directory,
        string $disk = 'local',
        int $maxWidth = 1920,
        int $quality = 80
    ): string {
        $path = $directory . '/' . uniqid('image_') . '.jpg';

        $encoded = ImageManager::usingDriver(new Driver())
            ->decodePath($file->getRealPath())
            ->scaleDown(width: $maxWidth)
            ->encode(new JpegEncoder(quality: $quality));

        Storage::disk($disk)->put($path, (string) $encoded);

        return $path;
    }
}

