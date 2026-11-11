<?php
// download_log.php

$file = $_GET['file'] ?? '';

// Sécurité : on vérifie que le fichier existe
if (empty($file) || !file_exists($file)) {
    die("Erreur : Le fichier demandé n'existe pas ou est inaccessible.");
}

// On récupère juste le nom du fichier (ex: access.log) pour le nom du téléchargement
$filename = basename($file);

// On envoie les headers HTTP pour forcer le téléchargement
header('Content-Description: File Transfer');
header('Content-Type: text/plain');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($file));

// On lit le fichier et on l'envoie au client
readfile($file);
exit;
?>
