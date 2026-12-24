<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\CategoryRepository;
use App\Repository\ListenRepository;
use App\Repository\MusicRepository;
use App\Repository\PlaylistRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        MusicRepository $musicRepo,
        CategoryRepository $categoryRepo,
        PlaylistRepository $playlistRepo,
        UserRepository $userRepo,
        ListenRepository $listenRepo,
    ): Response {
        $user = $this->getUser();
        $member = $user instanceof User ? $user : null;

        return $this->render('home/index.html.twig', [
            'latest' => $musicRepo->findLatest(10),
            'trending' => $listenRepo->findTrending(new \DateTimeImmutable('-7 days'), 8),
            'history' => $member ? $listenRepo->findHistory($member, 6) : [],
            'mix' => $member ? $musicRepo->findMix($member, 10) : [],
            'categories' => $categoryRepo->findAllWithCount(),
            'playlists' => $playlistRepo->findPublic(5),
            'stats' => [
                'musics' => $musicRepo->count([]),
                'users' => $userRepo->count([]),
                'playlists' => $playlistRepo->count(['isPublic' => true]),
            ],
        ]);
    }
}
