<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordType;
use App\Form\UsernameType;
use App\Repository\ListenRepository;
use App\Repository\MusicRepository;
use App\Repository\PlaylistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class ProfileController extends AbstractController
{
    /** Bibliothèque du membre connecté. */
    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(Request $request, ListenRepository $listenRepo): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $tab = $request->query->getString('onglet', 'favoris');

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'tab' => in_array($tab, ['favoris', 'playlists', 'ajouts', 'historique'], true) ? $tab : 'favoris',
            'history' => 'historique' === $tab ? $listenRepo->findHistory($user, 48) : [],
        ]);
    }

    /** Page publique d'un membre : ses ajouts et ses playlists publiques, jamais son e-mail. */
    #[Route('/membres/{id}', name: 'app_member', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function member(#[MapEntity(id: 'id')] User $user, MusicRepository $musicRepo, PlaylistRepository $playlistRepo): Response
    {
        return $this->render('profile/member.html.twig', [
            'member' => $user,
            'musics' => $musicRepo->findBy(['owner' => $user], ['createdAt' => 'DESC', 'id' => 'DESC'], 24),
            'playlists' => $playlistRepo->findBy(['owner' => $user, 'isPublic' => true], ['createdAt' => 'DESC'], 12),
        ]);
    }

    #[Route('/profile/compte', name: 'app_account', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function account(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
        Security $security,
        #[Autowire('%env(bool:DEMO)%')] bool $demo,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        // sur la démo en ligne, les comptes partagés doivent rester utilisables par le visiteur suivant
        $locked = $demo && str_ends_with((string) $user->getEmail(), '@youmusic.local');

        $usernameForm = $this->createForm(UsernameType::class, $user, ['disabled' => $locked])->handleRequest($request);
        if ($usernameForm->isSubmitted() && $usernameForm->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Pseudo enregistré.');

            return $this->redirectToRoute('app_account');
        }

        $passwordForm = $this->createForm(ChangePasswordType::class, null, ['disabled' => $locked])->handleRequest($request);
        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            $user->setPassword($hasher->hashPassword($user, $passwordForm->get('new')->getData()));
            $em->flush();
            // le mot de passe a changé : on garde cette session ouverte, les autres se ferment
            $security->login($user, 'form_login', 'main');
            $this->addFlash('success', 'Mot de passe changé.');

            return $this->redirectToRoute('app_account');
        }

        return $this->render('profile/account.html.twig', [
            'usernameForm' => $usernameForm,
            'passwordForm' => $passwordForm,
            'locked' => $locked,
        ]);
    }

    #[Route('/profile/supprimer', name: 'app_account_delete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
        Security $security,
        #[Autowire('%env(bool:DEMO)%')] bool $demo,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $payload = $request->getPayload();

        if ($user->isAdmin() || ($demo && str_ends_with((string) $user->getEmail(), '@youmusic.local'))) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('supprimer-compte', $payload->getString('_token')) || !$hasher->isPasswordValid($user, $payload->getString('mot_de_passe'))) {
            $this->addFlash('danger', 'Mot de passe incorrect : le compte est toujours là.');

            return $this->redirectToRoute('app_account');
        }

        $security->logout(false);
        // favoris, playlists, écoutes et commentaires partent avec le compte ; ses morceaux restent au catalogue
        $em->remove($user);
        $em->flush();

        return $this->redirectToRoute('app_home');
    }
}
