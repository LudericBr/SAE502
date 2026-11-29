// assets/js/fichier_logs.js
// Page Fichiers Logs : choix du serveur, filtres, tableau des logs (une ligne = un log).
// Rafraîchissement automatique toutes les 5 s (suivi "live").

const conteneur = document.getElementById('log-container');
const table     = document.getElementById('log-table');
const tbody     = document.getElementById('log-body');
const msgBox    = document.getElementById('log-message');
const champs    = {
    search:   document.getElementById('search'),
    severity: document.getElementById('severity'),
    time:     document.getElementById('time'),
};

let serveurActif = parseInt(conteneur.dataset.serveur, 10) || 0;
let autoScroll = true;   // on reste en bas tant que l'utilisateur ne remonte pas
let enCours = false;     // une seule requête à la fois

function afficherMessage(texte, classe) {
    table.classList.add('hidden');
    msgBox.classList.remove('hidden');
    msgBox.className = 'p-4 ' + (classe || 'text-gray-400');
    msgBox.textContent = texte;
}

// Une ligne <tr> par log, une cellule par champ (textContent => pas de XSS via le contenu des logs)
function ligneTableau(l) {
    const tr = el('tr', 'sev-' + l.severite);
    tr.title = l.brut; // ligne brute complète au survol
    const requete = el('td', 'col-requete', l.url || l.message || l.brut);
    const ua = el('td', 'col-ua', l.user_agent || '-');
    ua.title = l.user_agent || '';
    tr.append(
        el('td', '', l.date || '-'),
        el('td', '', l.severite),
        el('td', '', l.tag || l.host || '-'),
        el('td', '', l.ip || '-'),
        el('td', '', l.methode || '-'),
        requete,
        el('td', '', l.statut ?? (l.niveau || '-')),
        el('td', '', l.taille || '-'),
        el('td', '', l.navigateur || '-'),
        ua,
        el('td', '', l.menace || '')
    );
    return tr;
}

async function chargerLogs(forcerScroll = false) {
    if (!serveurActif || (enCours && !forcerScroll)) return;
    enCours = true;
    const params = new URLSearchParams({
        serveur: serveurActif,
        search: champs.search.value,
        severity: champs.severity.value,
        time: champs.time.value,
    });
    try {
        const data = await fetchJson('get_log.php?' + params);
        if (data.info) {
            afficherMessage(data.info, 'text-yellow-400');
            return;
        }
        document.getElementById('log-count').textContent = data.affichees + ' / ' + data.total + ' lignes';
        if (data.nouvelles > 0) {
            const na = document.getElementById('new-alerts');
            na.textContent = '+' + data.nouvelles + ' alerte(s) enregistrée(s)';
            na.classList.remove('hidden');
        }

        if (data.total === 0) {
            afficherMessage('Le fichier log est vide.', 'text-yellow-400');
        } else if (data.lignes.length === 0) {
            afficherMessage('Aucun log ne correspond à vos critères de recherche.', 'text-gray-400 italic');
        } else {
            tbody.replaceChildren(...data.lignes.map(ligneTableau));
            msgBox.classList.add('hidden');
            table.classList.remove('hidden');
        }
        if (autoScroll || forcerScroll) conteneur.scrollTop = conteneur.scrollHeight;
    } catch (err) {
        afficherMessage('Erreur : ' + err.message, 'text-red-400 font-bold');
    } finally {
        enCours = false;
    }
}

// Met en surbrillance le bouton du serveur actif
function marquerActif() {
    document.querySelectorAll('.log-file-btn').forEach(btn => {
        const actif = parseInt(btn.dataset.id, 10) === serveurActif;
        btn.classList.toggle('bg-blue-50', actif);
        btn.classList.toggle('text-blue-700', actif);
        btn.classList.toggle('font-medium', actif);
    });
}

document.querySelectorAll('.log-file-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        serveurActif = parseInt(btn.dataset.id, 10);
        document.getElementById('active-path').textContent = btn.dataset.chemin;
        document.getElementById('new-alerts').classList.add('hidden');
        history.replaceState(null, '', '?serveur=' + serveurActif); // URL partageable
        marquerActif();
        afficherMessage('Chargement de ' + btn.dataset.chemin + '...');
        chargerLogs(true);
    });
});

conteneur.addEventListener('scroll', () => {
    autoScroll = conteneur.scrollHeight - conteneur.scrollTop <= conteneur.clientHeight + 10;
});

// Recherche : on attend 300 ms après la dernière frappe (évite une requête par touche)
let delai;
champs.search.addEventListener('input', () => {
    clearTimeout(delai);
    delai = setTimeout(() => chargerLogs(true), 300);
});
champs.severity.addEventListener('change', () => chargerLogs(true));
champs.time.addEventListener('change', () => chargerLogs(true));
document.getElementById('btn-refresh').addEventListener('click', () => chargerLogs(true));
document.getElementById('btn-download').addEventListener('click', () => {
    if (serveurActif) window.location.href = 'download_log.php?serveur=' + encodeURIComponent(serveurActif);
});

marquerActif();
if (serveurActif) {
    chargerLogs(true);
} else {
    afficherMessage('Aucun fichier log disponible.', 'text-yellow-400');
}
setInterval(() => chargerLogs(), 5000);
