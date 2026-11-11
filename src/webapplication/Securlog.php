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
                FichierLog.Chemin, 
                FichierLog.Nom_Fichier 
            FROM Server 
            JOIN FichierLog ON Server.ID = FichierLog.Id_Serveur
        ");
        $stmt->execute();
        $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $serveurs = [];
        foreach ($resultats as $row) {
            $nomServ = $row['Nom_Serveur'];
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
            $serveurs[$categorie]['logs'][] = [
                'nom' => $row['Nom_Serveur'], // <-- On affiche le nom du serveur à la place du nom du fichier
                'chemin' => $row['Chemin'],   // Le chemin réel du fichier reste bien conservé pour charger les logs en arrière-plan
                'type' => 'fa-file-lines'
            ];
        }
        return $serveurs;
    } catch (PDOException $e) {
        return [];
    }
}
?>