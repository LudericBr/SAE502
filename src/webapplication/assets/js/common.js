// assets/js/common.js
// Fonctions partagées par toutes les pages.
// Règle : tout ce qui vient des logs ou de la BDD est inséré avec textContent, jamais innerHTML (XSS).

// Appel AJAX qui attend du JSON.
// Gère : session expirée (401 -> page de login), réponse vide ou non-JSON, champ "erreur" renvoyé par PHP.
async function fetchJson(url) {
    const r = await fetch(url, { credentials: 'same-origin' });
    if (r.status === 401) {
        window.location.href = 'index.php';
        throw new Error('Session expirée');
    }
    const texte = await r.text();
    let data;
    try {
        data = JSON.parse(texte);
    } catch (e) {
        throw new Error('HTTP ' + r.status + ' - réponse invalide : ' + (texte.trim().slice(0, 200) || 'vide (voir error.log Apache)'));
    }
    if (!r.ok || data.erreur) {
        throw new Error(data.erreur || ('Erreur HTTP ' + r.status));
    }
    return data;
}

// Crée un élément avec classes et texte (échappé automatiquement par textContent)
function el(tag, classe, texte) {
    const n = document.createElement(tag);
    if (classe) n.className = classe;
    if (texte !== undefined && texte !== null) n.textContent = texte;
    return n;
}

// Remplace le contenu d'un <tbody> par une ligne unique de message
function tbodyMessage(tbody, nbColonnes, texte) {
    const td = el('td', 'px-6 py-4 text-center text-gray-400', texte);
    td.colSpan = nbColonnes;
    const tr = el('tr');
    tr.appendChild(td);
    tbody.replaceChildren(tr);
}

// "2026-11-24 19:50:01" -> "24/11/2026 19:50:01"
function formatDate(d) {
    const m = /^(\d{4})-(\d{2})-(\d{2}) (.*)$/.exec(d || '');
    return m ? `${m[3]}/${m[2]}/${m[1]} ${m[4]}` : (d || '-');
}

// Liste "valeur  [fréquence]" dans un conteneur (Top IP, navigateurs).
// donnees = { "192.168.56.3": 12, ... } ou [["192.168.56.3", 12], ...]
function afficherListeStats(conteneur, donnees, max = 10, vide = 'Aucune donnée.') {
    const entrees = (Array.isArray(donnees) ? donnees : Object.entries(donnees || {})).slice(0, max);
    if (entrees.length === 0) {
        conteneur.replaceChildren(el('p', 'text-sm text-gray-400 text-center py-2', vide));
        return;
    }
    conteneur.replaceChildren(...entrees.map(([cle, nb]) => {
        const ligne = el('div', 'stat-ligne');
        ligne.append(el('span', 'font-mono text-gray-800 truncate mr-2', cle), el('span', 'stat-badge', nb));
        return ligne;
    }));
}

// Boutons/liens avec data-confirm="Message ?" : demande confirmation avant l'action
document.addEventListener('submit', e => {
    const msg = e.target.dataset.confirm;
    if (msg && !confirm(msg)) e.preventDefault();
});

// Ferme les modals (.modal) avec Échap ou un clic sur le fond sombre
function fermerModal(modal) { modal.classList.add('hidden'); }
function ouvrirModal(modal) { modal.classList.remove('hidden'); }
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.modal').forEach(fermerModal);
});
document.addEventListener('click', e => {
    if (e.target.classList.contains('modal')) fermerModal(e.target);
    const fermer = e.target.closest('[data-fermer-modal]');
    if (fermer) fermerModal(fermer.closest('.modal'));
});
