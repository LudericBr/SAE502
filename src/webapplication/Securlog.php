<?php 
function Connection() {
    try {
        $host = "192.168.56.2";
        $port = "3306";
        $dbname = "SecurLog";
        $user = "root";
        $password = "rootpassword";
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $user, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        die("Erreur de connexion : " . $e->getMessage());
    }
}

function loginUser($pdo, $username, $password) {
    $stmt = $pdo->prepare("SELECT ID, UserName, Pwd, Roles, Try, Blocked FROM Accounts WHERE UserName = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        return ["success" => false, "message" => "Identifiants incorrects."];
    }
    if ($user['Blocked'] == 1 && $user['Roles'] != 3) {
        return ["success" => false, "message" => "Votre compte est bloqué suite à un trop grand nombre de tentatives échouées."];
    }
    if (password_verify($password, $user['Pwd'])) {
        if ($user['Roles'] != 3) {
            $resetStmt = $pdo->prepare("UPDATE Accounts SET Try = 0 WHERE ID = :id");
            $resetStmt->execute(['id' => $user['ID']]);
        }
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = $user['ID'];
        $_SESSION['username'] = $user['UserName'];
        $_SESSION['role'] = $user['Roles'];
        return ["success" => true, "message" => "Connexion réussie !"];
    } else {
        if ($user['Roles'] == 3) {
            return ["success" => false, "message" => "Identifiants incorrects (Compte Super Admin protégé contre le blocage)."];
        }
        $newTries = $user['Try'] + 1;
        $maxTries = 5; 
        $isBlocked = ($newTries >= $maxTries) ? 1 : 0;
        $updateStmt = $pdo->prepare("UPDATE Accounts SET Try = :tries, Blocked = :blocked WHERE ID = :id");
        $updateStmt->execute([
            'tries' => $newTries,
            'blocked' => $isBlocked,
            'id' => $user['ID']
        ]);
        if ($isBlocked) {
            return ["success" => false, "message" => "Compte bloqué suite à $maxTries tentatives infructueuses."];
        }
        return ["success" => false, "message" => "Identifiants incorrects. Tentative $newTries sur $maxTries."];
    }
}

function getServeursEtFichiersLogs($pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                Server.Nom AS Nom_Serveur, 
                Server.IP,
                FichierLog.Chemin, 
                FichierLog.Nom_Fichier 
            FROM Server 
            LEFT JOIN FichierLog ON Server.ID = FichierLog.Id_Serveur
        ");
        $stmt->execute();
        $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $serveurs = [];
        foreach ($resultats as $row) {
            $nomServ = $row['Nom_Serveur'];
            $ipServ = $row['IP'];
            $categorie = "Autres";
            $icon = 'fa-server text-blue-500';
            if (stripos($nomServ, 'mysql') !== false || stripos($nomServ, 'database') !== false) {
                $categorie = "MySQL / Base de données";
                $icon = 'fa-database text-purple-500';
            } elseif (stripos($nomServ, 'apache') !== false || stripos($nomServ, 'web') !== false) {
                $categorie = "Apache";
                $icon = 'fa-globe text-green-500';
            } elseif (stripos($nomServ, 'sftp') !== false) {
                $categorie = "SFTP";
                $icon = 'fa-folder-open text-amber-500';
            } else {
                $categorie = $nomServ; 
            }
            if (!isset($serveurs[$categorie])) {
                $serveurs[$categorie] = [
                    'icon' => $icon,
                    'logs' => []
                ];
            }
            if (!empty($row['Chemin'])) {
                $serveurs[$categorie]['logs'][] = [
                    'nom' => $row['Nom_Serveur'],
                    'ip' => $ipServ,
                    'chemin' => $row['Chemin'],
                    'type' => 'fa-file-lines'
                ];
            }
        }
        return $serveurs;
    } catch (PDOException $e) {
        return [];
    }
}

function add_server($pdo, $nom, $ip, $protocol, $os, $chemin_log) {
    try {
        $sqlServer = "INSERT INTO Server (Nom, IP, Protocol, Type_OS) VALUES (:nom, :ip, :protocol, :os)";
        $stmt = $pdo->prepare($sqlServer);
        $stmt->execute([
            'nom' => $nom,
            'ip' => $ip,
            'protocol' => $protocol,
            'os' => $os
        ]);
        
        $idServeur = $pdo->lastInsertId();

        if (!empty($chemin_log)) {
            $nomFichier = basename($chemin_log);
            $sqlLog = "INSERT INTO FichierLog (Id_Serveur, Nom_Fichier, Chemin) VALUES (:id_serveur, :nom_fichier, :chemin)";
            $stmtLog = $pdo->prepare($sqlLog);
            $stmtLog->execute([
                'id_serveur' => $idServeur,
                'nom_fichier' => $nomFichier,
                'chemin' => $chemin_log
            ]);
        }

        return ["success" => true, "message" => "Serveur ajouté avec succès !"];
    } catch (PDOException $e) {
        return ["success" => false, "message" => "Erreur SQL : " . $e->getMessage()];
    }
}

