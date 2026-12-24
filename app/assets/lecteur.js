// Lecteur permanent : une file d'attente, lue par YouTube ou par le navigateur pour un fichier audio.

const $ = (selecteur) => document.querySelector(selecteur);
const barre = $('#lecteur');
const audio = new Audio();
const ecoute = barre.dataset.ecoute; // adresse où signaler une écoute, avec 0 à la place de l'identifiant

let file = [];
let rang = -1;
let melange = false;
let repete = 'non'; // non, tout, un
let youtube = null; // lecteur de la vidéo, créé à la première lecture
let enLecture = false;
let secondes = 0; // temps réellement écouté du morceau en cours
let signale = false;
let reprise = 0;

const piste = () => file[rang];
const moteur = () => (piste()?.audio ? 'audio' : 'youtube');

function temps(s) {
    s = Math.floor(s || 0);
    return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
}

function position() {
    return moteur() === 'audio' ? [audio.currentTime, audio.duration || 0] : [youtube?.getCurrentTime?.() || reprise, youtube?.getDuration?.() || 0];
}

function dire(texte) {
    document.dispatchEvent(new CustomEvent('message', { detail: texte }));
}

// ----- YouTube -----

let api = null;
function chargerApi() {
    api ??= new Promise((ok, echec) => {
        window.onYouTubeIframeAPIReady = ok;
        const script = document.createElement('script');
        script.src = 'https://www.youtube.com/iframe_api';
        script.onerror = echec;
        document.head.append(script);
        setTimeout(echec, 10000);
    }).catch((erreur) => {
        api = null; // un nouvel essai reste possible
        throw erreur;
    });
    return api;
}

async function lireYoutube(p, depart) {
    try {
        await chargerApi();
    } catch {
        dire('YouTube ne répond pas. Réessayez dans un instant.');
        return;
    }
    if (piste() !== p) {
        return; // un autre morceau a été choisi entre-temps
    }
    if (youtube?.loadVideoById) {
        youtube.loadVideoById(p.youtube, depart);
        return;
    }
    youtube = new window.YT.Player('video', {
        host: 'https://www.youtube-nocookie.com',
        videoId: p.youtube,
        width: '100%',
        height: '100%',
        playerVars: { autoplay: 1, playsinline: 1, rel: 0, start: Math.floor(depart) },
        events: {
            onReady: (e) => {
                e.target.setVolume(Number($('#volume').value));
                if (piste()?.youtube && piste().youtube !== p.youtube) {
                    e.target.loadVideoById(piste().youtube);
                }
            },
            onStateChange: (e) => {
                if (moteur() !== 'youtube') return;
                if (e.data === 0) fini();
                if (e.data === 1) etat(true);
                if (e.data === 2) etat(false);
            },
            onError: () => {
                if (moteur() !== 'youtube') return;
                dire(`« ${piste().titre} » ne peut pas être lu ici.`);
                // éviter une boucle si toute la file est bloquée
                if (rang < file.length - 1) setTimeout(() => jouer(rang + 1), 1500);
            },
        },
    });
}

// ----- commandes -----

function jouer(n, depart = 0) {
    if (!file[n]) return;
    rang = n;
    secondes = 0;
    signale = false;
    reprise = 0;
    const p = piste();
    audio.pause();
    if (p.audio) {
        youtube?.pauseVideo?.();
        audio.src = p.audio;
        audio.currentTime = depart;
        audio.play().catch(() => etat(false));
    } else {
        lireYoutube(p, depart);
    }
    dessiner();
}

function basculer() {
    if (!piste()) return;
    if (moteur() === 'audio') {
        if (!audio.src) return jouer(rang, reprise);
        return audio.paused ? audio.play() : audio.pause();
    }
    if (!youtube?.getPlayerState || youtube.getVideoData?.()?.video_id !== piste().youtube) {
        return jouer(rang, reprise);
    }
    return enLecture ? youtube.pauseVideo() : youtube.playVideo();
}

function suivant() {
    if (melange && file.length > 1) {
        let n = rang;
        while (n === rang) n = Math.floor(Math.random() * file.length);
        return jouer(n);
    }
    if (rang < file.length - 1) return jouer(rang + 1);
    if (repete === 'tout') return jouer(0);
    return etat(false);
}

