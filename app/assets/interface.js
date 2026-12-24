// Petits comportements des pages : favoris, messages, thème, confirmations, ordre des playlists.

const $ = (selecteur) => document.querySelector(selecteur);

// ----- messages -----
let disparition;
function dire(texte) {
    const boite = $('#message');
    boite.textContent = texte;
    boite.hidden = false;
    clearTimeout(disparition);
    disparition = setTimeout(() => { boite.hidden = true; }, 4500);
}
document.addEventListener('message', (e) => dire(e.detail));

// ----- thème -----
$('#theme').addEventListener('click', () => {
    const sombre = document.documentElement.dataset.theme !== 'sombre';
    document.documentElement.dataset.theme = sombre ? 'sombre' : 'clair';
    try {
        localStorage.setItem('theme', sombre ? 'sombre' : 'clair');
    } catch { /* le choix ne sera pas gardé */ }
});

// ----- lien actif du menu -----
function menu() {
    for (const lien of document.querySelectorAll('[data-menu] a')) {
        const url = new URL(lien.href);
        const ici = url.pathname === location.pathname && (!url.search || url.search === location.search);
        lien.toggleAttribute('aria-current', ici);
        if (ici) lien.setAttribute('aria-current', 'page');
    }
    $('#compte')?.removeAttribute('open');
}
document.addEventListener('page:affichee', menu);
menu();

// ----- image absente : on montre le fond coloré -----
document.addEventListener('error', (e) => {
    if (e.target.matches?.('.pochette img, .photo img')) e.target.remove();
}, true);

// ----- favoris, sans recharger -----
document.addEventListener('submit', async (e) => {
    const formulaire = e.target.closest('[data-favori]');
    if (!formulaire) return;
    e.preventDefault();
    const bouton = formulaire.querySelector('button');
    bouton.disabled = true;
    try {
        const reponse = await fetch(formulaire.action, { method: 'POST', body: new FormData(formulaire), headers: { Accept: 'application/json' } });
        const { favori } = await reponse.json();
        for (const autre of document.querySelectorAll(`[data-favori="${formulaire.dataset.favori}"] button`)) {
            autre.setAttribute('aria-pressed', favori);
            autre.title = favori ? 'Retirer des favoris' : 'Ajouter aux favoris';
            autre.setAttribute('aria-label', autre.title);
        }
        dire(favori ? 'Ajouté à vos favoris.' : 'Retiré de vos favoris.');
    } catch {
        dire('Le favori n\'a pas été enregistré.');
    }
    bouton.disabled = false;
}, true);

// ----- confirmation -----
document.addEventListener('submit', (e) => {
    const formulaire = e.target.closest('[data-confirmer]');
    if (!formulaire || formulaire.dataset.accepte) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    const boite = $('#confirmation');
    boite.querySelector('p').textContent = formulaire.dataset.confirmer;
    boite.querySelector('[value=oui]').textContent = formulaire.dataset.bouton || 'Supprimer';
    boite.returnValue = '';
    boite.showModal();
    boite.addEventListener('close', () => {
        if (boite.returnValue === 'oui') {
            formulaire.dataset.accepte = '1';
            formulaire.requestSubmit();
        }
    }, { once: true });
}, true);

// ----- recherche au fil de la frappe -----
let frappe;
document.addEventListener('input', (e) => {
    if (e.target.matches('[data-direct]')) {
        clearTimeout(frappe);
        frappe = setTimeout(() => e.target.form.requestSubmit(), 350);
    }
});
document.addEventListener('change', (e) => {
    if (e.target.matches('select[data-envoi]')) e.target.form.requestSubmit();
});

// ----- titre et artiste repris de YouTube -----
document.addEventListener('change', async (e) => {
    const adresse = e.target.closest('form')?.dataset.apercu;
    if (!adresse || e.target.id !== 'music_url' || !e.target.value) return;
    try {
        const infos = await (await fetch(`${adresse}?url=${encodeURIComponent(e.target.value)}`)).json();
        if (!infos) return;
        for (const [champ, valeur] of [['#music_name', infos.titre], ['#music_auteur', infos.artiste]]) {
            if (!$(champ).value) $(champ).value = valeur;
        }
    } catch { /* le membre remplit lui-même */ }
});

// ----- ordre d'une playlist : à la souris, au doigt ou avec les flèches -----
async function enregistrer(liste) {
    const corps = new URLSearchParams({ _token: liste.dataset.jeton });
    for (const ligne of liste.querySelectorAll('[data-piste]')) corps.append('ids[]', ligne.dataset.id);
    const reponse = await fetch(liste.dataset.ordre, { method: 'POST', body: corps }).catch(() => null);
    if (!reponse?.ok) dire('Le nouvel ordre n\'a pas été enregistré.');
}
let deplacee = null;
document.addEventListener('pointerdown', (e) => {
    const poignee = e.target.closest('.poignee');
    if (!poignee) return;
    e.preventDefault();
    poignee.focus();
    deplacee = poignee.closest('[data-piste]');
    deplacee.classList.add('deplacee');
});
document.addEventListener('pointermove', (e) => {
    if (!deplacee) return;
    const cible = document.elementFromPoint(e.clientX, e.clientY)?.closest('[data-ordre] [data-piste]');
    if (!cible || cible === deplacee) return;
    const { top, height } = cible.getBoundingClientRect();
    cible[e.clientY < top + height / 2 ? 'before' : 'after'](deplacee);
});
for (const fin of ['pointerup', 'pointercancel']) {
    document.addEventListener(fin, () => {
        if (!deplacee) return;
        deplacee.classList.remove('deplacee');
        enregistrer(deplacee.closest('[data-ordre]'));
        deplacee = null;
    });
}
document.addEventListener('keydown', (e) => {
    const ligne = e.target.matches('.poignee') && e.target.closest('[data-piste]');
    const voisine = ligne && { ArrowUp: ligne.previousElementSibling, ArrowDown: ligne.nextElementSibling }[e.key];
    if (!voisine) return;
    e.preventDefault();
    voisine[e.key === 'ArrowUp' ? 'before' : 'after'](ligne);
    e.target.focus();
    enregistrer(ligne.closest('[data-ordre]'));
});

// ----- connexion à la démonstration -----
document.addEventListener('click', (e) => {
    const bouton = e.target.closest('[data-demo]');
    if (!bouton) return;
    $('#username').value = bouton.dataset.demo;
    $('#password').value = bouton.dataset.passe;
    bouton.closest('main').querySelector('form').requestSubmit();
});
