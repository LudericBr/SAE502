<?php
// includes/layout.php
// En-tête HTML, sidebar et fin de page communs (avant : recopiés dans chaque page).

// Échappement HTML court, à utiliser pour TOUTE donnée affichée (BDD, logs, saisie)
function e($valeur): string {
    return htmlspecialchars((string)$valeur, ENT_QUOTES, 'UTF-8');
}

// Chemin d'un fichier de assets/ avec ?v=date de modif : le navigateur recharge le CSS/JS
// automatiquement après une mise à jour (plus besoin de Ctrl+F5)
function asset(string $chemin): string {
    $fichier = __DIR__ . '/../' . $chemin;
    return $chemin . (is_file($fichier) ? '?v=' . filemtime($fichier) : '');
}

// <head> + ouverture du <body>. $bodyClass permet à la page de login d'avoir sa propre mise en page.
function pageEntete(string $titre, string $bodyClass = 'flex h-screen overflow-hidden text-gray-800', array $headExtra = []): void {
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titre) ?> - SecurLog</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(asset('assets/css/style.css')) ?>" rel="stylesheet">
<?php foreach ($headExtra as $src): ?>
    <script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<?php
}

// Menu de gauche. $actif = nom du fichier de la page courante.
function pageSidebar(string $actif): void {
    $liens = [
        'tableau_de_bord.php'   => ['fa-chart-line', 'Tableau de bord', 'bg-blue-600'],
        'serveurs.php'          => ['fa-server', 'Configuration Serveurs', 'bg-blue-600'],
        'fichier_logs.php'      => ['fa-file-lines', 'Fichiers Logs', 'bg-blue-600'],
        'Alertes_intrusion.php' => ['fa-bell', 'Alertes Intrusion', 'bg-red-600'],
    ];
    $user = $_SESSION['username'] ?? 'admin';
    ?>
    <aside class="sidebar w-64 bg-slate-900 text-white flex-col shrink-0">
        <div class="h-16 flex items-center px-6 border-b border-slate-700">
            <i class="fa-solid fa-shield-halved text-blue-400 text-xl mr-3"></i>
            <span class="text-lg font-bold tracking-wider">SecurLog Admin</span>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2">
<?php foreach ($liens as $href => [$icone, $libelle, $couleurActive]): ?>
            <a href="<?= e($href) ?>" class="flex items-center px-4 py-3 rounded-lg transition-colors <?= $href === $actif ? $couleurActive . ' text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                <i class="fa-solid <?= e($icone) ?> w-6"></i>
                <span class="font-medium"><?= e($libelle) ?></span>
            </a>
<?php endforeach; ?>
        </nav>
        <div class="p-4 border-t border-slate-700 flex items-center justify-between">
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-blue-500 border-2 border-slate-600 flex items-center justify-center font-bold uppercase">
                    <?= e(substr($user, 0, 2)) ?>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium"><?= e($user) ?></p>
                    <p class="text-xs text-slate-400">Projet SAE</p>
                </div>
            </div>
            <a href="logout.php" title="Se déconnecter" class="text-slate-400 hover:text-red-400 transition-colors p-2 rounded-lg hover:bg-slate-800">
                <i class="fa-solid fa-right-from-bracket text-lg"></i>
            </a>
        </div>
    </aside>
<?php
}

// Barre de titre en haut de la zone principale. $droite = HTML déjà échappé (boutons, badge...)
function pageTitre(string $titre, string $droite = ''): void {
    ?>
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 shadow-sm z-10 shrink-0">
            <h1 class="text-xl font-semibold text-gray-800"><?= e($titre) ?></h1>
            <div class="flex items-center space-x-3"><?= $droite ?></div>
        </header>
<?php
}

// Message flash (succès / erreur) après une redirection
function pageFlash(?array $flash): void {
    if (!$flash) {
        return;
    }
    $ok = !empty($flash['success']);
    ?>
            <div class="mb-4 px-4 py-3 rounded-lg text-sm border <?= $ok ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700' ?>">
                <i class="fa-solid <?= $ok ? 'fa-circle-check' : 'fa-triangle-exclamation' ?> mr-2"></i><?= e($flash['message'] ?? '') ?>
            </div>
<?php
}

// Fin de page : scripts JS de la page (toujours common.js en premier)
function pagePied(array $scripts = []): void {
    ?>
    <script src="<?= e(asset('assets/js/common.js')) ?>"></script>
<?php foreach ($scripts as $src): ?>
    <script src="<?= e(asset($src)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
