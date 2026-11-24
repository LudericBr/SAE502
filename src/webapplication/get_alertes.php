<?php
// get_alertes.php : JSON pour l'accueil et la timeline d'incident.
//   get_alertes.php            -> scan des logs + alertes, logs critiques, stats
//   get_alertes.php?serveur=ID -> logs critiques d'un seul serveur (timeline, sans scan)
require_once 'Securlog.php';
activerErreursJson();
requireLogin(true);
session_write_close(); // libère la session : la page interroge cet endpoint toutes les 10 s

$pdo = Connection(false);
if (!$pdo) {
    repondreJson(503, ['erreur' => 'Base de données injoignable (' . DB_HOST . ':' . DB_PORT . ').']);
}

try {
    $idServeur = filter_input(INPUT_GET, 'serveur', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idServeur) {
        repondreJson(200, ['critiques' => getLogsCritiques($pdo, $idServeur, 100)]);
    }

    // Le scan insère les nouvelles alertes même si personne n'a la page des logs ouverte.
    // nouvelles = null : un autre onglet scanne déjà, on a seulement lu les logs.
    $scan = scannerTousLesServeurs($pdo);

    repondreJson(200, [
        'nouvelles' => $scan['nouvelles'] ?? 0,
        'alertes'   => getDernieresAlertes($pdo, 20),
        'critiques' => getLogsCritiques($pdo, 0, 50),
        // Graphiques et Top IP : valeurs de ta table DashboardStats (lecture seule, jamais modifiée ici).
        // Seul le Top IP, s'il n'a aucune ligne en BDD, est calculé sur les vrais logs lus par le scan.
        'stats'     => statsAccueil($pdo, $scan['lignes']),
        'maj' => date('H:i:s'),
    ]);
} catch (PDOException $e) {
    error_log('SecurLog - get_alertes : ' . $e->getMessage());
    repondreJson(500, ['erreur' => 'Erreur SQL, voir le log Apache.']);
}
