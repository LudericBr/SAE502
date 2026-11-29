<?php
// download_log.php?serveur=ID : téléchargement du fichier de log d'un serveur.
// Le chemin vient de la BDD (FichierLog) et est revérifié avant lecture.
require_once 'Securlog.php';
requireLogin();
$pdo = Connection();

$idServeur = filter_input(INPUT_GET, 'serveur', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$serveur = $idServeur ? getServeurAvecLog($pdo, $idServeur) : null;

if (!$serveur || empty($serveur['Chemin'])) {
    http_response_code(404);
    exit('Erreur : serveur inconnu ou sans fichier de log.');
}
$chemin = $serveur['Chemin'];
if (!cheminLogAutorise($chemin)) {
    http_response_code(403);
    exit('Erreur : chemin de log non autorisé.');
}

// Fichier lisible en local : envoi complet. Sinon : les dernières lignes via api_logs.php
$local = is_file($chemin) && is_readable($chemin);
$contenu = $local ? null : recupererLogDistant($chemin);
if (!$local && $contenu === null) {
    http_response_code(502);
    exit('Erreur : impossible de récupérer le log depuis la machine de dev.');
}

// Nom nettoyé pour l'en-tête HTTP (pas de guillemet ni de retour ligne = pas d'injection d'en-tête)
$nomFichier = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($chemin));
header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
header('Content-Length: ' . ($local ? filesize($chemin) : strlen($contenu)));
header('Cache-Control: no-store');

if ($local) {
    readfile($chemin);
} else {
    echo $contenu;
}
