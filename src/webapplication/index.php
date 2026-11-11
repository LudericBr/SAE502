<?php 
require_once 'Securlog.php';
$pdo = Connection();

$error = ""; // 1. On initialise la variable d'erreur pour éviter les warnings

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($username) && !empty($password)) {
        // On appelle la fonction loginUser en lui passant le $pdo
        $result = loginUser($pdo, $username, $password);
        
        if ($result['success']) {
            header('Location: tableau_de_bord.php');
            exit();
        } else {
            $error = $result['message']; // On récupère le message d'erreur précis de la fonction
        }
    } else {
        $error = "Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - SecurLog Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center text-gray-800 p-4">

    <!-- Container principal -->
    <div class="max-w-md w-full">
        
        <!-- En-tête / Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-slate-900 shadow-lg mb-4">
                <i class="fa-solid fa-shield-halved text-blue-400 text-3xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">SecurLog Admin</h1>
            <p class="text-sm text-gray-500 mt-2">Connectez-vous pour accéder au tableau de bord SAE</p>
        </div>

        <!-- Carte de connexion -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 md:p-8">
            
            <?php if (!empty($error)): ?>
            <!-- Message d'erreur dynamique -->
            <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg text-sm flex items-center">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <!-- Formulaire corrigé : pointe vers la page elle-même -->
            <form action="" method="POST" class="space-y-6">
                
                <!-- Champ Identifiant -->
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Identifiant administrateur</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fa-solid fa-user text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" id="username" name="username" required 
                            class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors text-sm"
                            placeholder="ex: rt">
                    </div>
                </div>

                <!-- Champ Mot de passe -->
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Mot de passe</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fa-solid fa-lock text-gray-400 text-sm"></i>
                        </div>
                        <input type="password" id="password" name="password" required 
                            class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors text-sm"
                            placeholder="••••••••">
                    </div>
                </div>

                <!-- Options supplémentaires -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input id="remember_me" name="remember_me" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded cursor-pointer">
                        <label for="remember_me" class="ml-2 block text-sm text-gray-700 cursor-pointer">
                            Se souvenir de moi
                        </label>
                    </div>
                    <div class="text-sm">
                        <a href="#" class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                            Mot de passe oublié ?
                        </a>
                    </div>
                </div>

                <!-- Bouton de soumission -->
                <button type="submit" class="w-full flex justify-center items-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                    <i class="fa-solid fa-arrow-right-to-bracket mr-2"></i>
                    Connexion sécurisée
                </button>
            </form>
        </div>

        <!-- Footer -->
        <p class="text-center text-xs text-gray-400 mt-8">
            &copy; <?php echo date('Y'); ?> Projet SAE - Surveillance Serveur.<br>Accès restreint.
        </p>
    </div>

</body>
</html>