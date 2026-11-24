<?php
// fichier_logs.php : choix d'un serveur -> affichage de son fichier .log en tableau.
// Les lignes sont chargées en AJAX par assets/js/fichier_logs.js (get_log.php).
require_once 'Securlog.php';
requireLogin();
$pdo = Connection();

$groupes = getServeursEtFichiersLogs($pdo);

// Serveur sélectionné : ?serveur=ID (lien partageable), sinon le premier qui a un fichier de log
$idDemande = (int)($_GET['serveur'] ?? 0);
$actif = null;
foreach ($groupes as $g) {
    foreach ($g['logs'] as $log) {
        if ($actif === null || $log['id'] === $idDemande) {
            $actif = $log;
        }
    }
}

pageEntete('Fichiers Logs');
pageSidebar('fichier_logs.php');
?>
    <main class="flex-1 flex flex-col h-screen overflow-hidden">
        <?php pageTitre('Explorateur de Logs',
            '<button id="btn-refresh" class="bg-white border border-gray-300 text-gray-700 px-3 py-1.5 rounded text-sm font-medium hover:bg-gray-50"><i class="fa-solid fa-rotate-right mr-1"></i> Actualiser</button>
             <button id="btn-download" class="bg-blue-600 text-white px-3 py-1.5 rounded text-sm font-medium hover:bg-blue-700"><i class="fa-solid fa-download mr-1"></i> Télécharger le fichier</button>'); ?>

        <div class="flex-1 flex flex-col md:flex-row overflow-hidden p-4 md:p-6 gap-6">

            <!-- Liste des serveurs (data-id : l'ID part au serveur, jamais le chemin) -->
            <div class="w-full md:w-1/4 lg:w-1/5 flex flex-col gap-4 shrink-0 overflow-y-auto scroll-fin">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-200 bg-gray-50">
                        <h2 class="text-sm font-semibold text-gray-700 uppercase tracking-wider">Serveurs & Fichiers</h2>
                    </div>
                    <div class="p-2">
                        <?php if (!$actif): ?>
                            <p class="text-sm text-gray-400 p-2">Aucun serveur avec un fichier de log. Ajoutez-en un dans « Configuration Serveurs ».</p>
                        <?php endif; ?>
                        <?php foreach ($groupes as $categorie => $g): ?>
                            <?php if (!$g['logs']) continue; ?>
                            <p class="flex items-center px-3 py-2 text-sm font-medium text-gray-800">
                                <i class="fa-solid <?= e($g['icon']) ?> mr-2"></i><?= e($categorie) ?>
                            </p>
                            <div class="pl-6 pr-2 space-y-1 mb-2">
                                <?php foreach ($g['logs'] as $log): ?>
                                    <button type="button" data-id="<?= (int)$log['id'] ?>" data-chemin="<?= e($log['chemin']) ?>"
                                            class="log-file-btn w-full text-left px-3 py-1.5 text-sm text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded flex items-center transition">
                                        <i class="fa-regular fa-file-lines mr-2"></i><?= e($log['nom']) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Visionneuse -->
            <div class="flex-1 flex flex-col bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden min-w-0">
                <div class="p-4 border-b border-gray-200 bg-gray-50 flex flex-wrap gap-4 items-center">
                    <div class="flex-1 min-w-[200px] relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gray-400"></i>
                        <input type="text" id="search" placeholder="Rechercher une IP, une erreur, un endpoint..."
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <select id="severity" class="border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Toutes sévérités</option>
                        <option value="INFO">INFO</option>
                        <option value="WARNING">WARNING</option>
                        <option value="ERROR">ERROR</option>
                        <option value="CRITICAL">CRITICAL</option>
                    </select>
                    <select id="time" class="border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="all">Tout</option>
                        <option value="24h">Dernières 24h</option>
                        <option value="7d">7 derniers jours</option>
                        <option value="30d">30 derniers jours</option>
                    </select>
                </div>

                <div class="px-4 py-2 bg-slate-800 flex justify-between items-center text-xs font-mono text-gray-300">
                    <div><span class="text-blue-400">Chemin</span>: <span id="active-path" class="text-white"><?= e($actif['chemin'] ?? '-') ?></span></div>
                    <div class="flex items-center space-x-4">
                        <span id="log-count" class="text-slate-400"></span>
                        <span id="new-alerts" class="hidden text-red-400 font-bold"></span>
                        <span class="flex items-center text-green-400"><span class="w-2 h-2 rounded-full bg-green-500 animate-pulse mr-1"></span> Live</span>
                    </div>
                </div>

                <div id="log-container" class="flex-1 bg-slate-900 overflow-auto scroll-sombre text-xs font-mono"
                     data-serveur="<?= (int)($actif['id'] ?? 0) ?>">
                    <div id="log-message" class="p-4 text-gray-400">Chargement des logs en cours...</div>
                    <table id="log-table" class="log-table hidden">
                        <thead>
                            <tr>
                                <th>Date</th><th>Sévérité</th><th>Source</th><th>IP client</th><th>Méthode</th>
                                <th>Requête / Message</th><th>Statut</th><th>Taille</th><th>Navigateur</th><th>User-Agent</th><th>Menace</th>
                            </tr>
                        </thead>
                        <tbody id="log-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
<?php pagePied(['assets/js/fichier_logs.js']); ?>
