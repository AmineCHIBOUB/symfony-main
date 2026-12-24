// Change de page sans recharger le site, pour que la musique continue.
// Sans JavaScript, les liens et les formulaires fonctionnent normalement.

const zone = document.getElementById('page');
let demande = null;

function afficher(html, url, historique) {
    const page = new DOMParser().parseFromString(html, 'text/html');
    const contenu = page.getElementById('page');
    if (!contenu) {
        // page hors du site principal (administration, erreur du serveur)
        location.href = url;
        return;
    }
    const memePage = new URL(url).pathname === location.pathname;
    zone.replaceChildren(...contenu.childNodes);
    document.title = page.title;
    if (historique && url !== location.href) {
        history.pushState({}, '', url);
    }
    if (!memePage) {
        window.scrollTo(0, 0);
        zone.focus({ preventScroll: true });
    }
    document.dispatchEvent(new CustomEvent('page:affichee'));
}

export async function aller(url, options = {}, historique = true) {
    demande?.abort();
    demande = new AbortController();
    document.documentElement.classList.add('charge');
    try {
        const reponse = await fetch(url, { ...options, signal: demande.signal, headers: { Accept: 'text/html' } });
        afficher(await reponse.text(), reponse.url, historique);
    } catch (erreur) {
        if (erreur.name === 'AbortError') {
            return;
        }
        document.dispatchEvent(new CustomEvent('message', { detail: 'Connexion impossible. Vérifiez votre réseau.' }));
    }
    document.documentElement.classList.remove('charge');
}

document.addEventListener('click', (e) => {
    const lien = e.target.closest('a[href]');
    if (!lien || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
        return;
    }
    if (lien.target || lien.origin !== location.origin || lien.closest('[data-complet]') || lien.getAttribute('href').startsWith('#')) {
        return;
    }
    e.preventDefault();
    aller(lien.href);
});

document.addEventListener('submit', (e) => {
    const formulaire = e.target;
    if (e.defaultPrevented || formulaire.closest('[data-complet]') || formulaire.method === 'dialog') {
        return;
    }
    e.preventDefault();
    const donnees = new FormData(formulaire, e.submitter);
    if (formulaire.method === 'get') {
        const url = new URL(formulaire.action);
        url.search = new URLSearchParams([...donnees].filter(([, valeur]) => valeur !== ''));
        aller(url.href);
    } else {
        aller(formulaire.action, { method: 'POST', body: donnees });
    }
});

window.addEventListener('popstate', () => aller(location.href, {}, false));
