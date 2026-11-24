<?php
// includes/serveurs.php
// Tables Server / FichierLog : lecture, ajout, modification, suppression, blocage.
// Toutes les requêtes sont préparées (PDO) : aucune valeur utilisateur concaténée dans le SQL.

// Icône + couleurs selon le type de serveur (avant : copié dans 2 fichiers)
function typeServeur(string $nom, string $protocole = ''): array {
    $txt = $protocole . ' ' . $nom;
    if (stripos($txt, 'mysql') !== false || stripos($txt, 'database') !== false) {
        return ['categorie' => 'MySQL / Base de données', 'icon' => 'fa-database text-purple-500', 'badge' => 'bg-purple-100 text-purple-800'];
    }
    if (stripos($txt, 'apache') !== false || stripos($txt, 'web') !== false) {
        return ['categorie' => 'Apache', 'icon' => 'fa-globe text-green-500', 'badge' => 'bg-green-100 text-green-800'];
    }
    if (stripos($txt, 'sftp') !== false) {
        return ['categorie' => 'SFTP', 'icon' => 'fa-folder-open text-amber-500', 'badge' => 'bg-amber-100 text-amber-800'];
    }
    return ['categorie' => 'Autres', 'icon' => 'fa-server text-slate-400', 'badge' => 'bg-blue-100 text-blue-800'];
}

// Le schéma indique `Compteur Critiques` (avec un espace), l'ancien code utilisait Compteur_Critiques.
// On lit une fois le vrai nom en BDD et on le renvoie entre backticks (obligatoires avec un espace).
function colonneCompteur(PDO $pdo): string {
    static $col = null;
    if ($col === null) {
        $col = '`Compteur Critiques`';
        try {
            $r = $pdo->query("SHOW COLUMNS FROM `Server` LIKE 'Compteur%'")->fetch();
            if ($r) {
                $col = '`' . str_replace('`', '', $r['Field']) . '`';
            }
        } catch (PDOException $e) {
            error_log('SecurLog - colonne compteur : ' . $e->getMessage());
        }
    }
    return $col;
}

