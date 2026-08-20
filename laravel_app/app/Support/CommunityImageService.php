<?php

namespace App\Support;

use App\Models\CommunityImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CommunityImageService
{
    /**
     * @param  array<int, UploadedFile>  $uploads
     */
    public function store(Model $owner, array $uploads): void
    {
        foreach ($uploads as $upload) {
            if (! $upload instanceof UploadedFile) {
                continue;
            }

            [$binary, $mime, $width, $height, $extension] = $this->prepare($upload);
            $path = 'community-images/'.now()->format('Y/m').'/'.Str::uuid().'.'.$extension;

            Storage::disk('local')->put($path, $binary);

            $owner->images()->create([
                'disk' => 'local',
                'path' => $path,
                'original_name' => Str::limit($upload->getClientOriginalName(), 240, ''),
                'mime_type' => $mime,
                'file_size' => strlen($binary),
                'width' => $width,
                'height' => $height,
            ]);
        }
    }

    /**
     * @return array{string, string, int|null, int|null, string}
     */
    private function prepare(UploadedFile $upload): array
    {
        $source = file_get_contents($upload->getRealPath());
        $info = @getimagesize($upload->getRealPath());
        $width = $info[0] ?? null;
        $height = $info[1] ?? null;
        $mime = $info['mime'] ?? $upload->getMimeType() ?? 'image/jpeg';

        if (! function_exists('imagecreatefromstring') || ! is_string($source)) {
            $extension = match ($mime) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };

            return [(string) $source, $mime, $width, $height, $extension];
        }

        $image = @imagecreatefromstring($source);

        if ($image === false) {
            return [(string) $source, $mime, $width, $height, 'jpg'];
        }

        $targetWidth = $width;
        $targetHeight = $height;
        $maxDimension = 1800;

        if ($width && $height && max($width, $height) > $maxDimension) {
            $ratio = $maxDimension / max($width, $height);
            $targetWidth = max(1, (int) round($width * $ratio));
            $targetHeight = max(1, (int) round($height * $ratio));
            $resized = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        ob_start();
        imagewebp($image, null, 84);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        return [$binary, 'image/webp', $targetWidth, $targetHeight, 'webp'];
    }

    public function delete(CommunityImage $image): void
    {
        Storage::disk($image->disk)->delete($image->path);
        $image->delete();
    }
}
