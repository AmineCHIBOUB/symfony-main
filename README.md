# YouMusic

[![CI](https://github.com/AmineCHIBOUB/symfony-main/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/AmineCHIBOUB/symfony-main/actions/workflows/ci.yml)

Site de partage de musique, en **Symfony 7.2** : chaque membre ajoute ses morceaux, compose des playlists et écoute celles des autres, dans un lecteur qui continue de jouer quand on change de page.

![Accueil](captures/accueil.png)

| Playlist | Un morceau |
|---|---|
| ![Playlist](captures/playlist.png) | ![Morceau](captures/morceau.png) |

## Voir le site

**[youmusic-demo.onrender.com](https://youmusic-demo.onrender.com)**

Le catalogue s'écoute sans compte. Les membres sont fictifs. Après une période sans visite, le premier chargement prend environ une minute.

## Ce que fait le site

| Visiteur | Membre | Administrateur |
|---|---|---|
| Lecteur permanent : file d'attente, aléatoire, répétition, volume | Ajout d'un morceau : titre et artiste repris du lien YouTube, doublons signalés | Écoutes des 14 derniers jours et classements |
| Classement des plus écoutés de la semaine | Favoris, historique et mix du jour selon ses goûts | Gestion des morceaux, catégories et playlists |
| Catalogue : recherche au fil de la frappe, style, tri | Playlists publiques ou privées, ordre modifiable en glissant ou au clavier | Modération des commentaires |
| Pages des membres et playlists publiques | Commentaires, changement de mot de passe, suppression du compte | Rôles des membres |

Thème clair ou sombre, et une version pour téléphone.

## Points techniques

- **Lecteur** (`assets/lecteur.js`) : YouTube, ou le navigateur pour un fichier audio. YouTube n'est chargé qu'à la première lecture.
- **Navigation sans rechargement** (`assets/pages.js`, 90 lignes, sans bibliothèque) : liens, formulaires et retour arrière. Sans JavaScript, le site reste utilisable, sauf l'écoute.
- **Données** : Doctrine ORM 3. `User`, `Music`, `Category`, `Playlist`, `Listen`, `Comment`. Classement par écoutes, historique et mix calculés en base.
- **Droits** : voters `MusicVoter` et `PlaylistVoter`. Une playlist privée n'est visible que par son propriétaire ou un administrateur.
- **Sécurité** : jeton CSRF sur chaque action, connexion bloquée 10 minutes après 5 échecs, e-mails jamais montrés aux autres membres, redirections limitées au site, en-têtes de sécurité.
- **Tests** : 54 tests PHPUnit (entités, droits, parcours complets). GitHub Actions y ajoute la migration sur un vrai MySQL 8 et le démarrage de l'image Docker.

## Installer

Avec Docker :

```bash
docker compose up -d --build
docker compose exec web composer install
docker compose exec web php bin/console doctrine:migrations:migrate -n
docker compose exec web php bin/console doctrine:fixtures:load -n
```

Le site est sur http://localhost:8001 et phpMyAdmin sur http://localhost:8080.

Comptes créés par les données d'exemple, pour un usage local uniquement : `admin@youmusic.local` et `user@youmusic.local`, mot de passe `demo1234`.

## Lancer les tests

```bash
docker compose exec web php bin/phpunit --testdox
```

Ils utilisent une base SQLite jetable, sans rien configurer.

## Mettre en ligne

Le `Dockerfile` à la racine contient tout le site. Le fichier `render.yaml` prépare une démonstration sur Render : New, puis Blueprint, puis ce dépôt.

| Variable | Rôle |
|---|---|
| `APP_SECRET` | obligatoire, une longue valeur aléatoire |
| `DATABASE_URL` | MySQL en production ; sans elle, une base SQLite dans le conteneur |
| `DEMO` | `1` charge les données d'exemple et protège les comptes partagés |
| `ADMIN_PASSWORD` | mot de passe du compte `admin@youmusic.local` de la démonstration |

## Crédits

Photos [Unsplash](https://unsplash.com/license), icônes [Lucide](https://lucide.dev) (ISC), polices Bricolage Grotesque et Hanken Grotesk (OFL). Les membres, écoutes et commentaires d'exemple sont fictifs ; les morceaux sont lus depuis YouTube et appartiennent à leurs auteurs.

## Auteur

Amine CHIBOUB · [GitHub](https://github.com/AmineCHIBOUB)
