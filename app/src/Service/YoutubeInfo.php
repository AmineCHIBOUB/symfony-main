<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Titre et artiste d'une vidéo, demandés au service public oEmbed de YouTube (sans clé). */
class YoutubeInfo
{
    public function __construct(private readonly HttpClientInterface $client)
    {
    }

    /**
     * @return array{titre: string, artiste: string}|null null si la vidéo n'existe pas ou si YouTube ne répond pas
     */
    public function find(string $videoId): ?array
    {
        try {
            // l'adresse est fixe : seul l'identifiant, déjà vérifié, vient de l'utilisateur
            $data = $this->client->request('GET', 'https://www.youtube.com/oembed', [
                'query' => ['format' => 'json', 'url' => 'https://www.youtube.com/watch?v='.$videoId],
                'timeout' => 4,
                'max_duration' => 5,
            ])->toArray();
        } catch (ExceptionInterface) {
            return null;
        }

        return self::split((string) ($data['title'] ?? ''), (string) ($data['author_name'] ?? ''));
    }

    /**
     * « Artiste - Titre (Official Video) » devient un titre et un artiste.
     *
     * @return array{titre: string, artiste: string}
     */
    public static function split(string $title, string $channel): array
    {
        $title = trim((string) preg_replace('~\s*[(\[][^)\]]*(official|officiel|video|vidéo|clip|audio|lyrics|remaster|4k|hd)[^)\]]*[)\]]~iu', '', $title));
        $parts = preg_split('~\s+[-–—]\s+~u', $title, 2) ?: [$title];

        return isset($parts[1])
            ? ['titre' => trim($parts[1]), 'artiste' => trim($parts[0])]
            : ['titre' => $title, 'artiste' => trim((string) preg_replace('~(VEVO| - Topic)$~', '', $channel))];
    }
}
