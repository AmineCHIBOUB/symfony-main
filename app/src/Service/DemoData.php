<?php

namespace App\Service;

use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Listen;
use App\Entity\Music;
use App\Entity\Playlist;
use App\Entity\User;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Contenu de démonstration. Les membres, les écoutes et les commentaires sont inventés ;
 * les morceaux renvoient aux vidéos publiées sur YouTube.
 */
class DemoData
{
    public const PASSWORD = 'demo1234';

    private const PHOTOS = 'https://images.unsplash.com/photo-';

    // nom => [couleur, photo]
    private const CATEGORIES = [
        'Pop' => ['#d81e5b', '1603910234616-3b5f4a6be2b4'],
        'Rock' => ['#b3261e', '1461784121038-f088ca1e7714'],
        'Rap' => ['#b4530a', '1580656449278-e8381933522c'],
        'Électro' => ['#5b3fd1', '1506157786151-b8491531f063'],
        'Funk & Soul' => ['#8a6100', '1777428411508-94829a0c9186'],
        'Variété française' => ['#0f766e', '1511379938547-c1f69419868d'],
    ];

    // [titre, artiste, identifiant YouTube, catégorie, photo, écoutes sur deux semaines]
    private const MUSICS = [
        ['Bohemian Rhapsody', 'Queen', 'fJ9rUzIMcZQ', 'Rock', '1540039155733-5bb30b53aa14', 34],
        ['Smells Like Teen Spirit', 'Nirvana', 'hTWKbfoikeg', 'Rock', '1624391673156-a7b7f6c5fb12', 18],
        ['Back In Black', 'AC/DC', 'pAgnJDJN4VA', 'Rock', '1781756547472-46813046281c', 12],
        ['Shape of You', 'Ed Sheeran', 'JGwWNGJdvx8', 'Pop', '1541689592655-f5f52825a3b8', 15],
        ['Hello', 'Adele', 'YQHsXMglC9A', 'Pop', '1775143452250-ee0637b96b71', 21],
        ['Never Gonna Give You Up', 'Rick Astley', 'dQw4w9WgXcQ', 'Pop', '1769372741848-f3fe737fc3ff', 27],
        ['Blinding Lights', 'The Weeknd', '4NRXx6U8ABQ', 'Pop', '1671877321315-e114825a475c', 31],
        ['Lose Yourself', 'Eminem', '_Yhyp-_hX2s', 'Rap', '1608690158878-1a96b29b455b', 19],
        ['See You Again', 'Wiz Khalifa ft. Charlie Puth', 'RgKAFK5djSk', 'Rap', '1542642839-83adadcbe645', 9],
        ['Gangnam Style', 'PSY', '9bZkp7q19f0', 'Rap', '1541702467897-41915a07d3a7', 14],
        ['Faded', 'Alan Walker', '60ItHLz5WEA', 'Électro', '1672872476232-da16b45c9001', 16],
        ['Get Lucky', 'Daft Punk', '5NV6Rdv1a3I', 'Électro', '1785386405354-b211a7710ced', 38],
        ['Titanium', 'David Guetta ft. Sia', 'JRfuAukYTKg', 'Électro', '1603190287605-e6ade32fa852', 11],
        ['Uptown Funk', 'Mark Ronson ft. Bruno Mars', 'OPf0YbXqDm0', 'Funk & Soul', '1777553860193-d2afbeab04ab', 25],
        ['Despacito', 'Luis Fonsi ft. Daddy Yankee', 'kJQP7kiw5Fk', 'Funk & Soul', '1556379118-7034d926d258', 10],
        ['Papaoutai', 'Stromae', 'oiKj0Z_Xnjc', 'Variété française', '1612225330812-01a9c6b355ec', 23],
        ['Alors on danse', 'Stromae', 'VHoT4N43jK8', 'Variété française', '1506157786151-b8491531f063', 20],
        ['Djadja', 'Aya Nakamura', 'iPGgnzc34tY', 'Variété française', '1616714109948-c74fe5029a4d', 17],
    ];

