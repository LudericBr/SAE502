<?php
// includes/db.php
// Connexion PDO unique vers la BDD distante.

// $fatal = true  : page HTML -> message 503 propre et arrêt
// $fatal = false : renvoie null, l'appelant gère (endpoints JSON, mode dégradé)
function Connection(bool $fatal = true): ?PDO {
    static $pdo = null; // une seule connexion par requête HTTP
    if ($pdo !== null) {
        return $pdo;
    }
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // vraies requêtes préparées côté MySQL
            PDO::ATTR_TIMEOUT            => DB_TIMEOUT,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        // Le détail (hôte, user) part dans le log Apache, jamais dans la page
        error_log('SecurLog - connexion BDD impossible : ' . $e->getMessage());
        if ($fatal) {
            http_response_code(503);
            exit('Base de données indisponible (' . DB_HOST . ':' . DB_PORT . '). Réessayez plus tard.');
        }
        return null;
    }
}
