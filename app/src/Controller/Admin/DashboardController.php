<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Music;
use App\Entity\Playlist;
use App\Entity\User;
use App\Repository\CategoryRepository;
use App\Repository\ListenRepository;
use App\Repository\MusicRepository;
use App\Repository\PlaylistRepository;
use App\Repository\UserRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly MusicRepository $musicRepo,
        private readonly CategoryRepository $categoryRepo,
        private readonly PlaylistRepository $playlistRepo,
        private readonly UserRepository $userRepo,
        private readonly ListenRepository $listenRepo,
    ) {
    }

    public function index(): Response
    {
        return $this->render('admin/my-dashboard.html.twig', [
            'stats' => [
                'Morceaux' => $this->musicRepo->count([]),
                'Playlists' => $this->playlistRepo->count([]),
                'Membres' => $this->userRepo->count([]),
                'Écoutes' => $this->listenRepo->count([]),
            ],
            'days' => $this->listenRepo->countByDay(14),
            'trending' => $this->listenRepo->findTrending(new \DateTimeImmutable('-7 days'), 5),
            'categories' => $this->categoryRepo->findAllWithCount(),
            'latest' => $this->musicRepo->findLatest(5),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('YouMusic')
            ->setLocales(['fr']);
    }

    public function configureAssets(): Assets
    {
        return Assets::new()->addAssetMapperEntry('admin');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-gauge');
        yield MenuItem::section('Catalogue');
        yield MenuItem::linkToCrud('Morceaux', 'fa fa-music', Music::class);
        yield MenuItem::linkToCrud('Catégories', 'fa fa-tags', Category::class);
        yield MenuItem::linkToCrud('Playlists', 'fa fa-list', Playlist::class);
        yield MenuItem::section('Communauté');
        yield MenuItem::linkToCrud('Commentaires', 'fa fa-comment', Comment::class);
        yield MenuItem::linkToCrud('Membres', 'fa fa-users', User::class);
        yield MenuItem::section();
        yield MenuItem::linkToRoute('Retour au site', 'fa fa-arrow-left', 'app_home');
    }
}
