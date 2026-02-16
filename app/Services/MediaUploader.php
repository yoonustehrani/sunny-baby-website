<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class MediaUploader
{
    public function upload(UploadedFile $file, ?string $directory = null): Media
    {
        try {
            DB::beginTransaction();
            $directory = $directory ?? 'uploads/' . now()->format('Y/m');

            // Store original
            $path = $file->store($directory, 'public');

            $filename = basename($path);

            $media = Media::create([
                'directory'      => $directory,
                'filename'       => $filename,
                'original_name'  => $file->getClientOriginalName(),
                'mime_type'      => $file->getMimeType(),
                'size'           => $file->getSize(),
            ]);

            // Image handling
            if (str_starts_with($file->getMimeType(), 'image/')) {
                $image = ImageManager::gd()->read($file->getRealPath());
                $media->update([
                    'width'  => $image->width(),
                    'height' => $image->height(),
                ]);

                $thumbnail_name = preg_replace('/(\.[^.]+)$/', '_thumb.webp', $filename);

                $image->encode(new WebpEncoder(quality: 10))
                    ->save(
                        Storage::disk('public')->path($directory . '/' . $thumbnail_name)
                    );

                $media->update([
                    'thumbnail' => $thumbnail_name,
                ]);
            }
            DB::commit();
            return $media;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}