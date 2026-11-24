// assets/js/serveurs.js
// Modal unique d'ajout / modification de serveur.

const modal = document.getElementById('server-modal');
const champ = id => document.getElementById(id);
const champChemin = champ('srv-chemin');

// d = {} pour un ajout, ou les data-* du bouton "modifier"
function remplirModal(d) {
    const edition = parseInt(d.id, 10) > 0;
    champ('srv-id').value        = edition ? d.id : 0;
    champ('srv-nom').value       = d.nom || '';
    champ('srv-ip').value        = d.ip || '';
    champ('srv-protocole').value = d.protocole || 'Apache';
    champ('srv-os').value        = d.os || 'Linux';
    champChemin.value            = d.chemin || '';
    champ('srv-titre').textContent  = edition ? 'Modifier le serveur' : 'Ajouter un serveur distant';
    champ('srv-submit').textContent = edition ? 'Enregistrer les modifications' : 'Enregistrer le serveur';
    champ('srv-icone').className = 'fa-solid ' + (edition ? 'fa-pen' : 'fa-server') + ' mr-2 text-blue-400';
    ouvrirModal(modal);
    champ('srv-nom').focus();
}

champ('btn-ajouter').addEventListener('click', () => remplirModal({}));
document.querySelectorAll('.btn-modifier').forEach(btn => {
    btn.addEventListener('click', () => remplirModal(btn.dataset));
});

// Convention rsyslog : /var/log/remote/docker/<nom>.log -> proposé à partir du nom saisi
champ('srv-nom').addEventListener('input', () => {
    const nom = champ('srv-nom').value.trim().toLowerCase() || 'apache-prod';
    champChemin.placeholder = champChemin.dataset.dossier + nom + '.log';
});
champChemin.addEventListener('focus', () => {
    if (champChemin.value === '' && champ('srv-nom').value.trim() !== '') {
        champChemin.value = champChemin.placeholder;
    }
});
