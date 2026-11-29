<?php
// includes/auth.php
// Session, connexion des comptes (table Accounts) et jeton CSRF.

function demarrerSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_httponly' => true,     // cookie inaccessible au JS (vol de session via XSS)
            'cookie_samesite' => 'Strict', // pas envoyé depuis un autre site (CSRF)
            'use_strict_mode' => true,
        ]);
    }
}

// À appeler en haut de chaque page protégée.
// $json = true pour les endpoints AJAX : 401 en JSON au lieu d'une redirection.
function requireLogin(bool $json = false): void {
    demarrerSession();
    if (isset($_SESSION['user_id'])) {
        return;
    }
    if ($json) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode(['erreur' => 'Session expirée, reconnectez-vous.']));
    }
    header('Location: index.php');
    exit();
}

function loginUser(PDO $pdo, string $username, string $password): array {
    $stmt = $pdo->prepare('SELECT ID, UserName, Pwd, Roles, Try, Blocked FROM Accounts WHERE UserName = :username');
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['success' => false, 'message' => 'Identifiants incorrects.'];
    }
    $superAdmin = ((int)$user['Roles'] === ROLE_SUPER_ADMIN);

    if ($user['Blocked'] == 1 && !$superAdmin) {
        return ['success' => false, 'message' => 'Votre compte est bloqué suite à un trop grand nombre de tentatives échouées.'];
    }

    // Pwd contient un hash password_hash() (bcrypt), jamais le mot de passe en clair
    if (password_verify($password, $user['Pwd'])) {
        if (!$superAdmin) {
            $pdo->prepare('UPDATE Accounts SET Try = 0 WHERE ID = :id')->execute(['id' => $user['ID']]);
        }
        demarrerSession();
        session_regenerate_id(true); // nouvel ID de session après login (fixation de session)
        $_SESSION['user_id']  = (int)$user['ID'];
        $_SESSION['username'] = $user['UserName'];
        $_SESSION['role']     = (int)$user['Roles'];
        return ['success' => true, 'message' => 'Connexion réussie !'];
    }

    if ($superAdmin) {
        return ['success' => false, 'message' => 'Identifiants incorrects.'];
    }

    $essais = (int)$user['Try'] + 1;
    $bloque = $essais >= MAX_TENTATIVES_LOGIN ? 1 : 0;
    $pdo->prepare('UPDATE Accounts SET Try = :try, Blocked = :blocked WHERE ID = :id')
        ->execute(['try' => $essais, 'blocked' => $bloque, 'id' => $user['ID']]);

    return $bloque
        ? ['success' => false, 'message' => 'Compte bloqué suite à ' . MAX_TENTATIVES_LOGIN . ' tentatives infructueuses.']
        : ['success' => false, 'message' => "Identifiants incorrects. Tentative $essais sur " . MAX_TENTATIVES_LOGIN . '.'];
}

// --- CSRF : un jeton aléatoire par session, vérifié sur chaque POST qui modifie la BDD ---
function csrfToken(): string {
    demarrerSession();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfChamp(): string {
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrfToken()) . '">';
}

function verifierCsrf(): bool {
    $recu = $_POST['csrf'] ?? '';
    return is_string($recu) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $recu);
}

// Message affiché une fois après une redirection (Post/Redirect/Get)
function flash(?array $resultat = null): ?array {
    demarrerSession();
    if ($resultat !== null) {
        $_SESSION['flash'] = $resultat;
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