    private const COMMENTS = [
        ['Get Lucky', 'Inès', 'Impossible de rester assise avec ce morceau.'],
        ['Get Lucky', 'Karim', 'La guitare du début, rien que pour ça.'],
        ['Bohemian Rhapsody', 'Léa', 'Six minutes et pas une de trop.'],
        ['Bohemian Rhapsody', 'Mélomane', 'Toujours en dernier dans mes soirées, tout le monde chante.'],
        ['Papaoutai', 'Karim', 'Le clip est aussi fort que la chanson.'],
        ['Blinding Lights', 'Inès', 'Parfait pour courir.'],
    ];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager, string $adminPassword = self::PASSWORD): void
    {
        $admin = $this->user($manager, 'admin@youmusic.local', 'Admin', $adminPassword, ['ROLE_ADMIN']);
        $user = $this->user($manager, 'user@youmusic.local', 'Mélomane', self::PASSWORD);
        $members = ['Admin' => $admin, 'Mélomane' => $user];
        foreach (['Inès' => 'ines', 'Karim' => 'karim', 'Léa' => 'lea'] as $name => $login) {
            // personne ne se connecte avec ces comptes : leur mot de passe est tiré au hasard
            $members[$name] = $this->user($manager, $login.'@youmusic.local', $name, bin2hex(random_bytes(16)));
        }

        $categories = [];
        foreach (self::CATEGORIES as $name => [$color, $photo]) {
            $categories[$name] = (new Category())->setName($name)->setColor($color)->setPhoto(self::PHOTOS.$photo);
            $manager->persist($categories[$name]);
        }

        $owners = [$user, $admin, $admin, $members['Inès'], $members['Karim'], $members['Léa']];
        $listeners = [$user, $members['Inès'], $members['Karim'], $members['Léa'], null, null];
        $musics = [];
        foreach (self::MUSICS as $i => [$name, $artist, $youtubeId, $category, $photo, $listens]) {
            $music = (new Music())
                ->setName($name)
                ->setAuteur($artist)
                ->setUrl('https://www.youtube.com/watch?v='.$youtubeId)
                ->setCover(self::PHOTOS.$photo)
                ->setCategory($categories[$category])
                ->setOwner($owners[$i % 6]);
            $manager->persist($music);
            $musics[$name] = $music;

            for ($n = 0; $n < $listens; ++$n) {
                // dates réparties sur 14 jours, toujours les mêmes d'un chargement à l'autre
                $minutes = crc32($name.$n) % (14 * 24 * 60);
                $manager->persist(new Listen($music, $listeners[crc32($n.$name) % 6], new \DateTimeImmutable("-$minutes minutes")));
            }
        }

        $favorites = [
            'Mélomane' => ['Bohemian Rhapsody', 'Get Lucky', 'Papaoutai', 'Uptown Funk'],
            'Admin' => ['Bohemian Rhapsody', 'Blinding Lights'],
            'Inès' => ['Get Lucky', 'Djadja', 'Bohemian Rhapsody'],
            'Karim' => ['Lose Yourself', 'Get Lucky', 'Bohemian Rhapsody'],
            'Léa' => ['Hello', 'Papaoutai'],
        ];
        foreach ($favorites as $member => $names) {
            foreach ($names as $name) {
                $members[$member]->addFavorite($musics[$name]);
            }
        }

        foreach (self::COMMENTS as $i => [$name, $member, $text]) {
            $manager->persist(new Comment($musics[$name], $members[$member], $text, new \DateTimeImmutable('-'.(3 + $i * 17).' hours')));
        }

        $pick = fn (string ...$names) => array_map(fn (string $n) => $musics[$n], $names);
        $this->playlist($manager, $user, 'Soirée entre amis', 'De quoi faire danser tout le monde.', true, $pick('Uptown Funk', 'Get Lucky', 'Alors on danse', 'Despacito', 'Gangnam Style'));
        $this->playlist($manager, $user, 'Classiques du rock', null, true, $pick('Bohemian Rhapsody', 'Smells Like Teen Spirit', 'Back In Black'));
        $this->playlist($manager, $user, 'Ma playlist privée', 'Visible uniquement par moi.', false, $pick('Hello', 'Faded'));
        $this->playlist($manager, $members['Inès'], 'Footing du dimanche', 'Un rythme régulier, du début à la fin.', true, $pick('Blinding Lights', 'Titanium', 'Lose Yourself', 'Get Lucky'));
        $this->playlist($manager, $members['Léa'], 'Route de nuit', 'Pour les longs trajets.', true, $pick('Faded', 'Hello', 'See You Again', 'Papaoutai'));

        $manager->flush();
    }

    /**
     * @param list<string> $roles
     */
    private function user(ObjectManager $manager, string $email, string $username, string $password, array $roles = []): User
    {
        $user = (new User())->setEmail($email)->setUsername($username)->setRoles($roles);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $manager->persist($user);

        return $user;
    }

    /**
     * @param Music[] $musics
     */
    private function playlist(ObjectManager $manager, User $owner, string $name, ?string $description, bool $public, array $musics): void
    {
        $playlist = (new Playlist())->setName($name)->setDescription($description)->setIsPublic($public);
        $owner->addPlaylist($playlist);
        foreach ($musics as $music) {
            $playlist->addMusic($music);
        }
        $manager->persist($playlist);
    }
}
