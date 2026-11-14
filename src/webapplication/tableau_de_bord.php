<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
require_once("Securlog.php");
$pdo = Connection();
// tableau_de_bord.php
require_once("Securlog.php");
$pdo = Connection();

// Récupération des statistiques depuis la base de données via nos fonctions
$navigateursStats = get_navigateurs($pdo); // ex: ['Chrome' => 50, 'Firefox' => 45, 'Opera GX' => 30, 'Safari' => 25]
$statutsHttpStats  = get_statuts_http($pdo);  // ex: ['Succes (200)' => 1450, 'Redirection (30x)' => 320, ...]
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Analyse Logs SAE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Importation de Chart.js pour les graphiques -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .table-container::-webkit-scrollbar { width: 6px; height: 6px; }
        .table-container::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 4px; }
        .table-container::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        .table-container::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col hidden md:flex shrink-0">
        <div class="h-16 flex items-center px-6 border-b border-slate-700">
            <i class="fa-solid fa-shield-halved text-blue-400 text-xl mr-3"></i>
            <span class="text-lg font-bold tracking-wider">SecurLog Admin</span>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="tableau_de_bord.php" class="flex items-center px-4 py-3 bg-blue-600 text-white rounded-lg">
                <i class="fa-solid fa-chart-line w-6"></i>
                <span class="font-medium">Tableau de bord</span>
            </a>
            <a href="serveurs.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition-colors">
                <i class="fa-solid fa-server w-6"></i>
                <span class="font-medium">Configuration Serveurs</span>
            </a>
            <a href="fichier_logs.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition-colors">
                <i class="fa-solid fa-file-lines w-6"></i>
                <span class="font-medium">Fichiers Logs</span>
            </a>
            <a href="Alertes_intrusion.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition-colors">
                <i class="fa-solid fa-bell w-6"></i>
                <span class="font-medium">Alertes Intrusion</span>
            </a>
        </nav>
        <div class="p-4 border-t border-slate-700 flex items-center justify-between">
            <div class="flex items-center">
                <img src="https://placehold.co/40x40/3b82f6/ffffff?text=AD" alt="Admin" class="w-10 h-10 rounded-full border-2 border-slate-600">
                <div class="ml-3">
                    <p class="text-sm font-medium">Admin Réseau</p>
                    <p class="text-xs text-slate-400">Projet SAE</p>
                </div>
            </div>
            <!-- Bouton Logout -->
            <a href="logout.php" title="Se déconnecter" class="text-slate-400 hover:text-red-400 transition-colors p-2 rounded-lg hover:bg-slate-800">
                <i class="fa-solid fa-right-from-bracket text-lg"></i>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-screen overflow-hidden">
        <!-- Header -->
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 shadow-sm z-10 shrink-0">
            <div class="flex items-center">
                <button class="md:hidden text-gray-500 hover:text-gray-700 mr-4">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <h1 class="text-xl font-semibold text-gray-800">Analyse Serveur Web (Apache)</h1>
            </div>
            <div class="flex items-center space-x-4">
                <div class="relative">
                    <i class="fa-solid fa-bell text-gray-500 text-lg cursor-pointer hover:text-blue-600"></i>
                    <span class="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">3</span>
                </div>
                <button class="bg-slate-100 text-slate-600 px-3 py-1.5 rounded text-sm font-medium hover:bg-slate-200 transition">
                    <i class="fa-solid fa-download mr-1"></i> Exporter
                </button>
            </div>
        </header>

        <!-- Content Scrollable Area -->
        <div class="flex-1 overflow-y-auto p-4 md:p-6 space-y-6">
            
            <!-- SECTION 1 : Table des Logs Bruts -->
            <section class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fa-solid fa-list text-slate-500 mr-2"></i>Récapitulatif
                    </h2>
                    <span class="text-sm px-2 py-1 bg-green-100 text-green-700 rounded-md font-medium">Temps Réel</span>
                </div>
                <div class="table-container max-h-[30vh] overflow-y-auto">
                    <table class="w-full text-sm text-left text-gray-500">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-100 sticky top-0 shadow-sm z-10">
                            <tr>
                                <th scope="col" class="px-6 py-3">Adresse IP</th>
                                <th scope="col" class="px-6 py-3">Date & Heure</th>
                                <th scope="col" class="px-6 py-3">Requête</th>
                                <th scope="col" class="px-6 py-3">Statut HTTP</th>
                                <th scope="col" class="px-6 py-3">Taille (octets)</th>
                            </tr>
                        </thead>
                        <tbody id="log-table-body" class="divide-y divide-gray-200">
                            <!-- Les lignes seront injectées ici par JS -->
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- SECTION 2 : Statistiques et Détections -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                
                <!-- 1. Adresse IP / Fréquence (Tableau) -->
                <section class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden lg:col-span-1 flex flex-col">
                    <div class="px-5 py-4 border-b border-gray-200 bg-gray-50 shrink-0">
                        <h2 class="text-md font-semibold text-gray-800">
                            <i class="fa-solid fa-network-wired text-blue-500 mr-2"></i> Top IP
                        </h2>
                    </div>
                    <div class="table-container flex-1 overflow-y-auto p-4 max-h-[250px]">
                        <table class="w-full text-sm text-left text-gray-500">
                            <tbody id="ip-stats-body" class="divide-y divide-gray-100">
                                <!-- Les données seront injectées ici -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- 2. Graphique : Navigateurs (Doughnut) - Alimenté par la BDD -->
                <section class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden lg:col-span-1 flex flex-col">
                    <div class="px-5 py-4 border-b border-gray-200 bg-gray-50 shrink-0">
                        <h2 class="text-md font-semibold text-gray-800">
                            <i class="fa-brands fa-chrome text-yellow-500 mr-2"></i> Navigateurs
                        </h2>
                    </div>
                    <div class="p-4 flex-1 flex items-center justify-center relative min-h-[200px]">
                        <canvas id="browserChart"></canvas>
                    </div>
                </section>

                <!-- 3. Graphique : Statuts HTTP (Pie) - Alimenté par la BDD -->
                <section class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden lg:col-span-1 flex flex-col">
                    <div class="px-5 py-4 border-b border-gray-200 bg-gray-50 shrink-0">
                        <h2 class="text-md font-semibold text-gray-800">
                            <i class="fa-solid fa-chart-pie text-emerald-500 mr-2"></i> Statuts HTTP
                        </h2>
                    </div>
                    <div class="p-4 flex-1 flex items-center justify-center relative min-h-[200px]">
                        <canvas id="statusChart"></canvas>
                    </div>
                </section>

                <!-- 4. Détection de requêtes sensibles (Alertes) -->
                <section class="bg-white rounded-xl shadow-sm border border-red-200 overflow-hidden lg:col-span-1 flex flex-col">
                    <div class="px-5 py-4 border-b border-red-200 bg-red-50 flex justify-between items-center shrink-0">
                        <h2 class="text-md font-semibold text-red-800">
                            <i class="fa-solid fa-triangle-exclamation text-red-600 mr-2"></i> Menaces
                        </h2>
                        <span id="alert-count" class="bg-red-600 text-white text-xs font-bold px-2 py-1 rounded-full">0</span>
                    </div>
                    <div class="table-container flex-1 overflow-y-auto p-2 bg-red-50/10 max-h-[250px]">
                        <div id="sensitive-alerts-container" class="space-y-2">
                            <!-- Les alertes seront injectées ici -->
                        </div>
                    </div>
                </section>

            </div>
        </div>
    </main>

    <script>
        const dbBrowserData = <?php echo json_encode($navigateursStats); ?>; 
        const dbStatusData = <?php echo json_encode($statutsHttpStats); ?>;
        const ips = ['192.168.1.10', '192.168.1.45', '10.0.0.5', '172.16.254.1', '8.8.8.8', '45.22.12.90', '192.168.1.105', '203.0.113.42', '198.51.100.2'];
        const browsers = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/114.0.0.0', 
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Safari/605.1.15',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Firefox/114.0',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 16_5 like Mac OS X) Safari/604.1'
        ];
        const normalRequests = [
            'GET /index.html HTTP/1.1',
            'GET /css/style.css HTTP/1.1',
            'GET /images/logo.png HTTP/1.1',
            'GET /api/v1/users HTTP/1.1',
            'POST /login HTTP/1.1'
        ];
        const sensitiveRequests = [
            'GET /etc/passwd HTTP/1.1',
            'GET /wp-admin/config.php HTTP/1.1',
            'POST /api/exec?cmd=ls HTTP/1.1',
            'GET /.git/config HTTP/1.1',
            "GET /index.php?id=1' OR '1'='1 HTTP/1.1"
        ];

        const getRandomElement = (arr) => arr[Math.floor(Math.random() * arr.length)];
        
        function generateMockLogs(count) {
            const logs = [];
            const now = new Date();
            
            for (let i = 0; i < count; i++) {
                const logDate = new Date(now.getTime() - Math.random() * 86400000);
                const isSensitive = Math.random() < 0.15;
                const request = isSensitive ? getRandomElement(sensitiveRequests) : getRandomElement(normalRequests);
                
                let status = 200;
                if (isSensitive) {
                    status = Math.random() < 0.7 ? 403 : 404;
                } else if (Math.random() < 0.1) {
                    status = getRandomElement([301, 404, 500]);
                }

                const browserRaw = getRandomElement(browsers);
                let browserName = 'Inconnu';
                if(browserRaw.includes('Chrome')) browserName = 'Chrome';
                else if(browserRaw.includes('Firefox')) browserName = 'Firefox';
                else if(browserRaw.includes('Safari')) browserName = 'Safari';

                logs.push({
                    ip: getRandomElement(ips),
                    date: logDate,
                    request: request,
                    status: status,
                    size: Math.floor(Math.random() * 5000) + 200,
                    browser: browserName,
                    isSensitive: isSensitive
                });
            }
            return logs.sort((a, b) => b.date - a.date);
        }

        // 1. Table Principale
        function renderLogTable(logs) {
            const tbody = document.getElementById('log-table-body');
            tbody.innerHTML = '';
            logs.forEach(log => {
                const tr = document.createElement('tr');
                tr.className = `bg-white border-b hover:bg-gray-50 ${log.isSensitive ? 'bg-red-50/40 hover:bg-red-50' : ''}`;
                
                const dateStr = log.date.toLocaleString('fr-FR', { day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit'});
                
                let statusColor = 'bg-green-100 text-green-800';
                if(log.status >= 300 && log.status < 400) statusColor = 'bg-blue-100 text-blue-800';
                if(log.status >= 400 && log.status < 500) statusColor = 'bg-yellow-100 text-yellow-800';
                if(log.status >= 500) statusColor = 'bg-red-100 text-red-800';

                tr.innerHTML = `
                    <td class="px-6 py-3 font-medium text-gray-900">${log.ip}</td>
                    <td class="px-6 py-3">${dateStr}</td>
                    <td class="px-6 py-3 font-mono text-xs ${log.isSensitive ? 'text-red-600 font-bold' : 'text-gray-600'}">${log.request}</td>
                    <td class="px-6 py-3"><span class="px-2.5 py-0.5 rounded text-xs font-medium ${statusColor}">${log.status}</span></td>
                    <td class="px-6 py-3">${log.size}</td>
                `;
                tbody.appendChild(tr);
            });
        }

        // 2. Statistiques IP
        function renderIPStats(logs) {
            const freqMap = {};
            logs.forEach(log => { freqMap[log.ip] = (freqMap[log.ip] || 0) + 1; });
            const sortedIPs = Object.entries(freqMap).sort((a, b) => b[1] - a[1]);
            const tbody = document.getElementById('ip-stats-body');
            
            sortedIPs.forEach(([ip, count], index) => {
                const tr = document.createElement('tr');
                const isTop = index === 0;
                tr.innerHTML = `
                    <td class="px-4 py-2 font-medium ${isTop ? 'text-blue-600' : 'text-gray-900'}">${ip}</td>
                    <td class="px-4 py-2 text-right">
                        <span class="inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none ${isTop ? 'text-white bg-blue-600' : 'text-gray-600 bg-gray-100'} rounded-full">${count}</span>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        // 3. Graphiques Chart.js alimentés par la BDD
        function renderCharts() {
            // Graphique Navigateurs (Doughnut)
            const ctxBrowser = document.getElementById('browserChart').getContext('2d');
            new Chart(ctxBrowser, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(dbBrowserData),
                    datasets: [{
                        data: Object.values(dbBrowserData),
                        backgroundColor: ['#3b82f6', '#f97316', '#0ea5e9', '#94a3b8'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '70%',
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } } }
                }
            });

            // Graphique Statuts HTTP (Pie)
            const ctxStatus = document.getElementById('statusChart').getContext('2d');
            new Chart(ctxStatus, {
                type: 'pie',
                data: {
                    labels: Object.keys(dbStatusData),
                    datasets: [{
                        data: Object.values(dbStatusData),
                        backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } } }
                }
            });
        }

        // 4. Alertes Sensibles
        function renderSensitiveAlerts(logs) {
            const sensitiveLogs = logs.filter(log => log.isSensitive);
            const container = document.getElementById('sensitive-alerts-container');
            document.getElementById('alert-count').innerText = sensitiveLogs.length;

            if (sensitiveLogs.length === 0) {
                container.innerHTML = `<div class="text-center p-4 text-gray-500 text-sm">Aucune menace détectée.</div>`;
                return;
            }

            sensitiveLogs.forEach(log => {
                const dateStr = log.date.toLocaleTimeString('fr-FR', { hour:'2-digit', minute:'2-digit' });
                const alertDiv = document.createElement('div');
                alertDiv.className = "bg-white p-3 rounded border border-red-100 shadow-sm flex flex-col hover:border-red-300 transition-colors mb-2";
                
                let threatType = "Accès non autorisé";
                if(log.request.includes("wp-admin")) threatType = "Scan CMS (WordPress)";
                if(log.request.includes("passwd") || log.request.includes(".git")) threatType = "Fuite de données / LFI";
                if(log.request.includes("OR '1'='1")) threatType = "Injection SQL";
                if(log.request.includes("cmd=")) threatType = "Exécution de code (RCE)";

                alertDiv.innerHTML = `
                    <div class="flex justify-between items-start mb-1">
                        <span class="text-xs font-bold text-red-600 uppercase tracking-wide">${threatType}</span>
                        <span class="text-xs text-gray-500">${dateStr}</span>
                    </div>
                    <div class="text-sm font-mono text-gray-800 bg-gray-50 p-1.5 rounded overflow-x-hidden text-ellipsis whitespace-nowrap mb-1" title="${log.request}">${log.request}</div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="font-medium text-gray-600"><i class="fa-solid fa-location-crosshairs mr-1"></i> IP: ${log.ip}</span>
                        <span class="px-1.5 py-0.5 bg-red-100 text-red-800 rounded font-medium">HTTP ${log.status}</span>
                    </div>
                `;
                container.appendChild(alertDiv);
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            const mockLogs = generateMockLogs(150);
            renderLogTable(mockLogs);
            renderIPStats(mockLogs);
            renderCharts(); // Chargement des graphiques avec les données de la BDD
            renderSensitiveAlerts(mockLogs);
        });
    </script>
</body>
</html>