<?php
// api_logs.php (À placer sur la racine du serveur web de la machine de dev)

// Le token secret configuré dans votre fonction recupererLogDistant()
$secret_token = "MON_TOKEN_SUPER_SECRET";

// Vérification de la sécurité par token
if (!isset($_GET['token']) || $_GET['token'] !== $secret_token) {
    http_response_code(403);
    exit("Accès refusé : Token invalide.");
}

// Récupération du chemin du fichier demandé
$cheminFichier = $_GET['chemin'] ?? '';

// Vérification que le fichier existe bien sur la machine de dev
if (!empty($cheminFichier) && file_exists($cheminFichier)) {
    header('Content-Type: text/plain; charset=utf-8');
    readfile($cheminFichier);
    exit;
}

// Si le fichier n'existe pas
http_response_code(404);
echo "Fichier introuvable sur la machine de dev : " . htmlspecialchars($cheminFichier);
?>