function getTousLesServeurs($pdo) {
    try {
        $stmt = $pdo->prepare("
        SELECT 
            Server.ID, 
            Server.Nom, 
            Server.IP, 
            Server.Protocol, 
            Server.Type_OS,
            Server.Is_Compromised,
            Server.Is_Blocked, 
            FichierLog.Chemin 
        FROM Server 
        LEFT JOIN FichierLog ON Server.ID = FichierLog.Id_Serveur
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

function delete_server($pdo, $id) {
    try {
        $stmtLog = $pdo->prepare("DELETE FROM FichierLog WHERE Id_Serveur = :id");
        $stmtLog->execute(['id' => $id]);

        $stmtServer = $pdo->prepare("DELETE FROM Server WHERE ID = :id");
        $stmtServer->execute(['id' => $id]);

        return ["success" => true, "message" => "Serveur supprimé avec succès !"];
    } catch (PDOException $e) {
        return ["success" => false, "message" => "Erreur SQL : " . $e->getMessage()];
    }
}

function update_server($pdo, $id, $nom, $ip, $protocol, $os, $chemin_log) {
    try {
        $stmt = $pdo->prepare("UPDATE Server SET Nom = :nom, IP = :ip, Protocol = :protocol, Type_OS = :os WHERE ID = :id");
        $stmt->execute([
            'id' => $id,
            'nom' => $nom,
            'ip' => $ip,
            'protocol' => $protocol,
            'os' => $os
        ]);
        $stmtCheck = $pdo->prepare("SELECT ID FROM FichierLog WHERE Id_Serveur = :id");
        $stmtCheck->execute(['id' => $id]);
        $existingLog = $stmtCheck->fetch();
        if ($existingLog) {
            if (!empty($chemin_log)) {
                $stmtLog = $pdo->prepare("UPDATE FichierLog SET Nom_Fichier = :nom_f, Chemin = :chemin WHERE Id_Serveur = :id");
                $stmtLog->execute([
                    'id' => $id,
                    'nom_f' => basename($chemin_log),
                    'chemin' => $chemin_log
                ]);
            } else {
                $stmtDelLog = $pdo->prepare("DELETE FROM FichierLog WHERE Id_Serveur = :id");
                $stmtDelLog->execute(['id' => $id]);
            }
        } else if (!empty($chemin_log)) {
            $stmtLog = $pdo->prepare("INSERT INTO FichierLog (Id_Serveur, Nom_Fichier, Chemin) VALUES (:id, :nom_f, :chemin)");
            $stmtLog->execute([
                'id' => $id,
                'nom_f' => basename($chemin_log),
                'chemin' => $chemin_log
            ]);
        }
        return ["success" => true, "message" => "Serveur mis à jour avec succès !"];
    } catch (PDOException $e) {
        return ["success" => false, "message" => "Erreur SQL : " . $e->getMessage()];
    }
}

function countStats($pdo)  {
    $stmtStats = $pdo->query("SELECT 
    (SELECT COUNT(*) FROM Server WHERE Is_Compromised = 1) as total_compromis,
    (SELECT COUNT(*) FROM Server WHERE Is_blocked = 1) as total_bloques");
    return $stmtStats->fetch(PDO::FETCH_ASSOC);
}

function unblock_server($pdo, $idServeur) {
    try {
        $stmt = $pdo->prepare("UPDATE Server SET Is_Blocked = 0 , Is_Compromised = 0 WHERE ID = ?");
        return $stmt->execute([$idServeur]);
    } catch (PDOException $e) {
        return false;
    }
}

function block_server($pdo, $idServeur) {
    try {
        $stmt = $pdo->prepare("UPDATE Server SET Is_Blocked = 1, Is_Compromised = 0  WHERE ID = ?");
        return $stmt->execute([$idServeur]);
    } catch (PDOException $e) {
        return false;
    }
}

function recupererLogDistant($cheminFichier, $token = "fnfueridneivndjjedednveiuvneiun") {
    $ipDev = "192.168.56.3"; 
    $url = "http://" . $ipDev . "/api_logs.php?token=" . urlencode($token) . "&chemin=" . urlencode($cheminFichier);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $contenuLog = curl_exec($ch);
    if (curl_errno($ch)) {
        return "Erreur cURL : " . curl_error($ch);
    }
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($httpCode !== 200) {
        return "Erreur HTTP $httpCode : Impossible de récupérer le log distant depuis la machine de dev ($ipDev).";
    }
    return $contenuLog;
}


function traiterLogCritique($pdo, $idServeur, $requete, $ipSource) {
    try {
        // Tronquer la requête si elle est trop longue pour éviter les erreurs SQL (ex: max 255 ou 500 caractères)
        $requeteClean = substr($requete, 0, 500);

        // 1. Anti-spam : Vérifie si la même requête critique n'a pas déjà été enregistrée dans la dernière minute
        $check = $pdo->prepare("SELECT ID FROM CriticalLogs WHERE Id_Serveur = :id AND Requete = :req AND Date_Heure >= NOW() - INTERVAL 1 MINUTE");
        $check->execute(['id' => $idServeur, 'req' => $requeteClean]);
        if ($check->fetch()) {
            return; 
        }

        $stmtLog = $pdo->prepare("INSERT INTO CriticalLogs (Id_Serveur, Requete, IP_Source, Date_Heure) VALUES (:id_serv, :req, :ip, NOW())");
        $stmtLog->execute([
            'id_serv' => $idServeur,
            'req' => $requeteClean,
            'ip' => $ipSource
        ]);

        $stmtAlerte = $pdo->prepare("INSERT INTO Alerte (Type_alerte, Message, Date_heure) VALUES ('CRITICAL', :msg, NOW())");
        $stmtAlerte->execute([
            'msg' => "Alerte critique sur serveur ID $idServeur (IP: $ipSource) : $requeteClean"
        ]);

        $stmtServ = $pdo->prepare("SELECT Compteur_Critiques, Seuil_Blocage, Is_Blocked, Is_Compromised FROM Server WHERE ID = :id");
        $stmtServ->execute(['id' => $idServeur]);
        $serveur = $stmtServ->fetch(PDO::FETCH_ASSOC);

        if ($serveur && $serveur['Is_Blocked'] == 0) {
            $nouveauxCritiques = $serveur['Compteur_Critiques'] + 1;
            $seuil = !empty($serveur['Seuil_Blocage']) ? intval($serveur['Seuil_Blocage']) : 10; 
            $estCompromis = ($nouveauxCritiques >= $seuil) ? 1 : $serveur['Is_Compromised'];

            $stmtUpdate = $pdo->prepare("
                UPDATE Server 
                SET Compteur_Critiques = :compteur, 
                    Is_Compromised = :compromised 
                WHERE ID = :id
            ");
            $stmtUpdate->execute([
                'compteur' => $nouveauxCritiques,
                'compromised' => $estCompromis,
                'id' => $idServeur
            ]);
        }
    } catch (PDOException $e) {
        // En production, tu peux logger l'erreur dans un fichier error_log si besoin
        // error_log($e->getMessage());
    }
}


function get_attaques_bloquees($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT Valeur FROM DashboardStats WHERE Type_Stat = 'ATTAQUE' AND Cle = 'Attaques_Bloquees_24h' LIMIT 1");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['Valeur'] : 0;
    } catch (PDOException $e) {
        return 0;
    }
}


function get_ip_bannies($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT Valeur FROM DashboardStats WHERE Type_Stat = 'ATTAQUE' AND Cle = 'IP_Bannies' LIMIT 1");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['Valeur'] : 0;
    } catch (PDOException $e) {
        return 0;
    }
}


function get_statuts_http($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT Cle, Valeur FROM DashboardStats WHERE Type_Stat = 'STATUT_HTTP'");
        $stmt->execute();
        $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stats = [];
        foreach ($resultats as $row) {
            $stats[$row['Cle']] = $row['Valeur'];
        }
        return $stats;
    } catch (PDOException $e) {
        return [];
    }
}

function get_navigateurs($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT Cle, Valeur FROM DashboardStats WHERE Type_Stat = 'NAVIGATEUR'");
        $stmt->execute();
        $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $navigateurs = [];
        foreach ($resultats as $row) {
            $navigateurs[$row['Cle']] = $row['Valeur'];
        }
        return $navigateurs;
    } catch (PDOException $e) {
        return [];
    }
}
?>
