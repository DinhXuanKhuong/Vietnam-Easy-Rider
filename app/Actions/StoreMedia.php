<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Models\Media;
use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class StoreMedia
{
    public const MAX_KIB = 8192;

    private const MAX_EDGE = 8000;

    private const MAX_PIXELS = 12000000;

    private const TARGET_EDGES = [240, 480, 768, 1280, 1600];

    private const MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** @param array<string, string|null> $altText */
    public function handle(User $actor, UploadedFile $file, array $altText): Media
    {
        Gate::forUser($actor)->authorize('create', Media::class);

        if (! $file->isValid() || ! is_int($file->getSize()) || $file->getSize() > self::MAX_KIB * 1024) {
            throw $this->invalidImage();
        }

        $bytes = file_get_contents($file->getPathname(), length: self::MAX_KIB * 1024 + 1);
        if ($bytes === false || strlen($bytes) > self::MAX_KIB * 1024) {
            throw $this->invalidImage();
        }

        $info = @getimagesizefromstring($bytes);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if ($info === false || ! in_array($mime, self::MIME_TYPES, true) || $info['mime'] !== $mime) {
            throw $this->invalidImage();
        }

        [$width, $height] = $info;
        $edge = max($width, $height);
        if (min($width, $height) < 1 || $edge > self::MAX_EDGE || $width * $height > self::MAX_PIXELS) {
            throw $this->invalidImage();
        }

        $image = @imagecreatefromstring($bytes);
        if ($image === false || imagesx($image) !== $width || imagesy($image) !== $height) {
            throw $this->invalidImage();
        }
        $size = strlen($bytes);
        unset($bytes);

        $id = (string) Str::uuid();
        $disk = Storage::disk('media');
        $variants = [];

        try {
            foreach (array_unique(array_map(fn (int $target): int => min($target, $edge), self::TARGET_EDGES)) as $target) {
                $variantWidth = max(1, (int) round($width * $target / $edge));
                $variantHeight = max(1, (int) round($height * $target / $edge));
                $encoded = $this->encode($image, $variantWidth, $variantHeight);
                if (! $disk->put($id.'/'.$target.'.webp', $encoded)) {
                    throw new RuntimeException('Could not store the generated image.');
                }
                $variants[$target] = ['width' => $variantWidth, 'height' => $variantHeight];
            }

            return DB::transaction(function () use ($actor, $altText, $id, $mime, $width, $height, $size, $variants): Media {
                $media = Media::query()->create([
                    'public_id' => $id,
                    'disk' => 'media',
                    'path' => $id,
                    'mime_type' => $mime,
                    'width' => $width,
                    'height' => $height,
                    'size_bytes' => $size,
                    'variants' => $variants,
                    'created_by' => $actor->id,
                ]);

                foreach (Locale::cases() as $locale) {
                    $text = $altText[$locale->value] ?? null;
                    if (filled($text)) {
                        $media->translations()->create(['locale' => $locale, 'alt_text' => $text]);
                    }
                }

                return $media;
            });
        } catch (Throwable $error) {
            try {
                $disk->deleteDirectory($id);
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }

            throw $error;
        }
    }

    private function encode(GdImage $image, int $width, int $height): string
    {
        $resized = imagecreatetruecolor($width, $height);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        ob_start();
        try {
            $success = imagewebp($resized, null, 82);
            $encoded = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (! $success || $encoded === false || substr($encoded, 8, 4) !== 'WEBP') {
            throw new RuntimeException('Could not encode the generated image.');
        }

        return $encoded;
    }

    private function invalidImage(): ValidationException
    {
        return ValidationException::withMessages([
            'upload' => 'Upload a valid JPEG, PNG, or WebP image up to 8 MB and 12 megapixels.',
        ]);
    }
}