function getTousLesServeurs(PDO $pdo): array {
    $col = colonneCompteur($pdo);
    return $pdo->query("
        SELECT s.ID, s.Nom, s.IP, s.Protocol, s.Type_OS, s.Is_Compromised, s.Is_Blocked,
               s.$col AS Compteur, s.Seuil_Blocage, f.Chemin
        FROM `Server` s
        LEFT JOIN FichierLog f ON f.Id_Serveur = s.ID
        ORDER BY s.Nom
    ")->fetchAll();
}

// Serveurs groupés par catégorie pour le menu de la page Fichiers Logs
function getServeursEtFichiersLogs(PDO $pdo): array {
    $groupes = [];
    foreach (getTousLesServeurs($pdo) as $s) {
        $type = typeServeur($s['Nom'], $s['Protocol'] ?? '');
        $cat = $type['categorie'];
        $groupes[$cat] ??= ['icon' => $type['icon'], 'logs' => []];
        if (!empty($s['Chemin'])) {
            $groupes[$cat]['logs'][] = ['id' => (int)$s['ID'], 'nom' => $s['Nom'], 'chemin' => $s['Chemin']];
        }
    }
    return $groupes;
}

// Infos d'un serveur + son fichier de log, à partir de l'ID.
// Le chemin vient toujours de la BDD, jamais d'un paramètre envoyé par le navigateur.
function getServeurAvecLog(PDO $pdo, int $idServeur): ?array {
    $stmt = $pdo->prepare('
        SELECT s.ID, s.Nom, s.IP, f.Chemin, f.Nom_Fichier
        FROM `Server` s
        LEFT JOIN FichierLog f ON f.Id_Serveur = s.ID
        WHERE s.ID = :id
        LIMIT 1
    ');
    $stmt->execute(['id' => $idServeur]);
    return $stmt->fetch() ?: null;
}

// Validation commune ajout / modification. Renvoie un message d'erreur ou null.
function validerServeur(string $nom, string $ip, string $protocole, string $os, string $chemin): ?string {
    if (!preg_match('/^[A-Za-z0-9._-]{1,64}$/', $nom)) {
        return 'Nom de serveur invalide (lettres, chiffres, . _ - uniquement, 64 max).';
    }
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return 'Adresse IP invalide.';
    }
    if (!in_array($protocole, PROTOCOLES, true)) {
        return 'Protocole inconnu.';
    }
    if (!array_key_exists($os, TYPES_OS)) {
        return "Type d'OS inconnu.";
    }
    if ($chemin !== '' && !cheminLogAutorise($chemin)) {
        return 'Chemin de log refusé : il doit être un fichier .log sous ' . implode(', ', LOG_BASE_DIRS);
    }
    return null;
}

// Ajout si $id = 0, modification sinon. Server + FichierLog dans une transaction.
function enregistrerServeur(PDO $pdo, int $id, string $nom, string $ip, string $protocole, string $os, string $chemin): array {
    if ($err = validerServeur($nom, $ip, $protocole, $os, $chemin)) {
        return ['success' => false, 'message' => $err];
    }
    try {
        $pdo->beginTransaction();
        $p = ['nom' => $nom, 'ip' => $ip, 'protocol' => $protocole, 'os' => $os];
        if ($id > 0) {
            $pdo->prepare('UPDATE `Server` SET Nom = :nom, IP = :ip, Protocol = :protocol, Type_OS = :os WHERE ID = :id')
                ->execute($p + ['id' => $id]);
        } else {
            $pdo->prepare('INSERT INTO `Server` (Nom, IP, Protocol, Type_OS) VALUES (:nom, :ip, :protocol, :os)')
                ->execute($p);
            $id = (int)$pdo->lastInsertId();
        }

        // Un seul fichier de log par serveur : on remplace l'éventuel existant
        $pdo->prepare('DELETE FROM FichierLog WHERE Id_Serveur = :id')->execute(['id' => $id]);
        if ($chemin !== '') {
            $pdo->prepare('INSERT INTO FichierLog (Id_Serveur, Nom_Fichier, Chemin) VALUES (:id, :nom_f, :chemin)')
                ->execute(['id' => $id, 'nom_f' => basename($chemin), 'chemin' => $chemin]);
        }
        $pdo->commit();
        return ['success' => true, 'message' => "Serveur « $nom » enregistré."];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SecurLog - enregistrerServeur : ' . $e->getMessage());
        // 23000 = violation de contrainte (ex: nom déjà utilisé si colonne UNIQUE)
        return ['success' => false, 'message' => $e->getCode() === '23000' ? 'Ce serveur existe déjà.' : 'Erreur SQL lors de l\'enregistrement.'];
    }
}

// Supprime le serveur et tout ce qui le référence (sinon les clés étrangères bloquent)
function supprimerServeur(PDO $pdo, int $id): array {
    try {
        $pdo->beginTransaction();
        foreach (['CriticalLogs', 'Alerte', 'FichierLog'] as $table) {
            $pdo->prepare("DELETE FROM `$table` WHERE Id_Serveur = :id")->execute(['id' => $id]);
        }
        $pdo->prepare('DELETE FROM `Server` WHERE ID = :id')->execute(['id' => $id]);
        $pdo->commit();
        return ['success' => true, 'message' => 'Serveur supprimé (avec ses alertes et logs critiques).'];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SecurLog - supprimerServeur : ' . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur SQL lors de la suppression.'];
    }
}

// Blocage manuel (« isoler ») : le serveur n'est plus compté comme compromis mais bloqué
function bloquerServeur(PDO $pdo, int $id): bool {
    return $pdo->prepare('UPDATE `Server` SET Is_Blocked = 1, Is_Compromised = 0 WHERE ID = ?')->execute([$id]);
}

// Déblocage : on repart de zéro, sinon le prochain log critique le remet directement en compromis
function debloquerServeur(PDO $pdo, int $id): bool {
    $col = colonneCompteur($pdo);
    return $pdo->prepare("UPDATE `Server` SET Is_Blocked = 0, Is_Compromised = 0, $col = 0 WHERE ID = ?")->execute([$id]);
}

function countStats(PDO $pdo): array {
    return $pdo->query('
        SELECT
            (SELECT COUNT(*) FROM `Server` WHERE Is_Compromised = 1) AS total_compromis,
            (SELECT COUNT(*) FROM `Server` WHERE Is_Blocked = 1)     AS total_bloques
    ')->fetch();
}
