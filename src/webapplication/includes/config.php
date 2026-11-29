<?php
// includes/config.php
// Tous les paramètres réseau / BDD au même endroit.
// Ce dossier est protégé par includes/.htaccess (Require all denied).

date_default_timezone_set('Europe/Paris');

// --- BDD distante (VM serv) ---
const DB_HOST = '192.168.56.2';
const DB_PORT = 3306;
const DB_NAME = 'SecurLog';
const DB_USER = 'root';
const DB_PASS = 'rootpassword';   // TODO SAE : créer un compte MySQL dédié avec droits limités à SecurLog
const DB_TIMEOUT = 3;             // secondes : évite de bloquer la page si la VM serv est éteinte

// --- Machine de dev (réception rsyslog UDP 514) ---
const DEV_IP = '192.168.56.3';
const API_LOGS_TOKEN = 'fnfueridneivndjjedednveiuvneiun'; // jeton repris de la branche main (partagé entre recupererLogDistant() et api_logs.php)

// Les fichiers de logs sont rangés par rsyslog dans /var/log/remote/docker/<nom-serv>.log.
// Seuls des .log sous ces dossiers peuvent être lus (anti path traversal).
const LOG_BASE_DIRS = ['/var/log/remote/'];
const LOG_DIR_DEFAUT = '/var/log/remote/docker/';

// Lecture de la fin des fichiers uniquement (apache-secondary.log fait déjà ~1 Mo)
const LOG_MAX_LINES = 1000;
const LOG_MAX_BYTES = 512 * 1024;

// --- Métier ---
const MAX_TENTATIVES_LOGIN = 5;
const ROLE_SUPER_ADMIN = 3;             // compte jamais bloqué
const SEUIL_BLOCAGE_DEFAUT = 10;        // si Server.Seuil_Blocage est vide
const STATUT_ALERTE_NOUVELLE = 'Non traité';
const PROTOCOLES = ['Apache', 'MySQL', 'SFTP'];
const TYPES_OS = [
    'Linux'   => 'Linux (Ubuntu / Debian)',
    'Alpine'  => 'Alpine',
    'Rocky'   => 'Rocky',
    'CentOS'  => 'CentOS / RHEL',
    'Windows' => 'Windows Server',
    'Autre'   => 'Autre',
];
