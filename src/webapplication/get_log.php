<?php
// get_log.php : JSON des lignes parsées du log d'un serveur (page Fichiers Logs).
// Paramètres GET : serveur (ID), search, severity, time.
// Le chemin du fichier est lu dans FichierLog à partir de l'ID : le navigateur ne choisit jamais un chemin.
require_once 'Securlog.php';
activerErreursJson();
requireLogin(true);
session_write_close(); // la page interroge cet endpoint toutes les 5 s

$idServeur = filter_input(INPUT_GET, 'serveur', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$search    = trim((string)($_GET['search'] ?? ''));
$severite  = (string)($_GET['severity'] ?? '');
$periode   = (string)($_GET['time'] ?? 'all');

if (!$idServeur) {
    repondreJson(400, ['erreur' => 'Aucun serveur sélectionné.']);
}
// Liste blanche : toute autre valeur est ignorée
if (!in_array($severite, ['INFO', 'WARNING', 'ERROR', 'CRITICAL'], true)) {
    $severite = '';
}
$periodes = ['24h' => 86400, '7d' => 7 * 86400, '30d' => 30 * 86400];
$depuis = isset($periodes[$periode]) ? time() - $periodes[$periode] : 0;

$pdo = Connection(false);
if (!$pdo) {
    repondreJson(503, ['erreur' => 'Base de données injoignable (' . DB_HOST . ':' . DB_PORT . ').']);
}

$serveur = getServeurAvecLog($pdo, $idServeur);
if (!$serveur) {
    repondreJson(404, ['erreur' => 'Serveur inconnu.']);
}
if (empty($serveur['Chemin'])) {
    repondreJson(200, ['info' => 'Aucun fichier de log associé à ce serveur (voir Configuration Serveurs).']);
}

$res = recupererLog($serveur['Chemin']);
if (!$res['ok']) {
    repondreJson(502, ['erreur' => $res['erreur']]);
}

// Détection + insertion BDD sur TOUTES les lignes lues (pas seulement celles affichées).
// Si le scan de l'accueil tient déjà le verrou, on affiche sans écrire (il s'en charge).
$verrou = prendreVerrou($pdo, 2);
try {
    $analyse = analyserLignes($verrou ? $pdo : null, $idServeur, $res['lignes']);
} finally {
    if ($verrou) {
        libererVerrou($pdo);
    }
}

// Filtres d'affichage
$lignes = array_values(array_filter($analyse['lignes'], function ($l) use ($severite, $depuis, $search) {
    return ($severite === '' || $l['severite'] === $severite)
        && ($depuis === 0 || $l['ts'] === null || $l['ts'] >= $depuis)
        && txtContient($l['brut'], $search);
}));

repondreJson(200, [
    'serveur'   => $serveur['Nom'],
    'chemin'    => $serveur['Chemin'],
    'total'     => count($res['lignes']),
    'affichees' => count($lignes),
    'nouvelles' => $analyse['nouvelles'],
    'lignes'    => array_slice($lignes, -500), // les 500 plus récentes suffisent à l'écran
]);
