<?php
// api_logs.php (machine de dev 192.168.56.3)
// Sert la fin d'un fichier reçu par rsyslog à l'application, si elle tourne sur une autre machine.
// Protégé par un jeton partagé et limité aux .log sous LOG_BASE_DIRS (pas de lecture de /etc/passwd...).
// Volontairement indépendant de la session et de la BDD : seuls config + parsing sont chargés.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/logs.php';

header('Content-Type: text/plain; charset=utf-8');

$token = $_GET['token'] ?? '';
// hash_equals : comparaison en temps constant (pas de déduction du jeton par mesure du temps de réponse)
if (!is_string($token) || !hash_equals(API_LOGS_TOKEN, $token)) {
    http_response_code(403);
    exit('Accès refusé : jeton invalide.');
}

$chemin = $_GET['chemin'] ?? '';
if (!is_string($chemin) || !cheminLogAutorise($chemin)) {
    http_response_code(403);
    exit('Chemin non autorisé.');
}

$lignes = lireFinFichier($chemin);
if ($lignes === null) {
    http_response_code(404);
    exit('Fichier introuvable ou illisible sur la machine de dev.');
}
echo implode("\n", $lignes);
