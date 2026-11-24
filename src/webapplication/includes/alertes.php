<?php
// includes/alertes.php
// Détection -> BDD : CriticalLogs (détail), Alerte (remonte sur l'accueil), compteur du serveur,
// et calcul des stats (DashboardStats) à partir des vrais logs.

/* ---------------------------------------------------------------
 * 1. Verrou : évite que deux onglets ouverts scannent en même temps
 *    (sinon le "vérifier puis insérer" peut créer des doublons)
 * ------------------------------------------------------------- */

// GET_LOCK MySQL : verrou nommé, libéré automatiquement si la connexion se ferme
function prendreVerrou(PDO $pdo, int $attente = 0): bool {
    $stmt = $pdo->prepare("SELECT GET_LOCK('securlog_scan', :t)");
    $stmt->execute(['t' => $attente]);
    return (int)$stmt->fetchColumn() === 1;
}

function libererVerrou(PDO $pdo): void {
    $pdo->query("SELECT RELEASE_LOCK('securlog_scan')");
}

/* ---------------------------------------------------------------
 * 2. Enregistrement d'une ligne détectée comme menace
 * ------------------------------------------------------------- */

// $ligne = tableau issu de parserLigne(). Renvoie true si une NOUVELLE alerte a été créée.
function traiterLogCritique(PDO $pdo, int $idServeur, array $ligne): bool {
    $requete  = txtSub(resumeLigne($ligne), 500);
    $ipSource = $ligne['ip'] !== '' ? txtSub($ligne['ip'], 45) : 'inconnue';
    $dateLog  = $ligne['date'] !== '' ? $ligne['date'] : date('Y-m-d H:i:s');

    try {
        // Anti-doublon : les pages relisent les mêmes lignes à chaque rafraîchissement.
        // Un évènement = (serveur, requête, IP, date du log) -> déjà en base = on ignore.
        $check = $pdo->prepare('SELECT ID FROM CriticalLogs
                                WHERE Id_Serveur = :id AND Requete = :req AND IP_Source = :ip AND Date_Heure = :dt
                                LIMIT 1');
        $check->execute(['id' => $idServeur, 'req' => $requete, 'ip' => $ipSource, 'dt' => $dateLog]);
        if ($check->fetch()) {
            return false;
        }

        $pdo->beginTransaction();

        $pdo->prepare('INSERT INTO CriticalLogs (Id_Serveur, Requete, IP_Source, Date_Heure) VALUES (:id, :req, :ip, :dt)')
            ->execute(['id' => $idServeur, 'req' => $requete, 'ip' => $ipSource, 'dt' => $dateLog]);

        $pdo->prepare('INSERT INTO Alerte (Type_alerte, Statut_traitement, Message, Date_heure, Id_Serveur)
                       VALUES (:type, :statut, :msg, :dt, :id)')
            ->execute([
                'type'   => $ligne['menace'] ?? 'CRITICAL',
                'statut' => STATUT_ALERTE_NOUVELLE,
                'msg'    => txtSub("$ipSource : $requete", 500),
                'dt'     => $dateLog,
                'id'     => $idServeur,
            ]);

        // Compteur du serveur ; au-delà du seuil il passe "compromis".
        // FOR UPDATE : verrouille la ligne le temps de la transaction (lecture + écriture cohérentes)
        $col = colonneCompteur($pdo);
        $stmt = $pdo->prepare("SELECT $col AS compteur, Seuil_Blocage, Is_Blocked, Is_Compromised
                               FROM `Server` WHERE ID = :id FOR UPDATE");
        $stmt->execute(['id' => $idServeur]);
        $serv = $stmt->fetch();

        if ($serv && (int)$serv['Is_Blocked'] === 0) {
            $compteur = (int)$serv['compteur'] + 1;
            $seuil = (int)$serv['Seuil_Blocage'] > 0 ? (int)$serv['Seuil_Blocage'] : SEUIL_BLOCAGE_DEFAUT;
            $compromis = $compteur >= $seuil ? 1 : (int)$serv['Is_Compromised'];
            $pdo->prepare("UPDATE `Server` SET $col = :c, Is_Compromised = :comp WHERE ID = :id")
                ->execute(['c' => $compteur, 'comp' => $compromis, 'id' => $idServeur]);
        }

        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SecurLog - traiterLogCritique : ' . $e->getMessage());
        return false;
    }
}

// Parse un lot de lignes brutes et enregistre les menaces.
// $pdo = null -> parsing seul (BDD injoignable ou verrou déjà pris).
function analyserLignes(?PDO $pdo, int $idServeur, array $lignesBrutes): array {
    $lignes = [];
    $nouvelles = 0;
    foreach ($lignesBrutes as $brut) {
        $l = parserLigne($brut);
        if ($pdo && $l['menace'] !== null && traiterLogCritique($pdo, $idServeur, $l)) {
            $nouvelles++;
        }
        $lignes[] = $l;
    }
    return ['lignes' => $lignes, 'nouvelles' => $nouvelles];
}

/* ---------------------------------------------------------------
 * 3. Scan global (accueil + cron) et stats DashboardStats
 * ------------------------------------------------------------- */

// Scanne les logs de tous les serveurs : enregistre les alertes et renvoie les lignes lues
// (utilisées pour le Top IP si DashboardStats n'a pas de ligne IP ; rien n'est stocké).
// 'nouvelles' = null si un autre scan tient déjà le verrou : on lit alors les logs sans écrire en BDD.
function scannerTousLesServeurs(PDO $pdo): array {
    $verrou = prendreVerrou($pdo);
    $nouvelles = 0;
    $toutesLignes = [];
    try {
        $rows = $pdo->query("
            SELECT Id_Serveur, Chemin FROM FichierLog WHERE Chemin <> ''
        ")->fetchAll();
        foreach ($rows as $r) {
            $res = recupererLog($r['Chemin']);
            if (!$res['ok']) {
                continue; // fichier absent / illisible : on passe au serveur suivant
            }
            $a = analyserLignes($verrou ? $pdo : null, (int)$r['Id_Serveur'], $res['lignes']);
            $nouvelles += $a['nouvelles'];
            array_push($toutesLignes, ...$a['lignes']);
        }
    } finally {
        if ($verrou) {
            libererVerrou($pdo);
        }
    }
    return ['nouvelles' => $verrou ? $nouvelles : null, 'lignes' => $toutesLignes];
}

// Stats de l'accueil : DashboardStats en priorité (données saisies sur la BDD de serv, lecture seule).
// Si le Top IP n'a aucune ligne en BDD, on le calcule sur les logs réellement lus (jamais de valeur inventée).
function statsAccueil(PDO $pdo, array $lignes): array {
    $ip = getStats($pdo, 'IP');
    $source = 'bdd';
    if (!$ip) {
        $ip = array_slice(calculerStats($lignes)['ip'], 0, 10, true);
        $source = 'logs';
    }
    return [
        'ip'          => $ip,
        'ip_source'   => $source,
        'navigateurs' => getStats($pdo, 'NAVIGATEUR'),
        'statuts'     => getStats($pdo, 'STATUT_HTTP'),
    ];
}

// Lit les valeurs saisies dans DashboardStats pour un type : ['Cle' => Valeur, ...] (lecture seule)
function getStats(PDO $pdo, string $type): array {
    $stmt = $pdo->prepare('SELECT Cle, Valeur FROM DashboardStats WHERE Type_Stat = :t ORDER BY Valeur + 0 DESC');
    $stmt->execute(['t' => $type]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/* ---------------------------------------------------------------
 * 4. Lectures pour l'affichage
 * ------------------------------------------------------------- */

function getDernieresAlertes(PDO $pdo, int $limite = 20): array {
    $stmt = $pdo->prepare('
        SELECT a.ID, a.Type_alerte, a.Statut_traitement, a.Message, a.Date_heure, s.Nom AS Serveur
        FROM Alerte a
        LEFT JOIN `Server` s ON s.ID = a.Id_Serveur
        ORDER BY a.Date_heure DESC, a.ID DESC
        LIMIT :lim
    ');
    $stmt->bindValue('lim', $limite, PDO::PARAM_INT); // LIMIT n'accepte qu'un entier
    $stmt->execute();
    return $stmt->fetchAll();
}

// $idServeur = 0 -> tous les serveurs (accueil), sinon un seul (timeline d'incident)
function getLogsCritiques(PDO $pdo, int $idServeur = 0, int $limite = 50): array {
    $stmt = $pdo->prepare('
        SELECT c.ID, c.Requete, c.IP_Source, c.Date_Heure, s.Nom AS Serveur
        FROM CriticalLogs c
        LEFT JOIN `Server` s ON s.ID = c.Id_Serveur
        WHERE (:id1 = 0 OR c.Id_Serveur = :id2)
        ORDER BY c.Date_Heure DESC, c.ID DESC
        LIMIT :lim
    ');
    $stmt->bindValue('id1', $idServeur, PDO::PARAM_INT);
    $stmt->bindValue('id2', $idServeur, PDO::PARAM_INT); // un nom de paramètre ne peut servir qu'une fois en préparation native
    $stmt->bindValue('lim', $limite, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Indicateurs de la page Alertes Intrusion
// Indicateurs calculés : dernière détection et alertes de la dernière heure (pour le niveau DEFCON).
// La borne est calculée en PHP plutôt qu'avec NOW() : les dates en base sont celles des logs
// (heure de Paris) et le conteneur MySQL peut tourner en UTC.
function getIndicateursMenaces(PDO $pdo): array {
    $stmt = $pdo->prepare('
        SELECT
            (SELECT MAX(Date_Heure) FROM CriticalLogs)            AS derniere,
            (SELECT COUNT(*) FROM Alerte WHERE Date_heure >= :h1) AS alertes_1h
    ');
    $stmt->execute(['h1' => date('Y-m-d H:i:s', time() - 3600)]);
    return $stmt->fetch();
}

// Niveau d'alerte global selon le nombre d'alertes sur la dernière heure
function niveauMenace(int $alertes1h): array {
    if ($alertes1h > 10) return ['niveau' => 'DEFCON 1', 'classe' => 'bg-red-600 text-white border-red-700', 'ping' => 'bg-white'];
    if ($alertes1h > 5)  return ['niveau' => 'DEFCON 2', 'classe' => 'bg-orange-100 text-orange-800 border-orange-200', 'ping' => 'bg-orange-600'];
    return ['niveau' => 'DEFCON 3', 'classe' => 'bg-green-100 text-green-800 border-green-200', 'ping' => 'bg-green-600'];
}
