<?php
// Securlog.php
// Point d'entrée commun : chaque page fait require_once 'Securlog.php' et a accès à tout.
// Le code est rangé par thème dans includes/ (protégé par .htaccess).

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/logs.php';
require_once __DIR__ . '/includes/serveurs.php';
require_once __DIR__ . '/includes/alertes.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/api.php';
