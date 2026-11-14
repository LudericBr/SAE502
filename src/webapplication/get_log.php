<?php
// get_log.php
require_once("Securlog.php");
$pdo = Connection();

$file = $_GET['file'] ?? '';
$search = strtolower($_GET['search'] ?? '');
$severity = strtoupper($_GET['severity'] ?? '');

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

    $isCritical = (strpos($line, 'CRITICAL') !== false || strpos($line, ' 500 ') !== false || strpos($line, 'wp-admin') !== false || strpos($line, 'cmd=') !== false);
    
    if ($isCritical && $idServeur) {
        if (function_exists('traiterLogCritique')) {
            @traiterLogCritique($pdo, $idServeur, $line, $ipServer);
        }
    }

    // Affichage avec les couleurs dans le terminal de la page de logs
    if (strpos($line, 'CRITICAL') !== false || strpos($line, ' 500 ') !== false) {
        echo '<div class="text-red-500 font-bold bg-red-950/40 px-2 py-0.5 rounded block my-1">' . $safeLine . '</div>';
    } 
    // MODIFICATION : Ajout de la détection des erreurs d'authentification / 401 / failed / invalid
    elseif (strpos($line, 'WARNING') !== false || strpos($line, ' 404 ') !== false || strpos($line, ' 403 ') !== false || strpos($line, ' 401 ') !== false || stripos($line, 'failed') !== false || stripos($line, 'invalid') !== false || stripos($line, 'password') !== false) {
        echo '<div class="text-yellow-400 font-semibold px-2 py-0.5">' . $safeLine . '</div>';
    } 
    elseif (strpos($line, 'ERROR') !== false || stripos($line, 'auth') !== false) {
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