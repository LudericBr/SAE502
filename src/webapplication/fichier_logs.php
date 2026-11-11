<?php
// Liste dynamique des serveurs (à remplacer par une requête BDD plus tard)
$serveurs = [
    'Web-Prod-01' => [
        'icon' => 'fa-server text-blue-500',
        'logs' => [
            ['nom' => 'apache-server:.log', 'chemin' => '/var/log/remote/serv/docker/apache-server:.log', 'type' => 'fa-file-lines'],
            ['nom' => 'access.log', 'chemin' => '/var/log/apache2/access.log', 'type' => 'fa-file-lines'],
            ['nom' => 'error.log', 'chemin' => '/var/log/apache2/error.log', 'type' => 'fa-file-lines']
        ]
    ],
    'DB-Main-01' => [
        'icon' => 'fa-database text-purple-500',
        'logs' => [
            ['nom' => 'mysql-error.log', 'chemin' => '/var/log/mysql/error.log', 'type' => 'fa-file-lines']
        ]
    ]
];

// Fichier par défaut chargé à l'ouverture de la page
$defaultFile = '/var/log/remote/serv/docker/apache-server:.log';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fichiers Logs - SecurLog</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .terminal-scroll::-webkit-scrollbar { width: 8px; height: 8px; }
        .terminal-scroll::-webkit-scrollbar-track { background: #1e293b; border-radius: 4px; }
        .terminal-scroll::-webkit-scrollbar-thumb { background: #475569; border-radius: 4px; }
        .terminal-scroll::-webkit-scrollbar-thumb:hover { background: #64748b; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col hidden md:flex">
        <div class="h-16 flex items-center px-6 border-b border-slate-700">
            <i class="fa-solid fa-shield-halved text-blue-400 text-xl mr-3"></i>
            <span class="text-lg font-bold tracking-wider">SecurLog Admin</span>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="tableau_de_bord.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition-colors">
                <i class="fa-solid fa-chart-line w-6"></i>
                <span class="font-medium">Tableau de bord</span>
            </a>
            <a href="serveurs.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition-colors">
                <i class="fa-solid fa-server w-6"></i>
                <span class="font-medium">Configuration Serveurs</span>
            </a>
            <a href="fichier_logs.php" class="flex items-center px-4 py-3 bg-blue-600 text-white rounded-lg">
                <i class="fa-solid fa-file-lines w-6"></i>
                <span class="font-medium">Fichiers Logs</span>
            </a>
            <a href="alertes_intrusion.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition-colors">
                <i class="fa-solid fa-bell w-6"></i>
                <span class="font-medium">Alertes Intrusion</span>
            </a>
        </nav>
        <div class="p-4 border-t border-slate-700">
            <div class="flex items-center">
                <img src="https://placehold.co/40x40/3b82f6/ffffff?text=AD" alt="Admin" class="w-10 h-10 rounded-full border-2 border-slate-600">
                <div class="ml-3">
                    <p class="text-sm font-medium">Admin Réseau</p>
                    <p class="text-xs text-slate-400">Projet SAE</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-screen overflow-hidden">
        <!-- Header -->
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 shadow-sm z-10 shrink-0">
            <div class="flex items-center">
                <h1 class="text-xl font-semibold text-gray-800">Explorateur de Logs</h1>
            </div>
            <div class="flex items-center space-x-3">
                <button class="bg-white border border-gray-300 text-gray-700 px-3 py-1.5 rounded text-sm font-medium hover:bg-gray-50 transition" onclick="fetchLogs(true)">
                    <i class="fa-solid fa-rotate-right mr-1"></i> Actualiser
                </button>
                <button class="bg-blue-600 text-white px-3 py-1.5 rounded text-sm font-medium hover:bg-blue-700 transition" onclick="downloadLog()">
                    <i class="fa-solid fa-download mr-1"></i> Télécharger le fichier
                </button>
            </div>
        </header>

        <!-- Content Area -->
        <div class="flex-1 flex flex-col md:flex-row overflow-hidden p-4 md:p-6 gap-6">
            
            <!-- Panneau Latéral Gauche : Explorateur de fichiers dynamique -->
            <div class="w-full md:w-1/4 lg:w-1/5 flex flex-col bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden shrink-0">
                <div class="px-4 py-3 border-b border-gray-200 bg-gray-50">
                    <h2 class="text-sm font-semibold text-gray-700 uppercase tracking-wider">Serveurs & Fichiers</h2>
                </div>
                
                <div class="flex-1 overflow-y-auto p-2">
                    <?php foreach ($serveurs as $nomServeur => $dataServeur): ?>
                        <div class="mb-2">
                            <button class="w-full flex items-center justify-between px-3 py-2 text-sm font-medium text-gray-800 rounded hover:bg-gray-100 transition" onclick="this.nextElementSibling.classList.toggle('hidden')">
                                <span class="flex items-center"><i class="fa-solid <?php echo $dataServeur['icon']; ?> mr-2"></i> <?php echo htmlspecialchars($nomServeur); ?></span>
                                <i class="fa-solid fa-chevron-down text-xs text-gray-400"></i>
                            </button>
                            <div class="pl-6 pr-2 mt-1 space-y-1">
                                <?php foreach ($dataServeur['logs'] as $log): ?>
                                    <button onclick="changeFile('<?php echo addslashes($log['chemin']); ?>', this)" class="log-file-btn w-full text-left block px-3 py-1.5 text-sm text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded flex items-center transition <?php echo ($log['chemin'] === $defaultFile) ? 'bg-blue-50 text-blue-700 font-medium border-l-2 border-blue-500' : ''; ?>">
                                        <i class="fa-regular <?php echo $log['type']; ?> mr-2"></i> <?php echo htmlspecialchars($log['nom']); ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Panneau Droit : Visionneuse et Filtres -->
            <div class="flex-1 flex flex-col bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                
                <!-- Barre de filtres -->
                <div class="p-4 border-b border-gray-200 bg-gray-50 flex flex-wrap gap-4 items-center justify-between">
                    <div class="flex-1 min-w-[200px] relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gray-400"></i>
                        <input type="text" id="searchInput" onkeyup="fetchLogs()" placeholder="Rechercher une IP, une erreur, un endpoint..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="flex space-x-3">
                        <select id="severityFilter" onchange="fetchLogs()" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="">Toutes sévérités</option>
                            <option value="INFO">INFO</option>
                            <option value="WARNING">WARNING</option>
                            <option value="ERROR">ERROR</option>
                            <option value="CRITICAL">CRITICAL</option>
                        </select>
                        
                        <select id="timeFilter" onchange="fetchLogs()" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="24h">Dernières 24h</option>
                            <option value="7d">7 derniers jours</option>
                            <option value="30d">Ce mois-ci</option>
                        </select>
                    </div>
                </div>

                <!-- Info fichier actif -->
                <div class="px-4 py-2 bg-slate-800 flex justify-between items-center text-xs font-mono text-gray-300 border-b border-slate-900">
                    <div>
                        <span class="text-blue-400">Chemin</span>:<span id="activeFilePath" class="text-white ml-1"><?php echo htmlspecialchars($defaultFile); ?></span>
                    </div>
                    <div class="flex items-center space-x-4">
                        <span class="flex items-center text-green-400"><span class="w-2 h-2 rounded-full bg-green-500 animate-pulse mr-1"></span> Suivi en direct (Live)</span>
                    </div>
                </div>

                <!-- Fenêtre Terminal -->
                <div id="log-container" class="flex-1 bg-slate-900 p-4 overflow-y-auto terminal-scroll text-sm font-mono leading-relaxed text-green-400 whitespace-pre-wrap m-0">Chargement des logs en cours...</div>                
            </div>
        </div>
    </main>

    <script>
        // Chemin du fichier actuellement sélectionné
        let currentFile = '<?php echo addslashes($defaultFile); ?>';
        let autoScroll = true;

        // Changer de fichier via le menu
        function changeFile(filePath, btnElement) {
            currentFile = filePath;
            document.getElementById('activeFilePath').textContent = filePath;
            
            // Mise à jour visuelle du menu
            document.querySelectorAll('.log-file-btn').forEach(btn => {
                btn.classList.remove('bg-blue-50', 'text-blue-700', 'font-medium', 'border-l-2', 'border-blue-500');
            });
            btnElement.classList.add('bg-blue-50', 'text-blue-700', 'font-medium', 'border-l-2', 'border-blue-500');
            
            document.getElementById('log-container').innerHTML = 'Chargement de ' + filePath + '...';
            fetchLogs(true);
        }

        // Arrêter le scroll auto si l'utilisateur remonte
        document.getElementById('log-container').addEventListener('scroll', function() {
            const isAtBottom = this.scrollHeight - this.scrollTop <= this.clientHeight + 10;
            autoScroll = isAtBottom;
        });

        // Récupération des logs AVEC PARAMÈTRES
        function fetchLogs(forceScroll = false) {
            const search = document.getElementById('searchInput').value;
            const severity = document.getElementById('severityFilter').value;
            
            // On construit l'URL avec le fichier et les filtres
            const url = `get_log.php?file=${encodeURIComponent(currentFile)}&search=${encodeURIComponent(search)}&severity=${encodeURIComponent(severity)}`;

            fetch(url)
                .then(response => {
                    if (!response.ok) throw new Error('Erreur HTTP ' + response.status);
                    return response.text();
                })
                .then(data => {
                    const logContainer = document.getElementById('log-container');
                    if (data.trim() === '') {
                        logContainer.innerHTML = '<span class="text-yellow-400">Le fichier log est vide ou aucun résultat ne correspond.</span>';
                    } else {
                        logContainer.innerHTML = data;
                    }
                    if (autoScroll || forceScroll) {
                        logContainer.scrollTop = logContainer.scrollHeight;
                    }
                })
                .catch(error => {
                    document.getElementById('log-container').innerHTML = '<span class="text-red-500 font-bold">Erreur : ' + error.message + '</span>';
                });
        }

        // Téléchargement
        function downloadLog() {
            window.location.href = `download_log.php?file=${encodeURIComponent(currentFile)}`;
        }

        // Lancement
        fetchLogs(true);
        setInterval(() => fetchLogs(), 3000);
    </script>
</body>
</html>