function precedent() {
    // comme sur un lecteur de disque : revient d'abord au début du morceau
    if (position()[0] > 4 || rang === 0) return chercher(0);
    return jouer(rang - 1);
}

function fini() {
    if (repete === 'un') return jouer(rang);
    if (rang === file.length - 1 && repete === 'non' && !melange) return etat(false);
    return suivant();
}

function chercher(s) {
    if (moteur() === 'audio') audio.currentTime = s;
    else youtube?.seekTo?.(s, true);
    avancer();
}

audio.addEventListener('playing', () => etat(true));
audio.addEventListener('pause', () => moteur() === 'audio' && etat(false));
audio.addEventListener('ended', fini);
audio.addEventListener('error', () => audio.src && moteur() === 'audio' && dire(`« ${piste().titre} » ne peut pas être lu.`));

// ----- affichage -----

function etat(lecture) {
    enLecture = lecture;
    dessiner();
}

function icone(bouton, nom, libelle) {
    const use = bouton.querySelector('use');
    use.setAttribute('href', use.getAttribute('href').replace(/#.*/, '#' + nom));
    bouton.setAttribute('aria-label', libelle);
    bouton.title = libelle;
}

function dessiner() {
    const p = piste();
    barre.hidden = !p;
    document.body.classList.toggle('avec-lecteur', !!p);
    document.body.classList.toggle('avec-video', !!p && moteur() === 'youtube' && !!youtube);
    // tous les boutons « lire » du morceau en cours deviennent « pause »
    for (const b of document.querySelectorAll('[data-lire]')) {
        const ici = !!p && b.closest('[data-piste]')?.dataset.id === String(p.id);
        b.closest('[data-piste]')?.classList.toggle('en-cours', ici);
        icone(b, ici && enLecture ? 'pause' : 'play', ici && enLecture ? 'Pause' : 'Lire');
    }
    if (!p) return;
    $('#lecteur-image').src = p.image || '';
    $('#lecteur-image').hidden = !p.image;
    $('#lecteur-titre').textContent = p.titre;
    $('#lecteur-titre').href = barre.dataset.fiche.replace('0', p.id);
    $('#lecteur-artiste').textContent = p.artiste;
    icone($('#lire'), enLecture ? 'pause' : 'play', enLecture ? 'Pause' : 'Lire');
    $('#melange').setAttribute('aria-pressed', melange);
    $('#repete').setAttribute('aria-pressed', repete !== 'non');
    $('#repete').classList.toggle('un', repete === 'un');
    $('#repete').title = { non: 'Répéter', tout: 'Répète toute la file', un: 'Répète ce morceau' }[repete];

    const liste = $('#file-liste');
    liste.replaceChildren(...file.map((f, i) => {
        const ligne = $('#modele-file').content.firstElementChild.cloneNode(true);
        ligne.classList.toggle('en-cours', i === rang);
        ligne.querySelector('strong').textContent = f.titre;
        ligne.querySelector('small').textContent = f.artiste;
        ligne.querySelector('img').src = f.image || '';
        ligne.querySelector('.file-choix').addEventListener('click', () => jouer(i));
        ligne.querySelector('.file-retirer').addEventListener('click', () => retirer(i));
        return ligne;
    }));
    avancer();
    garder();
}

function retirer(i) {
    if (i === rang) {
        if (file.length === 1) return;
        file.splice(i, 1);
        return jouer(Math.min(i, file.length - 1));
    }
    file.splice(i, 1);
    if (i < rang) rang--;
    return dessiner();
}

function avancer() {
    const [ou, total] = position();
    const curseur = $('#avance');
    if (!curseur.matches(':active')) {
        curseur.max = total || 100;
        curseur.value = ou;
        curseur.style.setProperty('--part', (total ? (ou / total) * 100 : 0) + '%');
    }
    $('#temps').textContent = temps(ou);
    $('#duree').textContent = temps(total);
}

setInterval(() => {
    if (!enLecture) return;
    avancer();
    secondes += 0.5;
    if (!signale && secondes >= 8) {
        signale = true;
        fetch(ecoute.replace('0', piste().id), { method: 'POST', body: new URLSearchParams({ _token: barre.dataset.jeton }) }).catch(() => {});
    }
    garder();
}, 500);

// la file survit à un rechargement de la page, le temps de l'onglet
function garder() {
    try {
        sessionStorage.setItem('file', JSON.stringify({ file, rang, ou: position()[0] }));
    } catch { /* stockage refusé : la file ne sera pas gardée */ }
}
try {
    const garde = JSON.parse(sessionStorage.getItem('file'));
    if (garde?.file?.length) {
        ({ file, rang } = garde);
        reprise = garde.ou || 0;
    }
    $('#volume').value = localStorage.getItem('volume') ?? 80;
} catch { /* rien à reprendre */ }

function volume() {
    const v = Number($('#volume').value);
    audio.volume = v / 100;
    youtube?.setVolume?.(v);
    icone($('#muet'), v ? 'volume-2' : 'volume-x', v ? 'Couper le son' : 'Remettre le son');
    $('#volume').style.setProperty('--part', v + '%');
    try {
        localStorage.setItem('volume', v);
    } catch { /* stockage refusé */ }
}

// ----- actions -----

const lireDonnees = (element) => JSON.parse(element.dataset.piste);

document.addEventListener('click', (e) => {
    const bouton = e.target.closest('[data-lire], [data-tout-lire], [data-ajouter-file]');
    if (!bouton) return;
    e.preventDefault();
    if (bouton.matches('[data-tout-lire]')) {
        const toutes = [...document.querySelectorAll(bouton.dataset.toutLire + ' [data-piste]')].map(lireDonnees).filter((p) => p.youtube || p.audio);
        if (!toutes.length) return dire('Aucun morceau à lire ici.');
        file = toutes;
        return jouer(0);
    }
    const element = bouton.closest('[data-piste]');
    const p = lireDonnees(element);
    if (bouton.matches('[data-ajouter-file]')) {
        if (!file.length) {
            file = [p];
            return jouer(0);
        }
        file.splice(rang + 1, 0, p);
        dessiner();
        return dire(`« ${p.titre} » sera lu ensuite.`);
    }
    if (piste()?.id === p.id) return basculer();
    // les autres morceaux de la même liste forment la file
    const voisins = [...(element.closest('[data-liste]') || element.parentElement).querySelectorAll('[data-piste]')].map(lireDonnees).filter((v) => v.youtube || v.audio);
    file = voisins.length ? voisins : [p];
    return jouer(file.findIndex((v) => v.id === p.id));
});

$('#lire').addEventListener('click', basculer);
$('#suivant').addEventListener('click', suivant);
$('#precedent').addEventListener('click', precedent);
$('#melange').addEventListener('click', () => { melange = !melange; dessiner(); });
$('#repete').addEventListener('click', () => { repete = { non: 'tout', tout: 'un', un: 'non' }[repete]; dessiner(); });
$('#avance').addEventListener('change', (e) => chercher(Number(e.target.value)));
$('#avance').addEventListener('input', (e) => { $('#temps').textContent = temps(e.target.value); e.target.style.setProperty('--part', (e.target.value / e.target.max) * 100 + '%'); });
$('#volume').addEventListener('input', volume);
let avantMuet = 80;
$('#muet').addEventListener('click', () => {
    const v = $('#volume');
    if (Number(v.value)) avantMuet = v.value;
    v.value = Number(v.value) ? 0 : avantMuet;
    volume();
});
$('#file-bouton').addEventListener('click', () => {
    const ouverte = $('#file').hidden;
    $('#file').hidden = !ouverte;
    $('#file-bouton').setAttribute('aria-expanded', ouverte);
});
$('#video-taille').addEventListener('click', () => document.body.classList.toggle('video-grande'));

document.addEventListener('keydown', (e) => {
    if (e.code === 'Space' && piste() && !e.target.closest('input, textarea, select, button, a, [contenteditable]')) {
        e.preventDefault();
        basculer();
    }
});
document.addEventListener('page:affichee', dessiner);

volume();
dessiner();
