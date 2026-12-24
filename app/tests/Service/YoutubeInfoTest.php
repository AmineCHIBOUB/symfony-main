<?php

namespace App\Tests\Service;

use App\Service\YoutubeInfo;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class YoutubeInfoTest extends TestCase
{
    /**
     * @dataProvider titres
     */
    public function testSepareLArtisteDuTitre(string $video, string $chaine, string $artiste, string $titre): void
    {
        self::assertSame(['titre' => $titre, 'artiste' => $artiste], YoutubeInfo::split($video, $chaine));
    }

    /**
     * @return iterable<array{string, string, string, string}>
     */
    public static function titres(): iterable
    {
        yield ['Queen – Bohemian Rhapsody (Official Video Remastered)', 'Queen Official', 'Queen', 'Bohemian Rhapsody'];
        yield ['Aya Nakamura - Djadja (Clip officiel)', 'Aya Nakamura', 'Aya Nakamura', 'Djadja'];
        yield ['Hello', 'AdeleVEVO', 'Adele', 'Hello'];
    }

    public function testVideoInconnueOuServiceEnPanne(): void
    {
        self::assertNull((new YoutubeInfo(new MockHttpClient(new MockResponse('Not Found', ['http_code' => 404]))))->find('dQw4w9WgXcQ'));
        self::assertNull((new YoutubeInfo(new MockHttpClient(new MockResponse('pas du json'))))->find('dQw4w9WgXcQ'));
    }
}
