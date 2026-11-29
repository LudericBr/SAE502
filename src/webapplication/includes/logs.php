<?php
// includes/logs.php
// Lecture, parsing et détection sur les fichiers reçus via rsyslog.
// Aucun accès BDD ici : on transforme seulement des lignes brutes en tableaux.

// Fonctions texte : mbstring si installé (php-mbstring), sinon fonctions de base
function txtSub(string $s, int $len): string {
    return function_exists('mb_substr') ? mb_substr($s, 0, $len) : substr($s, 0, $len);
}
function txtLower(string $s): string {
    return function_exists('mb_strtolower') ? mb_strtolower($s) : strtolower($s);
}
function txtContient(string $botte, string $aiguille): bool {
    return $aiguille === '' || strpos(txtLower($botte), txtLower($aiguille)) !== false;
}

/* ---------------------------------------------------------------
 * 1. Accès fichier
 * ------------------------------------------------------------- */

// Vérifie qu'un chemin est bien un .log sous un dossier autorisé.
// realpath() résout les ../ et les liens ; s'il échoue (fichier absent) on contrôle le chemin brut.
function cheminLogAutorise(string $chemin): bool {
    if ($chemin === '' || strpos($chemin, "\0") !== false || strpos($chemin, '..') !== false) {
        return false;
    }
    if (!preg_match('/\.log$/', $chemin)) {
        return false;
    }
    $reel = realpath($chemin) ?: $chemin;
    foreach (LOG_BASE_DIRS as $base) {
        if (strpos($reel, $base) === 0) {
            return true;
        }
    }
    return false;
}

// Lit les N dernières lignes d'un fichier sans le charger en entier.
// Retourne un tableau de lignes (vide si fichier vide), ou null si illisible.
function lireFinFichier(string $chemin, int $maxLignes = LOG_MAX_LINES, int $maxOctets = LOG_MAX_BYTES): ?array {
    if (!is_file($chemin) || !is_readable($chemin)) {
        return null;
    }
    $taille = filesize($chemin);
    if ($taille === 0) {
        return [];
    }
    $fh = fopen($chemin, 'rb');
    if (!$fh) {
        return null;
    }
    $debut = max(0, $taille - $maxOctets);
    fseek($fh, $debut);
    $data = stream_get_contents($fh);
    fclose($fh);

    $lignes = explode("\n", $data);
    if ($debut > 0) {
        array_shift($lignes); // 1re ligne probablement coupée en plein milieu
    }
    $lignes = array_values(array_filter($lignes, fn($l) => trim($l) !== ''));
    return array_slice($lignes, -$maxLignes);
}

// Récupère les dernières lignes d'un log :
// - lecture directe si le fichier est accessible (app installée sur la machine de dev 192.168.56.3)
// - sinon appel HTTP à api_logs.php sur la machine de dev
// Retourne ['ok' => bool, 'lignes' => [...], 'erreur' => '...']
function recupererLog(string $chemin): array {
    if (!cheminLogAutorise($chemin)) {
        return ['ok' => false, 'lignes' => [], 'erreur' => 'Chemin de log non autorisé.'];
    }
    $local = lireFinFichier($chemin);
    if ($local !== null) {
        return ['ok' => true, 'lignes' => $local, 'erreur' => ''];
    }
    $contenu = recupererLogDistant($chemin);
    if ($contenu === null) {
        return ['ok' => false, 'lignes' => [], 'erreur' => 'Log illisible en local (droits ? fichier absent ?) et machine de dev injoignable.'];
    }
    $lignes = array_values(array_filter(explode("\n", $contenu), fn($l) => trim($l) !== ''));
    return ['ok' => true, 'lignes' => array_slice($lignes, -LOG_MAX_LINES), 'erreur' => ''];
}

// Contenu brut via api_logs.php, ou null si échec (timeout, HTTP != 200)
function recupererLogDistant(string $chemin): ?string {
    $url = 'http://' . DEV_IP . '/api_logs.php?' . http_build_query(['token' => API_LOGS_TOKEN, 'chemin' => $chemin]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT        => 5,
    ]);
    $contenu = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($contenu === false || $code !== 200) {
        error_log("SecurLog - log distant KO ($chemin) : HTTP $code $err");
        return null;
    }
    return $contenu;
}

/* ---------------------------------------------------------------
 * 2. Parsing
 * ------------------------------------------------------------- */

