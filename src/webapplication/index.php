<?php
// index.php : page de connexion
require_once 'Securlog.php';
demarrerSession();

// Déjà connecté : direction le tableau de bord
if (isset($_SESSION['user_id'])) {
    header('Location: tableau_de_bord.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $result = loginUser(Connection(), $username, $password);
        if ($result['success']) {
            header('Location: tableau_de_bord.php');
            exit();
        }
        $error = $result['message'];
    }
}

pageEntete('Connexion', 'min-h-screen flex items-center justify-center text-gray-800 p-4');
?>
    <div class="max-w-md w-full">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-slate-900 shadow-lg mb-4">
                <i class="fa-solid fa-shield-halved text-blue-400 text-3xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">SecurLog Admin</h1>
            <p class="text-sm text-gray-500 mt-2">Connectez-vous pour accéder au tableau de bord SAE</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 md:p-8">
            <?php if ($error !== ''): ?>
            <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg text-sm flex items-center">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i><?= e($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Identifiant administrateur</label>
                    <div class="relative">
                        <i class="fa-solid fa-user text-gray-400 text-sm absolute left-3 top-3"></i>
                        <input type="text" id="username" name="username" required autofocus autocomplete="username"
                               value="<?= e($_POST['username'] ?? '') ?>" placeholder="ex: rt"
                               class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    </div>
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Mot de passe</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock text-gray-400 text-sm absolute left-3 top-3"></i>
                        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••"
                               class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    </div>
                </div>
                <button type="submit" class="w-full flex justify-center items-center py-2.5 px-4 rounded-lg shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 transition-colors">
                    <i class="fa-solid fa-arrow-right-to-bracket mr-2"></i> Connexion sécurisée
                </button>
            </form>
        </div>

        <p class="text-center text-xs text-gray-400 mt-8">
            &copy; <?= date('Y') ?> Projet SAE - Surveillance Serveur.<br>Accès restreint.
        </p>
    </div>
</body>
</html>
