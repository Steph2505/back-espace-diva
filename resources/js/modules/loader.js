/**
 * Indicateurs de chargement, automatiques sur toute l'application.
 *
 *  1) BARRE DE PROGRESSION en haut de l'écran : dès qu'une requête (axios ou fetch) ou une navigation
 *     est en cours. Elle n'apparaît qu'après 120 ms : une réponse rapide ne fait pas clignoter l'écran.
 *  2) VOILE avec spinner et message : quand un formulaire est envoyé (« Enregistrement en cours… »).
 *     Il bloque aussi le double envoi.
 *
 * Opt-out : <form data-no-loader>, <a data-no-loader>, requête axios avec l'en-tête X-Silent-Loader.
 * Message personnalisé : <form data-loader="Envoi du mail en cours…">.
 * API : window.Loader.start() / stop() · overlay(message) / hide()
 */
const DELAI_AFFICHAGE = 120;                       // ms avant d'afficher la barre
const SECURITE_VOILE  = 45000;                     // le voile ne reste jamais bloqué plus de 45 s
const SECURITE_NAV    = 15000;
const SILENCIEUX      = [/\/api\/ajax\/stock\/alertes/];   // chargements d'arrière-plan : pas de barre

let requetes = 0, navigation = false, visible = false, largeur = 0;
let conteneur, barre, voile, voileTexte;
let tDebut = null, tTrickle = null, tNav = null, tVoile = null;

const silencieux = (url = '') => SILENCIEUX.some((r) => r.test(String(url)));

// ── Création des éléments (aucun balisage à ajouter dans les vues) ──────────────
function creer() {
    if (conteneur) return;
    conteneur = document.createElement('div');
    conteneur.className = 'top-loader';
    conteneur.setAttribute('aria-hidden', 'true');
    barre = document.createElement('div');
    barre.className = 'top-loader__bar';
    conteneur.appendChild(barre);

    voile = document.createElement('div');
    voile.className = 'busy-overlay';
    voile.hidden = true;
    voile.setAttribute('role', 'status');
    voile.setAttribute('aria-live', 'polite');
    voile.innerHTML = '<div class="busy-overlay__box"><span class="spinner spinner--lg"></span><p class="busy-overlay__text"></p></div>';
    voileTexte = voile.querySelector('.busy-overlay__text');

    document.body.append(conteneur, voile);
}

// ── Barre de progression ────────────────────────────────────────────────────────
function montrer() {
    creer();
    visible = true;
    largeur = 8;
    barre.style.transition = 'none';
    barre.style.width = '0%';
    conteneur.classList.add('is-active');
    requestAnimationFrame(() => { barre.style.transition = ''; barre.style.width = largeur + '%'; });
    clearInterval(tTrickle);
    // progression « qui rassure » : avance vite puis ralentit sans jamais atteindre 100 % avant la réponse
    tTrickle = setInterval(() => { largeur += (92 - largeur) * 0.08; barre.style.width = largeur.toFixed(1) + '%'; }, 250);
}

function cacher() {
    clearInterval(tTrickle);
    visible = false;
    barre.style.width = '100%';
    setTimeout(() => {
        if (visible) return;                         // une nouvelle requête a démarré entre-temps
        conteneur.classList.remove('is-active');
        barre.style.transition = 'none';
        barre.style.width = '0%';
    }, 260);
}

function majBarre() {
    const actif = requetes > 0 || navigation;
    if (actif) {
        if (!visible && !tDebut) {
            tDebut = setTimeout(() => { tDebut = null; if (requetes > 0 || navigation) montrer(); }, DELAI_AFFICHAGE);
        }
    } else {
        clearTimeout(tDebut);
        tDebut = null;
        if (visible) cacher();
    }
}

// ── API publique ────────────────────────────────────────────────────────────────
export const Loader = {
    start() { requetes++; majBarre(); },
    stop()  { requetes = Math.max(0, requetes - 1); majBarre(); },

    overlay(message = 'Chargement en cours…') {
        creer();
        voileTexte.textContent = message;
        voile.hidden = false;
        document.body.setAttribute('aria-busy', 'true');
        clearTimeout(tVoile);
        tVoile = setTimeout(() => Loader.hide(), SECURITE_VOILE);
    },

    hide() {
        clearTimeout(tVoile);
        if (voile) voile.hidden = true;
        document.body.removeAttribute('aria-busy');
        document.querySelectorAll('form[data-busy]').forEach((f) => delete f.dataset.busy);
        document.querySelectorAll('.btn.is-loading[data-loader-btn]').forEach((b) => { b.classList.remove('is-loading'); b.removeAttribute('data-loader-btn'); });
    },
};

