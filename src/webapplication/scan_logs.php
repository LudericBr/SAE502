<?php
// scan_logs.php : scan des logs en ligne de commande, à lancer par cron, ex. chaque minute :
//   * * * * * www-data php /var/www/html/scan_logs.php >/dev/null 2>&1
// Refusé depuis le navigateur.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI uniquement.');
}
require_once __DIR__ . '/Securlog.php';

$n = scannerTousLesServeurs(Connection())['nouvelles'];
echo date('Y-m-d H:i:s') . ' - ' . ($n === null ? 'scan déjà en cours, ignoré' : "$n nouvelle(s) alerte(s)") . "\n";
