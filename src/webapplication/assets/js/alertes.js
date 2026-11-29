// assets/js/alertes.js
// Page Alertes Intrusion : timeline d'incident construite à partir des CriticalLogs du serveur.

const modalIncident = document.getElementById('incident-modal');
const timeline = document.getElementById('incident-timeline');

// Un évènement de la timeline (le plus récent en haut)
function evenement(log) {
    const bloc = el('div', 'relative pl-8 md:pl-10');
    const point = el('div', 'absolute w-4 h-4 bg-red-500 rounded-full -left-[9px] top-1 border-2 border-white shadow');
    const carte = el('div', 'bg-white p-3 rounded-lg border border-red-100 shadow-sm');
    carte.append(
        el('p', 'text-xs text-gray-500 font-mono mb-1', formatDate(log.Date_Heure) + ' - Source : ' + log.IP_Source),
        el('p', 'text-sm font-mono text-red-700 break-all', log.Requete)
    );
    bloc.append(point, carte);
    return bloc;
}

async function ouvrirIncident(btn) {
    document.getElementById('incident-nom').textContent = btn.dataset.nom;
    document.getElementById('isoler-id').value = btn.dataset.id;
    // Déjà bloqué : pas de bouton "Isoler"
    document.getElementById('form-isoler').classList.toggle('hidden', btn.dataset.bloque === '1');
    timeline.replaceChildren(el('p', 'pl-6 text-sm text-gray-400', 'Chargement...'));
    ouvrirModal(modalIncident);

    try {
        const data = await fetchJson('get_alertes.php?serveur=' + encodeURIComponent(btn.dataset.id));
        timeline.replaceChildren(...(data.critiques.length
            ? data.critiques.map(evenement)
            : [el('p', 'pl-6 text-sm text-gray-400', 'Aucun log critique enregistré pour ce serveur.')]));
    } catch (err) {
        timeline.replaceChildren(el('p', 'pl-6 text-sm text-red-600', 'Erreur : ' + err.message));
    }
}

document.querySelectorAll('.btn-incident').forEach(btn => {
    btn.addEventListener('click', () => ouvrirIncident(btn));
});
