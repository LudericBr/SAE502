<?php
// get_log.php
require_once("Securlog.php");
$pdo = Connection();

$file = $_GET['file'] ?? '';
$search = strtolower($_GET['search'] ?? '');
$severity = strtoupper($_GET['severity'] ?? '');
$timeFilter = $_GET['time'] ?? '24h';

if (empty($file)) {
    echo '<span class="text-red-500 font-bold">Erreur : Aucun fichier spécifié.</span>';
    exit;
}

$stmtServ = $pdo->prepare("
    SELECT Server.ID, Server.IP 
    FROM Server 
    JOIN FichierLog ON Server.ID = FichierLog.Id_Serveur 
    WHERE FichierLog.Chemin = :chemin LIMIT 1
");
$stmtServ->execute(['chemin' => $file]);
$infoServer = $stmtServ->fetch(PDO::FETCH_ASSOC);
$idServeur = $infoServer['ID'] ?? null;
$ipServer = $infoServer['IP'] ?? '127.0.0.1';

$rawContent = recupererLogDistant($file);

$lines = explode("\n", $rawContent);
$lines = array_filter($lines, fn($line) => trim($line) !== '');
$lines = array_slice($lines, -1000); // On prend un peu plus large pour filtrer ensuite par date

$hasResults = false;
$now = time();

// Calcul de la limite de temps en secondes
$timeLimit = 0;
if ($timeFilter === '24h') {
    $timeLimit = $now - (24 * 3600);
} elseif ($timeFilter === '7d') {
    $timeLimit = $now - (7 * 24 * 3600);
} elseif ($timeFilter === '30d') {
    $timeLimit = $now - (30 * 24 * 3600);
}

foreach ($lines as $line) {
    // 1. Filtrage par recherche textuelle (IP, endpoint, etc.)
    if ($search !== '' && strpos(strtolower($line), $search) === false) {
        continue;
    }

    // 2. Détermination dynamique de la sévérité réelle de la ligne (selon tes règles)
    $lineSeverity = 'INFO'; // Par défaut (2xx / Autres)
    $isCritical = false;

    if (strpos($line, 'CRITICAL') !== false || strpos($line, ' 500 ') !== false || strpos($line, ' 502 ') !== false || strpos($line, ' 503 ') !== false || strpos($line, 'wp-admin') !== false || strpos($line, 'cmd=') !== false) {
        $lineSeverity = 'CRITICAL';
        $isCritical = true;
    } 
    elseif (strpos($line, 'ERROR') !== false || strpos($line, ' 400 ') !== false || strpos($line, ' 401 ') !== false || strpos($line, ' 403 ') !== false || strpos($line, ' 404 ') !== false || stripos($line, 'auth') !== false) {
        $lineSeverity = 'ERROR';
    } 
    elseif (strpos($line, 'WARNING') !== false || stripos($line, 'Warning') !== false || strpos($line, ' 301 ') !== false || strpos($line, ' 302 ') !== false || strpos($line, ' 304 ') !== false) {
        $lineSeverity = 'WARNING';
    }

    // 3. Filtrage par le menu déroulant "Sévérité"
    if ($severity !== '' && $lineSeverity !== $severity) {
        continue;
    }

    // 4. Filtrage temporel (si le log contient une date au format standard Apache/Syslog)
    if ($timeLimit > 0) {
        // Extrait une date de type [14/Nov/2026:...] ou 2026-11-14T...
        if (preg_match('/\[(\d{2}\/[A-Za-z]{3}\/\d{4}:\d{2}:\d{2}:\d{2})/', $line, $matches) || preg_match('/^(\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2})/', $line, $matches)) {
            $logTime = strtotime($matches[1]);
            if ($logTime !== false && $logTime < $timeLimit) {
                continue; // Ignore si le log est trop ancien par rapport au filtre
            }
        }
    }

    $hasResults = true;
    $safeLine = htmlspecialchars($line);

    // Traitement base de données si critique
    if ($isCritical && $idServeur) {
        if (function_exists('traiterLogCritique')) {
            @traiterLogCritique($pdo, $idServeur, $line, $ipServer);
        }
    }

    // --- AFFICHAGE AVEC COULEURS ---
    if ($lineSeverity === 'CRITICAL') {
        echo '<div class="text-red-500 font-bold bg-red-950/40 px-2 py-0.5 rounded block my-1">' . $safeLine . '</div>';
    } 
    elseif ($lineSeverity === 'ERROR') {
        echo '<div class="text-orange-500 font-bold px-2 py-0.5">' . $safeLine . '</div>';
    } 
    elseif ($lineSeverity === 'WARNING') {
        echo '<div class="text-yellow-400 font-semibold px-2 py-0.5">' . $safeLine . '</div>';
    } 
    else {
        echo '<div class="text-green-400 px-2 py-0.5 hover:bg-slate-800 rounded transition">' . $safeLine . '</div>';
    }
}

if (!$hasResults) {
    echo '<span class="text-gray-400 italic">Aucun log ne correspond à vos critères de recherche.</span>';
}
?>