// Structure commune renvoyée pour chaque ligne, quel que soit le format.
function ligneVide(string $brut): array {
    return [
        'brut' => $brut, 'format' => 'inconnu',
        'ts' => null, 'date' => '', 'host' => '', 'tag' => '',
        'ip' => '', 'methode' => '', 'url' => '', 'protocole' => '',
        'statut' => null, 'taille' => '', 'referer' => '', 'user_agent' => '', 'navigateur' => '',
        'niveau' => '', 'message' => '',
        'severite' => 'INFO', 'menace' => null,
    ];
}

// Retire le préfixe syslog ajouté par rsyslog, ex :
// "2026-11-24T17:02:51+01:00 192.168.56.2 apache-prod[1147]: <message>"
// Gère aussi le format RFC3164 classique "Nov 24 17:02:51 host tag[pid]: msg".
function parserPrefixeSyslog(array &$l, string $ligne): string {
    if (preg_match('/^(\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:[+-]\d{2}:?\d{2}|Z)?)\s+(\S+)\s+([^\s:\[]+)(?:\[\d+\])?:\s?(.*)$/', $ligne, $m)
        || preg_match('/^([A-Z][a-z]{2}\s+\d{1,2}\s+\d{2}:\d{2}:\d{2})\s+(\S+)\s+([^\s:\[]+)(?:\[\d+\])?:\s?(.*)$/', $ligne, $m)) {
        $l['ts']   = strtotime($m[1]) ?: null;
        $l['host'] = $m[2];
        $l['tag']  = $m[3];
        return $m[4];
    }
    return $ligne; // pas de préfixe : log Apache brut
}

// Apache Combined / Common :
// 1.2.3.4 - - [15/Nov/2026:15:38:36 +0000] "GET /index.php HTTP/1.1" 200 1738 "referer" "UA"
// Groupes : 1=IP  2=date  3=requête  4=statut  5=taille  6=referer  7=user-agent (6 et 7 absents en Common)
// "((?:[^"\\]|\\.)*)" = texte entre guillemets en acceptant les \" échappés par Apache
function parserApacheAccess(array &$l, string $msg): bool {
    $re = '/^(\S+) \S+ \S+ \[([^\]]+)\] "((?:[^"\\\\]|\\\\.)*)" (\d{3}) (\S+)(?: "((?:[^"\\\\]|\\\\.)*)" "((?:[^"\\\\]|\\\\.)*)")?/';
    if (!preg_match($re, $msg, $m)) {
        return false;
    }
    $l['format'] = isset($m[7]) ? 'apache_combined' : 'apache_common';
    $l['ip'] = $m[1];
    $tsApache = DateTime::createFromFormat('d/M/Y:H:i:s O', $m[2]);
    if ($tsApache && !$l['ts']) {
        $l['ts'] = $tsApache->getTimestamp();
    }
    // "GET /url HTTP/1.1" : regex plutôt qu'explode, car une URL d'attaque peut contenir
    // des espaces non encodés (ex: "GET /?id=1' OR '1'='1 HTTP/1.1")
    if (preg_match('#^([A-Z]+)\s+(.*?)(?:\s+(HTTP/[\d.]+))?$#', $m[3], $r)) {
        $l['methode'] = $r[1];
        $l['url'] = $r[2];
        $l['protocole'] = $r[3] ?? '';
    } else {
        $l['url'] = $m[3]; // requête malformée (scan, binaire...)
    }
    $l['statut'] = (int)$m[4];
    $l['taille'] = $m[5] === '-' ? '0' : $m[5];
    $l['referer'] = $m[6] ?? '';
    $l['user_agent'] = $m[7] ?? '';
    return true;
}

// Apache error log : [Tue Nov 24 16:02:51.374531 2026] [core:notice] [pid 1:tid 1] [client 1.2.3.4:5678] AH00094: ...
function parserApacheError(array &$l, string $msg): bool {
    if (!preg_match('/^\[[^\]]+\] \[(?:[\w]+:)?(\w+)\](.*)$/', $msg, $m)) {
        return false;
    }
    $l['format'] = 'apache_error';
    $l['niveau'] = strtolower($m[1]);
    if (preg_match('/\[client ([0-9a-fA-F:.]+?)(?::\d+)?\]/', $m[2], $c)) {
        $l['ip'] = $c[1];
    }
    $l['message'] = trim(preg_replace('/\[(pid|client)[^\]]*\]\s*/', '', $m[2]));
    return true;
}

