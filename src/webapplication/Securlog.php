<?php 

function Connection() {
    try {
        $host = "192.168.56.2";
        $port = "3306";
        $dbname = "SecurLog";
        $user = "root";
        $password = "rootpassword";

        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $user, $password);
        
        // Activation des erreurs pour le debug
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // On retourne l'objet PDO pour pouvoir l'utiliser ailleurs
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
        // Succès : Réinitialiser le compteur de tentatives (sauf pour le Super Admin)
        if ($user['Roles'] != 3) {
            $resetStmt = $pdo->prepare("UPDATE Accounts SET Try = 0 WHERE ID = :id");
            $resetStmt->execute(['id' => $user['ID']]);
        }

        // Démarrer la session et enregistrer les variables utiles
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = $user['ID'];
        $_SESSION['username'] = $user['UserName'];
        $_SESSION['role'] = $user['Roles']; // 3 pour Super Admin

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

?>