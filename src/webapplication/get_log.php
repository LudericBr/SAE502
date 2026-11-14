<?php
// get_log.php
require_once("Securlog.php");

$file = $_GET['file'] ?? '';
$search = strtolower($_GET['search'] ?? '');
$severity = strtoupper($_GET['severity'] ?? '');

if (empty($file)) {
    echo '<span class="text-red-500 font-bold">Erreur : Aucun fichier spécifié.</span>';
    exit;
}

// Appel direct de la fonction avec l'IP en dur
$rawContent = recupererLogDistant($file);

if (strpos($rawContent, 'Erreur') === 0) {
    echo '<span class="text-red-500 font-bold">' . htmlspecialchars($rawContent) . '</span>';
    exit;
}

$lines = explode("\n", $rawContent);
$lines = array_filter($lines, fn($line) => trim($line) !== '');
$lines = array_slice($lines, -500); 

$hasResults = false;

foreach ($lines as $line) {
    if ($search !== '' && strpos(strtolower($line), $search) === false) {
        continue;
    }
    if ($severity !== '' && strpos($line, $severity) === false) {
        continue;
    }

    $hasResults = true;
    $safeLine = htmlspecialchars($line);

    if (strpos($line, 'CRITICAL') !== false || strpos($line, ' 500 ') !== false) {
        echo '<div class="text-red-500 font-bold bg-red-950/40 px-2 py-0.5 rounded block my-1">' . $safeLine . '</div>';
    } 
    elseif (strpos($line, 'WARNING') !== false || strpos($line, ' 404 ') !== false || strpos($line, ' 403 ') !== false) {
        echo '<div class="text-yellow-400 font-semibold px-2 py-0.5">' . $safeLine . '</div>';
    } 
    elseif (strpos($line, 'ERROR') !== false) {
        echo '<div class="text-orange-500 font-bold px-2 py-0.5">' . $safeLine . '</div>';
    }
    else {
        echo '<div class="text-green-400 px-2 py-0.5 hover:bg-slate-800 rounded transition">' . $safeLine . '</div>';
    }
}

if (!$hasResults) {
    echo '<span class="text-gray-400 italic">Aucun log ne correspond à vos critères de recherche.</span>';
}
?>