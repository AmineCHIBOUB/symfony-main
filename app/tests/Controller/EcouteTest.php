<?php

namespace App\Tests\Controller;

use App\Entity\Comment;
use App\Entity\Listen;
use App\Entity\Music;
use App\Entity\Playlist;
use App\Entity\User;
use App\Repository\MusicRepository;

/** Écoutes, commentaires, mix, ordre des playlists et compte. */
final class EcouteTest extends AppWebTestCase
{
    private function morceau(string $nom): Music
    {
        return $this->em->getRepository(Music::class)->findOneBy(['name' => $nom]);
    }

    public function testUneEcouteRepeteeNeCompteQuUneFois(): void
    {
        $id = $this->morceau('Hello')->getId();
        $jeton = $this->client->request('GET', '/')->filter('#lecteur')->attr('data-jeton');
        $avant = $this->em->getRepository(Listen::class)->count(['music' => $id]);

        $this->client->request('POST', "/music/$id/ecoute", ['_token' => $jeton]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('POST', "/music/$id/ecoute", ['_token' => $jeton]);
        self::assertSame($avant + 1, $this->em->getRepository(Listen::class)->count(['music' => $id]));

        $this->client->request('POST', "/music/$id/ecoute", ['_token' => 'faux']);
        self::assertResponseStatusCodeSame(302); // refus : un visiteur est envoyé à la connexion
        self::assertSame($avant + 1, $this->em->getRepository(Listen::class)->count(['music' => $id]));
    }

    public function testCommenterPuisSupprimerSonCommentaire(): void
    {
        $id = $this->morceau('Hello')->getId();
        $this->connecter('user@youmusic.local');
        $this->client->request('GET', "/music/$id");
        $this->client->submitForm('Publier', ['texte' => '<b>Superbe</b>']);
        self::assertResponseRedirects("/music/$id");
        $page = $this->client->followRedirect();
        self::assertSelectorTextContains('.commentaires', '<b>Superbe</b>'); // affiché tel quel, jamais interprété

        $this->client->submit($page->filter('.commentaires form')->form());
        self::assertSame(0, $this->em->getRepository(Comment::class)->count(['music' => $id]));

        $this->client->request('GET', "/music/$id");
        $this->client->submitForm('Publier', ['texte' => str_repeat('a', 501)]);
        self::assertSame(0, $this->em->getRepository(Comment::class)->count(['music' => $id]));
    }

    public function testOnNeSupprimePasLeCommentaireDUnAutre(): void
    {
        $autre = $this->em->getRepository(Comment::class)->findOneBy(['text' => 'Parfait pour courir.']);
        $this->connecter('user@youmusic.local');
        $this->client->request('POST', '/music/commentaires/'.$autre->getId().'/delete');
        self::assertResponseStatusCodeSame(403);
    }

    public function testLeMixProposeDuNouveauDansLesStylesAimes(): void
    {
        $user = $this->connecter('user@youmusic.local');
        /** @var MusicRepository $repo */
        $repo = $this->em->getRepository(Music::class);
        $mix = $repo->findMix($user);

        self::assertNotEmpty($mix);
        foreach ($mix as $music) {
            self::assertFalse($user->hasFavorite($music));
        }
        self::assertEquals($mix, $repo->findMix($user), 'Le mix ne change pas dans la journée.');

        $nouveau = (new User())->setEmail('n@test.fr')->setPassword('x');
        $this->em->persist($nouveau);
        $this->em->flush();
        self::assertSame([], $repo->findMix($nouveau));
    }

    public function testOrdreDUnePlaylist(): void
    {
        $playlist = $this->em->getRepository(Playlist::class)->findOneBy(['name' => 'Classiques du rock']);
        $id = $playlist->getId();
        $ids = array_reverse(array_map(fn (Music $m) => $m->getId(), $playlist->getOrderedMusics()));
        $this->connecter('user@youmusic.local');
        $jeton = $this->client->request('GET', "/playlists/$id")->filter('#titres')->attr('data-jeton');

        $this->client->request('POST', "/playlists/$id/ordre", ['_token' => $jeton, 'ids' => [...$ids, 99999, ['x']]]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', "/playlists/$id");
        self::assertSame(array_map('strval', $ids), $this->client->getCrawler()->filter('#titres [data-piste]')->extract(['data-id']));

        $this->connecter('ines@youmusic.local');
        $this->client->request('POST', "/playlists/$id/ordre", ['_token' => $jeton, 'ids' => $ids]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testLaMemeVideoNEstPasAjouteeDeuxFois(): void
    {
        $this->connecter('user@youmusic.local');
        $this->client->request('GET', '/music/new');
        $this->client->submitForm('Ajouter au catalogue', ['music[name]' => 'Encore', 'music[url]' => 'https://youtu.be/5NV6Rdv1a3I?t=3']);
        self::assertResponseRedirects('/music/'.$this->morceau('Get Lucky')->getId());
        self::assertSame(0, $this->em->getRepository(Music::class)->count(['name' => 'Encore']));
    }

    public function testRechercheAvecUnCaractereSpecial(): void
    {
        self::assertCount(0, $this->client->request('GET', '/music?q=%25')->filter('#resultats .carte'));
        self::assertCount(1, $this->client->request('GET', '/music?q=AC/DC')->filter('#resultats .carte'));
    }

    public function testPageDUnMembreSansSonEmail(): void
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'user@youmusic.local']);
        $this->client->request('GET', '/membres/'.$user->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Mélomane');
        self::assertStringNotContainsString('user@youmusic.local', $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('Ma playlist privée', $this->client->getResponse()->getContent());
    }

    public function testFavoriSansRechargerLaPage(): void
    {
        $id = $this->morceau('Hello')->getId();
        $this->connecter('user@youmusic.local');
        $formulaire = $this->client->request('GET', "/music/$id")->filter('.fiche [data-favori]')->form();
        $this->client->request('POST', $formulaire->getUri(), $formulaire->getPhpValues(), [], ['HTTP_ACCEPT' => 'application/json']);
        self::assertSame(['favori' => true], json_decode($this->client->getResponse()->getContent(), true));
    }

    public function testChangerSonMotDePasseDemandeLActuel(): void
    {
        $this->connecter('user@youmusic.local');
        $this->client->request('GET', '/profile/compte');
        $this->client->submitForm('Changer le mot de passe', ['change_password[current]' => 'faux', 'change_password[new]' => 'nouveau-passe']);
        self::assertSelectorTextContains('body', 'Ce mot de passe est incorrect.');

        $this->client->submitForm('Changer le mot de passe', ['change_password[current]' => 'demo1234', 'change_password[new]' => 'nouveau-passe']);
        self::assertResponseRedirects('/profile/compte');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testSupprimerSonCompteGardeSesMorceaux(): void
    {
        $user = $this->connecter('user@youmusic.local');
        $id = $user->getId();
        $this->client->request('GET', '/profile/compte');
        $this->client->submitForm('Supprimer mon compte', ['mot_de_passe' => 'faux']);
        self::assertNotNull($this->em->getRepository(User::class)->find($id));

        $this->client->followRedirect();
        $this->client->submitForm('Supprimer mon compte', ['mot_de_passe' => 'demo1234']);
        self::assertResponseRedirects('/');
        $this->em->clear();
        self::assertNull($this->em->getRepository(User::class)->find($id));
        self::assertNull($this->morceau('Bohemian Rhapsody')->getOwner());
        $this->client->request('GET', '/profile');
        self::assertResponseRedirects('/login');
    }

    public function testConnexionBloqueeApresCinqEchecs(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->client->request('GET', '/login');
            $this->client->submitForm('Se connecter', ['_username' => 'user@youmusic.local', '_password' => 'faux']);
        }
        $this->client->request('GET', '/login');
        $this->client->submitForm('Se connecter', ['_username' => 'user@youmusic.local', '_password' => 'demo1234']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.annonce.danger', '10 minutes');
    }

    public function testRedirectionApresFavoriResteSurLeSite(): void
    {
        $id = $this->morceau('Hello')->getId();
        $this->connecter('user@youmusic.local');
        foreach (['//pirate.example', '/\\pirate.example', "/\t/pirate.example"] as $retour) {
            $champs = $this->client->request('GET', "/music/$id")->filter('.fiche [data-favori]')->form()->getPhpValues();
            $this->client->request('POST', "/music/$id/favorite", ['_back' => $retour] + $champs);
            self::assertResponseRedirects("/music/$id");
        }
    }
}
