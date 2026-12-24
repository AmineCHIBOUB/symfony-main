<?php

namespace App\Entity;

/** Photos servies par Unsplash : on demande la taille affichée plutôt que l'original. */
final class Photo
{
    public static function resize(?string $url, int $width, ?int $height = null): ?string
    {
        if (!$url || !str_starts_with($url, 'https://images.unsplash.com/') || str_contains($url, '?')) {
            return $url;
        }

        return sprintf('%s?auto=format&q=75&fit=crop&w=%d&h=%d', $url, $width, $height ?? $width);
    }
}
