<?php
// get_log.php

// 1. Récupération des paramètres envoyés par le JS
$file = $_GET['file'] ?? '';
$search = strtolower($_GET['search'] ?? '');
$severity = strtoupper($_GET['severity'] ?? '');

// 2. Vérification de sécurité basique
if (empty($file) || !file_exists($file)) {
    echo '<span class="text-red-500 font-bold">Erreur : Fichier introuvable ou droits de lecture manquants ('.$file.').</span>';
    exit;
}

// 3. Lecture du fichier (on prend les 500 dernières lignes pour éviter de faire ramer le navigateur)
$lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$lines = array_slice($lines, -500); 

$hasResults = false;

// 4. Boucle sur chaque ligne pour filtrer et coloriser
foreach ($lines as $line) {
    
    // Filtre : Recherche textuelle
    if ($search !== '' && strpos(strtolower($line), $search) === false) {
        continue;
    }
    
    // Filtre : Sévérité (Cherche le mot clé INFO, WARNING, ERROR, etc.)
    if ($severity !== '' && strpos($line, $severity) === false) {
        continue;
    }

    $hasResults = true;
    $safeLine = htmlspecialchars($line); // Sécurité contre les injections XSS dans les logs

    // 5. Application des couleurs Tailwind selon le contenu de la ligne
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
        // Ligne normale (INFO, 200, etc.)
        echo '<div class="text-green-400 px-2 py-0.5 hover:bg-slate-800 rounded transition">' . $safeLine . '</div>';
    }
}

if (!$hasResults) {
    echo '<span class="text-gray-400 italic">Aucun log ne correspond à vos critères de recherche.</span>';
}
?>
