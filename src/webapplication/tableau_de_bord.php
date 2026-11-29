<?php
// tableau_de_bord.php : page d'accueil après connexion.
// Le HTML ne contient que la structure : les données arrivent par get_alertes.php (JSON),
// rafraîchi toutes les 10 s par assets/js/tableau_de_bord.js.
require_once 'Securlog.php';
requireLogin();

pageEntete('Tableau de bord', 'flex h-screen overflow-hidden text-gray-800', ['https://cdn.jsdelivr.net/npm/chart.js']);
pageSidebar('tableau_de_bord.php');
?>
    <main class="flex-1 flex flex-col h-screen overflow-hidden">
        <?php pageTitre('Analyse Serveurs Web - Supervision des logs',
            '<span id="new-alerts" class="hidden px-2 py-1 bg-red-600 text-white rounded-md text-sm font-medium"></span>
             <span id="last-update" class="px-2 py-1 bg-gray-100 text-gray-600 rounded-md text-sm font-medium">Chargement...</span>'); ?>

        <div class="flex-1 overflow-y-auto p-4 md:p-6 space-y-6">

            <!-- Statistiques : table DashboardStats de la BDD (lecture seule) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <section class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden flex flex-col">
                    <div class="px-5 py-4 border-b border-gray-200 bg-gray-50">
                        <h2 class="font-semibold text-gray-800"><i class="fa-solid fa-network-wired text-blue-500 mr-2"></i>Top IP <span id="ip-source" class="text-xs font-normal text-gray-400"></span></h2>
                    </div>
                    <div id="ip-stats" class="scroll-fin flex-1 overflow-y-auto px-5 py-3 max-h-[260px]"></div>
                </section>
                <section class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden flex flex-col">
                    <div class="px-5 py-4 border-b border-gray-200 bg-gray-50">
                        <h2 class="font-semibold text-gray-800"><i class="fa-solid fa-globe text-yellow-500 mr-2"></i>Navigateurs</h2>
                    </div>
                    <div class="p-4 flex-1 relative min-h-[220px]"><canvas id="browserChart"></canvas></div>
                </section>
                <section class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden flex flex-col">
                    <div class="px-5 py-4 border-b border-gray-200 bg-gray-50">
                        <h2 class="font-semibold text-gray-800"><i class="fa-solid fa-chart-pie text-emerald-500 mr-2"></i>Statuts HTTP</h2>
                    </div>
                    <div class="p-4 flex-1 relative min-h-[220px]"><canvas id="statusChart"></canvas></div>
                </section>
            </div>

            <!-- Dernières alertes (table Alerte) -->
            <section class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fa-solid fa-bell text-red-500 mr-2"></i>Dernières alertes
                        <span id="alert-count" class="ml-2 text-sm px-2 py-0.5 bg-red-100 text-red-700 rounded-full">0</span>
                    </h2>
                </div>
                <div class="scroll-fin max-h-[35vh] overflow-y-auto">
                    <table class="w-full text-sm text-left text-gray-500">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-100 sticky top-0 z-10">
                            <tr>
                                <th class="px-6 py-3">Date & Heure</th>
                                <th class="px-6 py-3">Serveur</th>
                                <th class="px-6 py-3">Type</th>
                                <th class="px-6 py-3">Message</th>
                                <th class="px-6 py-3">Statut</th>
                            </tr>
                        </thead>
                        <tbody id="alert-body" class="divide-y divide-gray-200"></tbody>
                    </table>
                </div>
            </section>

            <!-- Requêtes critiques détectées (table CriticalLogs) -->
            <section class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                    <h2 class="text-lg font-semibold text-gray-800"><i class="fa-solid fa-list text-slate-500 mr-2"></i>Requêtes critiques détectées</h2>
                </div>
                <div class="scroll-fin max-h-[30vh] overflow-y-auto">
                    <table class="w-full text-sm text-left text-gray-500">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-100 sticky top-0 z-10">
                            <tr>
                                <th class="px-6 py-3">Date & Heure</th>
                                <th class="px-6 py-3">Serveur</th>
                                <th class="px-6 py-3">IP source</th>
                                <th class="px-6 py-3">Requête</th>
                            </tr>
                        </thead>
                        <tbody id="critical-body" class="divide-y divide-gray-200"></tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
<?php pagePied(['assets/js/tableau_de_bord.js']); ?>
