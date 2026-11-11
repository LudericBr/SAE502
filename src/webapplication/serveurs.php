<?php
require_once("Securlog.php"); // Contient votre fonction Connection() et add_server()

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_server'])) {
    $pdo = Connection();

    $nom = $_POST['nom_serveur'] ?? '';
    $ip = $_POST['ip_serveur'] ?? '';
    $protocole = $_POST['protocole'] ?? 'SFTP';
    $chemin_log = $_POST['chemin_log'] ?? '';
    $os = $_POST['os'] ?? 'Linux';

    if (!empty($nom) && !empty($ip)) {
        $resultat = add_server($pdo, $nom, $ip, $protocole, $os, $chemin_log); 
        
        // Redirection vers la page des serveurs avec un message
        header("Location: serveurs.php?status=" . ($resultat['success'] ? 'success' : 'error'));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serveurs - Analyse Logs SAE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-gray-800">

    <aside class="w-64 bg-slate-900 text-white flex flex-col hidden md:flex">
        <div class="h-16 flex items-center px-6 border-b border-slate-700">
            <i class="fa-solid fa-shield-halved text-blue-400 text-xl mr-3"></i>
            <span class="text-lg font-bold tracking-wider">SecurLog Admin</span>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="tableau_de_bord.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition-colors">
                <i class="fa-solid fa-file-lines w-6"></i>
                <span class="font-medium">Tableau de bord</span>
            </a>
            <a href="serveurs.php" class="flex items-center px-4 py-3 bg-blue-600 text-white rounded-lg">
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
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 shadow-sm z-10">
            <div class="flex items-center">
                <h1 class="text-xl font-semibold text-gray-800">Configuration des Serveurs Distants</h1>
            </div>
        </header>

        <!-- Content Area -->
        <div class="flex-1 overflow-y-auto p-4 md:p-6">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-lg font-medium text-gray-800">Serveurs monitorés</h2>
                    <p class="text-sm text-gray-500">Gérez les serveurs à partir desquels les fichiers de logs sont récupérés.</p>
                </div>
                <button onclick="openModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 transition shadow-sm flex items-center">
                    <i class="fa-solid fa-plus mr-2"></i> Ajouter un serveur
                </button>
            </div>

            <!-- Table Serveurs -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th scope="col" class="px-6 py-4">Nom du Serveur</th>
                            <th scope="col" class="px-6 py-4">IP / Hôte</th>
                            <th scope="col" class="px-6 py-4">Protocole</th>
                            <th scope="col" class="px-6 py-4">Chemin des Logs</th>
                            <th scope="col" class="px-6 py-4">Statut</th>
                            <th scope="col" class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <!-- Exemple 1 -->
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium text-gray-900 flex items-center"><i class="fa-solid fa-server text-slate-400 mr-2"></i> Web-Prod-01/td>
                            <td class="px-6 py-4 font-mono text-xs">192.168.1.10</td>
                            <td class="px-6 py-4"><span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded">SFTP</span></td>
                            <td class="px-6 py-4 font-mono text-xs">/var/log/apache2/access.log</td>
                            <td class="px-6 py-4"><span class="flex items-center text-green-600 text-sm font-medium"><span class="w-2 h-2 rounded-full bg-green-500 mr-1.5"></span> Connecté</span></td>
                            <td class="px-6 py-4 text-right">
                                <button class="text-blue-600 hover:text-blue-900 mr-3"><i class="fa-solid fa-pen"></i></button>
                                <button class="text-red-600 hover:text-red-900"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                        <!-- Exemple 2 -->
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium text-gray-900 flex items-center"><i class="fa-solid fa-database text-slate-400 mr-2"></i> DB-Main-01</td>
                            <td class="px-6 py-4 font-mono text-xs">10.0.0.50</td>
                            <td class="px-6 py-4"><span class="bg-purple-100 text-purple-800 text-xs font-semibold px-2.5 py-0.5 rounded">SSH</span></td>
                            <td class="px-6 py-4 font-mono text-xs">/var/log/mysql/error.log</td>
                            <td class="px-6 py-4"><span class="flex items-center text-red-600 text-sm font-medium"><span class="w-2 h-2 rounded-full bg-red-500 mr-1.5"></span> Échec Auth</span></td>
                            <td class="px-6 py-4 text-right">
                                <button class="text-blue-600 hover:text-blue-900 mr-3"><i class="fa-solid fa-pen"></i></button>
                                <button class="text-red-600 hover:text-red-900"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

<div id="addServerModal" class="fixed inset-0 z-50 hidden bg-gray-900 bg-opacity-50 flex items-center justify-center backdrop-blur-sm transition-opacity">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg overflow-hidden transform transition-all">
            
            <!-- Le formulaire englobe l'en-tête, le corps et le footer pour que tout soit soumis ensemble -->
            <form action="" method="POST" class="space-y-6">
                
                <!-- Modal Header -->
                <div class="bg-slate-900 px-6 py-4 flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-white"><i class="fa-solid fa-server mr-2 text-blue-400"></i> Ajouter un serveur distant</h3>
                    <button type="button" onclick="closeModal()" class="text-slate-300 hover:text-white transition"><i class="fa-solid fa-xmark text-xl"></i></button>
                </div>
                
                <!-- Modal Body (Formulaire) -->
                <div class="p-6">
                    <div class="space-y-4">
                        <!-- Nom et IP -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Nom du serveur</label>
                                <input type="text" name="nom_serveur" required placeholder="ex: Web-Prod-02" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Adresse IP / Hôte</label>
                                <input type="text" name="ip_serveur" required placeholder="192.168.x.x" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <!-- Protocole et Port -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Protocole</label>
                                <select name="protocole" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="Apache">Apache</option>
                                    <option value="MySQL">Mysql</option>
                                    <option value="SFTP">SFTP</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Port</label>
                                <input type="number" name="port" value="22" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>

                        <!-- Chemin du log -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Chemin absolu vers le fichier de log</label>
                            <input type="text" name="chemin_log" placeholder="/var/log/apache2/access.log" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono text-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <!-- Type d'OS (Inséré exactement à l'emplacement de <here>) -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Type d'OS</label>
                            <select name="os" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="Linux">Linux (Ubuntu / Debian)</option>
                                <option value="Alpine">Alpine</option>
                                <option value="Rocky">Rocky</option>
                                <option value="CentOS">CentOS / RHEL</option>
                                <option value="Windows">Windows Server</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-end space-x-3">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Annuler</button>
                    <button type="submit" name="submit_server" class="px-4 py-2 bg-blue-600 rounded-lg text-sm font-medium text-white hover:bg-blue-700 transition">Enregistrer le serveur</button>
                </div>
        </div>
    </div>

    <script>
        // Fonctions pour gérer la modale
        const modal = document.getElementById('addServerModal');
        
        function openModal() {
            modal.classList.remove('hidden');
        }
        
        function closeModal() {
            modal.classList.add('hidden');
        }

        // Fermer la modale si on clique à l'extérieur
        modal.addEventListener('click', function(event) {
            if (event.target === modal) {
                closeModal();
            }
        });
    </script>
</body>
</html>
