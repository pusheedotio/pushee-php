<?php

declare(strict_types=1);

namespace Pushee\Resources;

/**
 * Image uploads for messages (docs/api.md, "POST /api/v1/media"). The URL works in every `image_url`.
 */
final class Media extends Resource
{
    /**
     * Uploads a JPEG, PNG, GIF or WebP image (at most 5 MiB) and returns its public URL.
     *
     * `$image` is the raw file contents (`file_get_contents('hero.png')`), or the image already
     * base64-encoded, with or without a `data:image/...;base64,` prefix. Pushee reads the type from
     * the bytes; a refused image is a `ValidationException` and is never retried.
     *
     * @return string the URL, for `image_url`
     */
    public function upload(string $image): string
    {
        $data = self::isImage($image) ? base64_encode($image) : trim($image);

        $response = $this->send('POST', 'media', ['data' => $data]);

        return is_string($response['url'] ?? null) ? $response['url'] : '';
    }

    /**
     * Uploads the image file at `$path`; see `upload()`.
     */
    public function uploadFile(string $path): string
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            throw new \InvalidArgumentException("Could not read the image file [{$path}].");
        }

        return $this->upload(base64_encode($contents));
    }

    /**
     * Raw image bytes rather than base64 text: JPEG, PNG, GIF or WebP magic numbers.
     */
    private static function isImage(string $bytes): bool
    {
        return str_starts_with($bytes, "\xFF\xD8\xFF")
            || str_starts_with($bytes, "\x89PNG\r\n\x1A\n")
            || str_starts_with($bytes, 'GIF87a')
            || str_starts_with($bytes, 'GIF89a')
            || (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP');
    }
}
