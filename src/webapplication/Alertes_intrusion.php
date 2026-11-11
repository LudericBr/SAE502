<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alertes Intrusion - SecurLog</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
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
            <a href="tableau_de_bord.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition-colors">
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
            <a href="Alertes_intrusion.php" class="flex items-center px-4 py-3 bg-red-600 text-white rounded-lg">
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
                <h1 class="text-xl font-semibold text-gray-800">Surveillance et Menaces</h1>
            </div>
            <div class="flex items-center space-x-4">
                <span class="flex items-center px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-bold border border-red-200">
                    <span class="animate-ping w-2 h-2 rounded-full bg-red-600 mr-2"></span> DEFCON 3
                </span>
            </div>
        </header>

        <!-- Content Area (Scrollable) -->
        <div class="flex-1 overflow-y-auto p-4 md:p-6 space-y-8">
            
            <!-- Indicateurs Globaux -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 flex items-center">
                    <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center text-red-600 text-xl mr-4"><i class="fa-solid fa-skull"></i></div>
                    <div>
                        <p class="text-sm text-gray-500 font-medium">Attaques bloquées (24h)</p>
                        <p class="text-2xl font-bold text-gray-800">1,248</p>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 flex items-center">
                    <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 text-xl mr-4"><i class="fa-solid fa-ban"></i></div>
                    <div>
                        <p class="text-sm text-gray-500 font-medium">IP Bannies</p>
                        <p class="text-2xl font-bold text-gray-800">42</p>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 flex items-center">
                    <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 text-xl mr-4"><i class="fa-solid fa-shield-virus"></i></div>
                    <div>
                        <p class="text-sm text-gray-500 font-medium">Dernière mise à jour règles</p>
                        <p class="text-xl font-bold text-gray-800">Il y a 2h</p>
                    </div>
                </div>
            </div>

            <!-- Matrice Radar (Vue Principale) -->
            <section class="pb-10">
                <div class="mb-4 flex justify-between items-end">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">État du Parc Serveurs</h2>
                        <p class="text-sm text-gray-500">Supervision globale en temps réel des actifs réseau.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    
                    <!-- Serveur Sain -->
                    <div class="bg-white rounded-xl shadow-sm border border-green-200 p-5 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-16 h-16 bg-green-50 rounded-bl-full flex items-start justify-end p-3">
                            <i class="fa-solid fa-shield-check text-green-500 text-xl"></i>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-1"><i class="fa-solid fa-server text-gray-400 mr-2"></i> Web-Front-02</h3>
                        <p class="text-xs font-mono text-gray-500 mb-4">192.168.1.11</p>
                        <div class="bg-green-50 text-green-800 text-sm p-3 rounded border border-green-100">
                            <p class="font-semibold flex items-center"><span class="w-2 h-2 rounded-full bg-green-500 mr-2"></span> État Sain</p>
                            <p class="text-xs mt-1">Aucune activité suspecte détectée depuis 48h.</p>
                        </div>
                    </div>

                    <!-- Serveur Attaqué -->
                    <div class="bg-white rounded-xl shadow-md border-2 border-red-500 p-5 relative overflow-hidden animate-[pulse_3s_ease-in-out_infinite]">
                        <div class="absolute top-0 right-0 w-16 h-16 bg-red-100 rounded-bl-full flex items-start justify-end p-3">
                            <i class="fa-solid fa-triangle-exclamation text-red-600 text-xl"></i>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-1"><i class="fa-solid fa-server text-gray-400 mr-2"></i> Web-Prod-01</h3>
                        <p class="text-xs font-mono text-gray-500 mb-4">192.168.1.10</p>
                        <div class="bg-red-50 text-red-900 text-sm p-3 rounded border border-red-200">
                            <p class="font-bold flex items-center"><i class="fa-solid fa-fire text-red-600 mr-2"></i> Compromission en cours</p>
                            <p class="text-xs mt-1">RCE détectée. Connexion active avec 85.14.22.109.</p>
                        </div>
                        <!-- Bouton d'ouverture de la pop-up -->
                        <button onclick="openIncidentModal()" class="w-full mt-4 bg-red-600 hover:bg-red-700 text-white py-2 rounded text-sm font-bold transition shadow-sm">
                            <i class="fa-solid fa-magnifying-glass mr-1"></i> Voir les détails de l'incident
                        </button>
                    </div>

                    <!-- Serveur Sous Scan -->
                    <div class="bg-white rounded-xl shadow-sm border border-orange-300 p-5 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-16 h-16 bg-orange-50 rounded-bl-full flex items-start justify-end p-3">
                            <i class="fa-solid fa-radar text-orange-500 text-xl"></i>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-1"><i class="fa-solid fa-database text-gray-400 mr-2"></i> DB-Main-01</h3>
                        <p class="text-xs font-mono text-gray-500 mb-4">10.0.0.50</p>
                        <div class="bg-orange-50 text-orange-900 text-sm p-3 rounded border border-orange-200">
                            <p class="font-semibold flex items-center"><span class="w-2 h-2 rounded-full bg-orange-500 mr-2"></span> Trafic Anormal</p>
                            <p class="text-xs mt-1">Pic de requêtes d'authentification (Brute Force ciblé).</p>
                        </div>
                    </div>

                </div>
            </section>
        </div>
    </main>

    <!-- Modal Détails de l'Incident (Timeline) -->
    <div id="incidentModal" class="fixed inset-0 z-50 hidden bg-gray-900 bg-opacity-60 flex items-center justify-center backdrop-blur-sm transition-opacity p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl overflow-hidden transform transition-all max-h-[90vh] flex flex-col">
            
            <!-- Modal Header -->
            <div class="bg-slate-900 px-6 py-4 flex justify-between items-center shrink-0">
                <h3 class="text-lg font-semibold text-white flex items-center">
                    <i class="fa-solid fa-timeline mr-2 text-blue-400"></i> Chronologie d'Investigation : Web-Prod-01
                </h3>
                <button onclick="closeIncidentModal()" class="text-slate-300 hover:text-white transition"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            
            <!-- Modal Body (Timeline) -->
            <div class="p-6 overflow-y-auto bg-gray-50">
                <div class="relative border-l-2 border-gray-300 ml-3 md:ml-6 space-y-8">
                    
                    <!-- Event 1 -->
                    <div class="relative pl-8 md:pl-10">
                        <div class="absolute w-6 h-6 bg-yellow-400 rounded-full flex items-center justify-center -left-[13px] top-1 border-4 border-gray-50 shadow">
                            <i class="fa-solid fa-eye text-white text-[10px]"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 font-mono mb-1">10:05:12 - Source: 85.14.22.109</p>
                            <h3 class="text-md font-bold text-gray-800">Scan de vulnérabilité détecté (DirBuster)</h3>
                            <p class="text-sm text-gray-600 mt-1 bg-white p-2 rounded border border-gray-200 font-mono text-xs shadow-sm">
                                GET /wp-admin <br> GET /.git/config <br> GET /phpmyadmin
                            </p>
                        </div>
                    </div>

                    <!-- Event 2 -->
                    <div class="relative pl-8 md:pl-10">
                        <div class="absolute w-6 h-6 bg-orange-500 rounded-full flex items-center justify-center -left-[13px] top-1 border-4 border-gray-50 shadow">
                            <i class="fa-solid fa-key text-white text-[10px]"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 font-mono mb-1">10:12:45 - Source: 85.14.22.109</p>
                            <h3 class="text-md font-bold text-gray-800">Tentative de contournement d'authentification</h3>
                            <p class="text-sm text-gray-600 mt-1 bg-white p-2 rounded border border-gray-200 font-mono text-xs shadow-sm">
                                POST /login - Payload: ' OR '1'='1
                            </p>
                        </div>
                    </div>

                    <!-- Event 3 (Critique) -->
                    <div class="relative pl-8 md:pl-10">
                        <div class="absolute w-8 h-8 bg-red-600 rounded-full flex items-center justify-center -left-[17px] -top-1 border-4 border-red-200 shadow animate-pulse">
                            <i class="fa-solid fa-bomb text-white text-[12px]"></i>
                        </div>
                        <div class="bg-red-50 p-4 rounded-lg border border-red-200 shadow-sm">
                            <p class="text-xs text-red-600 font-mono font-bold mb-1">10:14:22 - ALERTE SYSTÈME</p>
                            <h3 class="text-md font-bold text-red-900">Exécution de commande réussie sur Web-Prod-01</h3>
                            <p class="text-sm text-red-700 mt-2 font-mono text-xs bg-white p-2 rounded border border-red-100">
                                GET /api/exec?cmd=whoami -> Status: 200 OK (Response: root)
                            </p>
                        </div>
                    </div>

                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="bg-white px-6 py-4 border-t border-gray-200 flex justify-end space-x-3 shrink-0">
                <button onclick="closeIncidentModal()" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Fermer</button>
                <button class="px-4 py-2 bg-red-600 rounded-lg text-sm font-medium text-white hover:bg-red-700 transition shadow-sm"><i class="fa-solid fa-ban mr-1"></i> Isoler le serveur</button>
            </div>
        </div>
    </div>

    <!-- Scripts pour la pop-up -->
    <script>
        const incidentModal = document.getElementById('incidentModal');
        
        function openIncidentModal() {
            incidentModal.classList.remove('hidden');
        }
        
        function closeIncidentModal() {
            incidentModal.classList.add('hidden');
        }

        // Fermer la modale en cliquant en dehors de la boîte
        incidentModal.addEventListener('click', function(event) {
            if (event.target === incidentModal) {
                closeIncidentModal();
            }
        });
    </script>
</body>
</html>
