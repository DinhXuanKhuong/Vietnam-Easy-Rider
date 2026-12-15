<?php

namespace App\Http\Controllers;

use App\Models\Media;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController
{
    public function published(string $image, int $size): StreamedResponse
    {
        $media = Media::query()->publiclyAvailable()->where('public_id', $image)->firstOrFail();

        return $this->serve($media, $size, 'public, no-cache');
    }

    public function preview(string $image, int $size): StreamedResponse
    {
        $media = Media::query()->where('public_id', $image)->firstOrFail();
        Gate::authorize('view', $media);

        return $this->serve($media, $size, 'private, no-store');
    }

    private function serve(Media $media, int $size, string $cache): StreamedResponse
    {
        abort_unless(isset($media->variants[$size]), 404);

        $disk = Storage::disk($media->disk);
        $path = $media->path.'/'.$size.'.webp';
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, 'image.webp', [
            'Cache-Control' => $cache,
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
