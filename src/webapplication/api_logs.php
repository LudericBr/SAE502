<?php
// Active l'affichage des erreurs pour le debug
$secret_token = "fnfueridneivndjjedednveiuvneiun";

if (!isset($_GET['token']) || $_GET['token'] !== $secret_token) {
    http_response_code(403);
    exit("Accès refusé : Token invalide.");
}

$cheminFichier = $_GET['chemin'] ?? '';

if (!empty($cheminFichier) && file_exists($cheminFichier)) {
    header('Content-Type: text/plain; charset=utf-8');
    readfile($cheminFichier);
    exit;
}

http_response_code(404);
echo "Fichier introuvable sur la machine de dev : " . htmlspecialchars($cheminFichier);
?>