// MySQL : "2026-11-15T15:35:10.499586Z 0 [Warning] [MY-011068] [Server] ..." ou "... [Note] [Entrypoint]: ..."
function parserMysql(array &$l, string $msg): bool {
    if (!preg_match('/\[(Warning|ERROR|Error|Note|System)\]\s*(.*)$/', $msg, $m)) {
        return false;
    }
    $l['format'] = 'mysql';
    $l['niveau'] = strtolower($m[1]);
    $l['message'] = $m[2];
    if (preg_match("/user '[^']*'@'([^']+)'/", $msg, $c)) {
        $l['ip'] = $c[1];
    }
    return true;
}

// sshd / sftp : "Failed password for root from 1.2.3.4 port 5555 ssh2"
function parserSshd(array &$l, string $msg): bool {
    if (!preg_match('/(Failed password|Invalid user|Accepted (?:password|publickey)|Connection closed|Disconnected from|Server listening)/i', $msg)) {
        return false;
    }
    $l['format'] = 'sshd';
    $l['message'] = $msg;
    if (preg_match('/from ([0-9a-fA-F:.]+)/', $msg, $c)) {
        $l['ip'] = $c[1];
    }
    $l['niveau'] = stripos($msg, 'Failed') !== false || stripos($msg, 'Invalid') !== false ? 'warning' : 'info';
    return true;
}

// Liste des parseurs essayés dans l'ordre : pour un nouveau format, il suffit d'ajouter une fonction ici.
const LOG_PARSEURS = ['parserApacheAccess', 'parserApacheError', 'parserMysql', 'parserSshd'];

function parserLigne(string $ligne): array {
    // rsyslog échappe les \r en "#015"
    $ligne = rtrim(str_replace('#015', '', $ligne));
    $l = ligneVide($ligne);
    $msg = parserPrefixeSyslog($l, $ligne);

    $ok = false;
    foreach (LOG_PARSEURS as $parseur) {
        if ($parseur($l, $msg)) { $ok = true; break; }
    }
    if (!$ok) {
        $l['message'] = $msg;
    }

    $l['date'] = $l['ts'] ? date('Y-m-d H:i:s', $l['ts']) : '';
    if ($l['statut'] !== null) {
        $l['navigateur'] = detecterNavigateur($l['user_agent']);
    }
    $l['menace'] = detecterMenace($l);
    $l['severite'] = calculerSeverite($l);
    return $l;
}

/* ---------------------------------------------------------------
 * 3. Détection
 * ------------------------------------------------------------- */

// Règles : type d'alerte => regex. Testées sur l'URL décodée (requête HTTP) + UA.
const REGLES_WEB = [
    'INJECTION_SQL'   => "/(union(\s|\+|\/\*.*\*\/)+select|'\s*or\s*'?\d+'?\s*=\s*'?\d+|\bor\s+1\s*=\s*1|sleep\s*\(\s*\d|benchmark\s*\(|information_schema|load_file\s*\()/i",
    'LFI_TRAVERSAL'   => '#(\.\./|\.\.\\\\|/etc/(passwd|shadow|hosts)|php://|file://|/proc/self/)#i',
    'RCE'             => '#([?&](cmd|exec|command|shell)=|;\s*(ls|cat|id|whoami|uname)\b|\|\s*(nc|bash|sh)\b|/bin/(ba)?sh|\$\(|`[^`]+`|wget\s+http|curl\s+http)#i',
    'XSS'             => '#(<script|javascript:|onerror\s*=|onload\s*=|<svg[^>]*on\w+=|alert\s*\()#i',
    'SCAN_SENSIBLE'   => '#(/wp-admin|/wp-login|/phpmyadmin|/\.git/|/\.env\b|/\.htaccess|/\.htpasswd|/server-status|/config\.php|\.(bak|old|sql|swp)\b)#i',
];
const REGLE_SCANNER_UA = '/(sqlmap|nikto|nmap|dirbuster|gobuster|wpscan|masscan|zgrab|hydra|acunetix|nessus)/i';

