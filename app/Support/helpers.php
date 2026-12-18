<?php

use App\Support\SeoManager;

if (!function_exists('seo')) {
    function seo(): SeoManager
    {
        return app(SeoManager::class);
    }
}

if (!function_exists('pb_text')) {
    /**
     * Render Page Builder copy with preserved line breaks.
     */
    function pb_text(?string $value): string
    {
        $value = $value ?? '';
        if ($value === '') {
            return '';
        }

        return nl2br(e($value));
    }
}

if (!function_exists('pb_image_url')) {
    function pb_image_url(mixed $path): ?string
    {
        if (!is_string($path) || trim($path) === '') {
            return null;
        }
        $path = trim($path);
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return $path;
        }

        $relative = ltrim($path, '/');
        if (str_starts_with($relative, 'assets/')) {
            return asset('frontend/' . $relative);
        }
        if (str_starts_with($relative, 'frontend/') || str_starts_with($relative, 'storage/')) {
            return asset($relative);
        }

        return str_starts_with($path, '/') && !str_starts_with($relative, 'blocks/')
            ? $path
            : asset('storage/' . $relative);
    }
}
