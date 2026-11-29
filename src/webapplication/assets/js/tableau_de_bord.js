// assets/js/tableau_de_bord.js
// Accueil : alertes, logs critiques et stats (DashboardStats),
// rechargés toutes les 10 s depuis get_alertes.php.

const COULEURS = ['#3b82f6', '#f97316', '#10b981', '#ef4444', '#8b5cf6', '#0ea5e9', '#f59e0b', '#94a3b8'];
const graphiques = {}; // instances Chart.js, créées une fois puis mises à jour

// Crée ou met à jour un graphique Chart.js (doughnut / pie) à partir d'un objet { libellé: valeur }
function majGraphique(id, type, donnees) {
    if (typeof Chart === 'undefined') return; // CDN Chart.js injoignable : on affiche le reste quand même
    const labels = Object.keys(donnees || {});
    const valeurs = Object.values(donnees || {}).map(Number);
    if (graphiques[id]) {
        graphiques[id].data.labels = labels;
        graphiques[id].data.datasets[0].data = valeurs;
        graphiques[id].update();
        return;
    }
    graphiques[id] = new Chart(document.getElementById(id), {
        type: type,
        data: { labels, datasets: [{ data: valeurs, backgroundColor: COULEURS, borderWidth: 0 }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            cutout: type === 'doughnut' ? '65%' : 0,
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } } }
        }
    });
}

function afficherAlertes(alertes) {
    const tbody = document.getElementById('alert-body');
    document.getElementById('alert-count').textContent = alertes.length;
    if (alertes.length === 0) {
        tbodyMessage(tbody, 5, 'Aucune menace détectée.');
        return;
    }
    tbody.replaceChildren(...alertes.map(a => {
        // "Non traité", "Nouveau", "En attente"... -> badge rouge ; sinon vert
        const aTraiter = !a.Statut_traitement || /non|nouveau|attente/i.test(a.Statut_traitement);
        const statut = el('td', 'px-6 py-3');
        statut.appendChild(el('span', 'px-2 py-0.5 rounded text-xs font-medium ' + (aTraiter ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'),
                              a.Statut_traitement || 'Non traité'));
        const tr = el('tr', 'bg-white hover:bg-red-50');
        tr.append(
            el('td', 'px-6 py-3 whitespace-nowrap', formatDate(a.Date_heure)),
            el('td', 'px-6 py-3 font-medium text-gray-900', a.Serveur || '-'),
            el('td', 'px-6 py-3 text-xs font-bold text-red-600 uppercase', a.Type_alerte),
            el('td', 'px-6 py-3 font-mono text-xs text-gray-700 break-all', a.Message),
            statut
        );
        return tr;
    }));
}

function afficherCritiques(logs) {
    const tbody = document.getElementById('critical-body');
    if (logs.length === 0) {
        tbodyMessage(tbody, 4, 'Aucune requête critique enregistrée.');
        return;
    }
    tbody.replaceChildren(...logs.map(l => {
        const tr = el('tr', 'bg-white hover:bg-gray-50');
        tr.append(
            el('td', 'px-6 py-3 whitespace-nowrap', formatDate(l.Date_Heure)),
            el('td', 'px-6 py-3 font-medium text-gray-900', l.Serveur || '-'),
            el('td', 'px-6 py-3 font-mono', l.IP_Source),
            el('td', 'px-6 py-3 font-mono text-xs text-red-600 font-bold break-all', l.Requete)
        );
        return tr;
    }));
}

function etatMaj(texte, erreur) {
    const badge = document.getElementById('last-update');
    badge.className = 'px-2 py-1 rounded-md text-sm font-medium ' + (erreur ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700');
    badge.textContent = texte;
}

let enCours = false; // évite d'empiler les requêtes si la BDD répond lentement
async function charger() {
    if (enCours) return;
    enCours = true;
    try {
        const data = await fetchJson('get_alertes.php');
        etatMaj('MAJ ' + data.maj, false);
        if (data.nouvelles > 0) {
            const na = document.getElementById('new-alerts');
            na.textContent = '+' + data.nouvelles + ' nouvelle(s)';
            na.classList.remove('hidden');
        }
        afficherAlertes(data.alertes);
        afficherCritiques(data.critiques);
        afficherListeStats(document.getElementById('ip-stats'), data.stats.ip, 10, 'Aucune donnée.');
        document.getElementById('ip-source').textContent = data.stats.ip_source === 'logs' ? '(calculé sur les logs)' : '';
        majGraphique('browserChart', 'doughnut', data.stats.navigateurs);
        majGraphique('statusChart', 'pie', data.stats.statuts);
    } catch (err) {
        etatMaj(err.message, true);
    } finally {
        enCours = false;
    }
}

charger();
setInterval(charger, 10000);