// Retourne le type de menace (ex: INJECTION_SQL), ou null si la ligne est saine.
function detecterMenace(array $l): ?string {
    if ($l['format'] === 'apache_combined' || $l['format'] === 'apache_common') {
        // Double décodage : les scanners encodent souvent 2 fois (%252e%252e)
        $cible = urldecode(urldecode($l['url']));
        foreach (REGLES_WEB as $type => $regex) {
            if (preg_match($regex, $cible)) {
                return $type;
            }
        }
        if ($l['user_agent'] !== '' && preg_match(REGLE_SCANNER_UA, $l['user_agent'])) {
            return 'SCANNER_AUTOMATIQUE';
        }
        return null;
    }
    if ($l['format'] === 'sshd' && preg_match('/(Failed password|Invalid user)/i', $l['message'])) {
        return 'BRUTEFORCE_SSH';
    }
    if ($l['format'] === 'mysql' && stripos($l['message'], 'Access denied for user') !== false) {
        return 'BRUTEFORCE_MYSQL';
    }
    return null;
}

function calculerSeverite(array $l): string {
    if ($l['menace'] !== null) {
        return 'CRITICAL';
    }
    if ($l['statut'] !== null) {
        if ($l['statut'] >= 500) return 'ERROR';
        if ($l['statut'] >= 400) return 'WARNING';
        return 'INFO';
    }
    $niv = $l['niveau'];
    if (in_array($niv, ['emerg', 'alert', 'crit'], true)) return 'CRITICAL';
    if ($niv === 'error') return 'ERROR';
    if (in_array($niv, ['warn', 'warning'], true)) return 'WARNING';
    // Lignes libres (ex: messages docker) : on se base sur des mots-clés
    if (preg_match('/\b(fatal|critical|panic)\b/i', $l['message'])) return 'CRITICAL';
    if (preg_match('/\berror\b/i', $l['message'])) return 'ERROR';
    if (preg_match('/\bwarn(ing)?\b/i', $l['message'])) return 'WARNING';
    return 'INFO';
}

// Texte court décrivant la requête/évènement, utilisé pour CriticalLogs.Requete
function resumeLigne(array $l): string {
    if ($l['methode'] !== '' || $l['url'] !== '') {
        return trim($l['methode'] . ' ' . $l['url'] . ' ' . $l['protocole']) . ($l['statut'] ? ' -> ' . $l['statut'] : '');
    }
    return $l['message'] !== '' ? $l['message'] : $l['brut'];
}

/* ---------------------------------------------------------------
 * 4. Statistiques (IP / navigateurs / statuts HTTP)
 * ------------------------------------------------------------- */

// Nom court du navigateur à partir du User-Agent.
// L'ordre compte : le UA de Chrome contient "Safari", celui d'Edge et d'Opera contient "Chrome".
function detecterNavigateur(string $ua): string {
    if ($ua === '' || $ua === '-') return 'Inconnu';
    if (preg_match(REGLE_SCANNER_UA, $ua)) return 'Outil de scan';
    if (preg_match('/\b(curl|wget|python-requests|Go-http-client|libwww)/i', $ua)) return 'Script / CLI';
    if (preg_match('/bot|crawler|spider/i', $ua)) return 'Robot';
    if (strpos($ua, 'Edg/') !== false) return 'Edge';
    if (strpos($ua, 'OPR/') !== false || strpos($ua, 'Opera') !== false) return 'Opera';
    if (strpos($ua, 'Firefox/') !== false) return 'Firefox';
    if (strpos($ua, 'Chrome/') !== false) return 'Chrome';
    if (strpos($ua, 'Safari/') !== false) return 'Safari';
    return 'Autre';
}

// Classe HTTP pour les graphiques : 2xx, 3xx, 4xx, 5xx
function classeStatut(int $statut): string {
    return intdiv($statut, 100) . 'xx';
}

// Compte IP / navigateurs / statuts sur les lignes d'accès Apache.
// $lignes = tableaux issus de parserLigne(). Renvoie des tableaux triés par fréquence décroissante.
function calculerStats(array $lignes): array {
    $stats = ['ip' => [], 'navigateurs' => [], 'statuts' => []];
    foreach ($lignes as $l) {
        if ($l['statut'] === null) {
            continue; // pas une ligne d'accès HTTP
        }
        $stats['ip'][$l['ip']] = ($stats['ip'][$l['ip']] ?? 0) + 1;
        $stats['navigateurs'][$l['navigateur']] = ($stats['navigateurs'][$l['navigateur']] ?? 0) + 1;
        $cls = classeStatut($l['statut']);
        $stats['statuts'][$cls] = ($stats['statuts'][$cls] ?? 0) + 1;
    }
    arsort($stats['ip']);
    arsort($stats['navigateurs']);
    ksort($stats['statuts']);
    return $stats;
}
