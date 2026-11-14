<?php
// download_log.php
require_once("Securlog.php");

$file = $_GET['file'] ?? '';
if (empty($file)) {
    die("Erreur : Aucun fichier spécifié.");
}

$filename = basename($file);
$content = recupererLogDistant($file);

if (strpos($content, 'Erreur') === 0) {
    die($content);
}

header('Content-Description: File Transfer');
header('Content-Type: text/plain');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . strlen($content));

echo $content;
exit;
?>