// ── Message adapté à l'action du formulaire ─────────────────────────────────────
const MESSAGES = [
    [/\/login$/,                    'Connexion en cours…'],
    [/\/logout$/,                   'Déconnexion…'],
    [/\/password\/(forgot|email)$/, "Envoi de l'e-mail en cours…"],
    [/\/password\/(reset|update)$/, 'Enregistrement du mot de passe…'],
    [/\/valider$/,                  'Validation en cours…'],
    [/\/annuler$/,                  'Annulation en cours…'],
    [/\/recevoir$/,                 'Réception en cours…'],
    [/\/confirmer$/,                'Confirmation en cours…'],
    [/\/paiement/,                  'Enregistrement du paiement…'],
];

function messagePour(form) {
    if (form.dataset.loader) return form.dataset.loader;
    const methode = (form.querySelector('input[name="_method"]')?.value || form.method || 'get').toLowerCase();
    if (methode === 'get')    return 'Chargement…';
    if (methode === 'delete') return 'Suppression en cours…';
    let chemin = '';
    try { chemin = new URL(form.action, location.href).pathname; } catch (e) { /* ignore */ }
    return MESSAGES.find(([re]) => re.test(chemin))?.[1] || 'Enregistrement en cours…';
}

// ── Branchements ────────────────────────────────────────────────────────────────
function brancherFormulaires() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        // refusé par la validation du navigateur, ou déjà géré par la page (Alpine @submit.prevent…)
        if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
        if (form.hasAttribute('data-no-loader') || form.target === '_blank' || form.method === 'dialog') return;

        if (form.dataset.busy === '1') { e.preventDefault(); return; }   // double envoi (Entrée, double clic…)
        form.dataset.busy = '1';

        const bouton = e.submitter;
        if (bouton?.classList.contains('btn')) { bouton.classList.add('is-loading'); bouton.setAttribute('data-loader-btn', ''); }

        Loader.overlay(messagePour(form));
    });
}

function brancherLiens() {
    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest?.('a[href]');
        if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.hasAttribute('data-no-loader')) return;

        const href = a.getAttribute('href');
        if (!href || href.startsWith('#') || /^(mailto:|tel:|javascript:)/i.test(href)) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin) return;
        if (url.pathname === location.pathname && url.search === location.search) return;   // même page

        navigation = true;
        majBarre();
        clearTimeout(tNav);
        tNav = setTimeout(() => { navigation = false; majBarre(); }, SECURITE_NAV);
    });
}

function brancherRetourArriere() {
    // retour arrière sur iOS / Safari : la page revient du cache avec l'état « en cours » figé
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        navigation = false; requetes = 0; majBarre();
        Loader.hide();
    });
}

function brancherFetch() {
    if (window.__loaderFetch) return;
    window.__loaderFetch = true;
    const original = window.fetch.bind(window);
    window.fetch = (entree, options) => {
        const url = typeof entree === 'string' ? entree : (entree?.url || '');
        const muet = silencieux(url) || options?.headers?.['X-Silent-Loader'];
        if (muet) return original(entree, options);
        Loader.start();
        return original(entree, options).finally(() => Loader.stop());
    };
}

/** À appeler une fois avec l'instance axios de l'application. */
export function brancherAxios(axios) {
    axios.interceptors.request.use((cfg) => {
        if (!silencieux(cfg.url) && !cfg.headers?.['X-Silent-Loader']) { cfg.__loader = true; Loader.start(); }
        return cfg;
    });
    axios.interceptors.response.use(
        (r) => { if (r.config?.__loader) Loader.stop(); return r; },
        (err) => { if (err.config?.__loader) Loader.stop(); return Promise.reject(err); },
    );
}

if (!window.Loader) {
    window.Loader = Loader;
    brancherFormulaires();
    brancherLiens();
    brancherRetourArriere();
    brancherFetch();
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', creer);
    else creer();
}
