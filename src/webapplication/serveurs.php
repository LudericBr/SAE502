<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
require_once("Securlog.php");
$pdo = Connection();
require_once("Securlog.php");
$pdo = Connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_server'])) {
    $nom = $_POST['nom_serveur'] ?? '';
    $ip = $_POST['ip_serveur'] ?? '';
    $protocole = $_POST['protocole'] ?? 'SFTP';
    $chemin_log = $_POST['chemin_log'] ?? '';
    $os = $_POST['os'] ?? 'Linux';

    if (!empty($nom) && !empty($ip)) {
        $resultat = add_server($pdo, $nom, $ip, $protocole, $os, $chemin_log);
        header("Location: serveurs.php?status=" . ($resultat['success'] ? 'success' : 'error'));
        exit();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_update_server'])) {
    $id = intval($_POST['id_serveur'] ?? 0);
    $nom = $_POST['nom_serveur'] ?? '';
    $ip = $_POST['ip_serveur'] ?? '';
    $protocole = $_POST['protocole'] ?? 'SFTP';
    $port = intval($_POST['port'] ?? 22);
    $chemin_log = $_POST['chemin_log'] ?? '';
    $os = $_POST['os'] ?? 'Linux';

    if ($id > 0 && !empty($nom) && !empty($ip)) {
        // Assure-toi que la fonction update_server existe bien dans ton fichier Securlog.php
        if (function_exists('update_server')) {
            update_server($pdo, $id, $nom, $ip, $protocole, $os, $chemin_log);
        }
        header("Location: serveurs.php?status=updated");
        exit();
    }
}   

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $idServeur = intval($_GET['id']);
    delete_server($pdo, $idServeur);
    header("Location: serveurs.php");
    exit();
}

$serveursList = getTousLesServeurs($pdo);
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

    <!-- Sidebar -->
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
                        <?php if (empty($serveursList)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-6 text-center text-gray-400">Aucun serveur enregistré pour le moment.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($serveursList as $serv): ?>
                                <tr class="hover:bg-gray-50">
                                    <!-- Nom du serveur avec icône dynamique -->
                                    <td class="px-6 py-4 font-medium text-gray-900 flex items-center">
                                        <?php
                                        $protocoleNom = $serv['Protocol'] ?? '';
                                        $nomServ = $serv['Nom'] ?? '';
                                        $icon = 'fa-server text-slate-400';

                                        if (stripos($protocoleNom, 'mysql') !== false || stripos($nomServ, 'mysql') !== false) {
                                            $icon = 'fa-database text-purple-500';
                                        } elseif (stripos($protocoleNom, 'apache') !== false || stripos($nomServ, 'apache') !== false) {
                                            $icon = 'fa-globe text-green-500';
                                        } elseif (stripos($protocoleNom, 'sftp') !== false || stripos($nomServ, 'sftp') !== false) {
                                            $icon = 'fa-folder-open text-amber-500';
                                        }
                                        ?>
                                        <i class="fa-solid <?php echo $icon; ?> mr-2"></i>
                                        <?php echo htmlspecialchars($nomServ); ?>
                                    </td>

                                    <!-- IP -->
                                    <td class="px-6 py-4 font-mono text-xs"><?php echo htmlspecialchars($serv['IP']); ?></td>

                                    <!-- Protocole avec badge coloré -->
                                    <td class="px-6 py-4">
                                        <?php
                                        $proto = htmlspecialchars($serv['Protocol'] ?? 'Inconnu');
                                        $badgeClass = 'bg-blue-100 text-blue-800';
                                        if (stripos($proto, 'mysql') !== false) {
                                            $badgeClass = 'bg-purple-100 text-purple-800';
                                        } elseif (stripos($proto, 'apache') !== false) {
                                            $badgeClass = 'bg-green-100 text-green-800';
                                        } elseif (stripos($proto, 'sftp') !== false) {
                                            $badgeClass = 'bg-amber-100 text-amber-800';
                                        }
                                        ?>
                                        <span class="<?php echo $badgeClass; ?> text-xs font-semibold px-2.5 py-0.5 rounded">
                                            <?php echo $proto; ?>
                                        </span>
                                    </td>

                                    <!-- Chemin des logs -->
                                    <td class="px-6 py-4 font-mono text-xs"><?php echo htmlspecialchars($serv['Chemin'] ?? 'Non défini'); ?></td>

                                    <!-- Statut -->
                                    <td class="px-6 py-4">
                                        <?php if (isset($serv['Is_Blocked']) && $serv['Is_Blocked'] == 1): ?>
                                            <span class="flex items-center text-amber-500 text-sm font-medium">
                                                <span class="w-2 h-2 rounded-full bg-amber-500 mr-1.5"></span> Bloqué
                                            </span>
                                        <?php elseif (isset($serv['Is_Compromised']) && $serv['Is_Compromised'] == 1): ?> 
                                            <span class="flex items-center text-red-600 text-sm font-medium">
                                                <span class="w-2 h-2 rounded-full bg-red-500 mr-1.5"></span> Compromis
                                            </span>
                                        <?php else: ?>
                                            <span class="flex items-center text-green-600 text-sm font-medium">
                                                <span class="w-2 h-2 rounded-full bg-green-500 mr-1.5"></span> Connecté
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Actions -->
                                    <td class="px-6 py-4 text-right">
                                        <!-- Bouton Modifier connecté au JS -->
                                        <button type="button" 
                                                onclick="openEditModal(<?php echo $serv['ID']; ?>, '<?php echo htmlspecialchars($serv['Nom'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($serv['IP'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($serv['Protocol'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($serv['Port'] ?? 22, ENT_QUOTES); ?>', '<?php echo htmlspecialchars($serv['Chemin'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($serv['OS'] ?? 'Linux', ENT_QUOTES); ?>')" 
                                                class="text-blue-600 hover:text-blue-900 mr-3" title="Modifier">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <!-- Bouton Supprimer -->
                                        <a href="serveurs.php?action=delete&id=<?php echo $serv['ID']; ?>" onclick="return confirm('Voulez-vous vraiment supprimer ce serveur ?');" class="text-red-600 hover:text-red-900" title="Supprimer">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Ajout de Serveur -->
    <div id="addServerModal" class="fixed inset-0 z-50 hidden bg-gray-900 bg-opacity-50 flex items-center justify-center backdrop-blur-sm transition-opacity">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg overflow-hidden transform transition-all">
            <form action="" method="POST" class="space-y-6">
                <!-- Modal Header -->
                <div class="bg-slate-900 px-6 py-4 flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-white">
                        <i class="fa-solid fa-server mr-2 text-blue-400"></i> Ajouter un serveur distant
                    </h3>
                    <button type="button" onclick="closeModal()" class="text-slate-300 hover:text-white transition">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>

                <!-- Modal Body -->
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
                                <select name="protocole" id="edit_protocole" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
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

                        <!-- Type d'OS -->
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
            </form>
        </div>
    </div>
    
    <!-- Modal edit server -->
    <div id="editServerModal" class="fixed inset-0 z-50 hidden bg-gray-900 bg-opacity-50 flex items-center justify-center backdrop-blur-sm transition-opacity">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg overflow-hidden transform transition-all">
            <form action="" method="POST" class="space-y-6">
                <!-- ID caché indispensable pour cibler le serveur à modifier -->
                <input type="hidden" name="id_serveur" id="edit_id_serveur">

                <!-- Modal Header (Identique au modal d'ajout avec bg-slate-900) -->
                <div class="bg-slate-900 px-6 py-4 flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-white">
                        <i class="fa-solid fa-pen mr-2 text-blue-400"></i> Modifier le serveur
                    </h3>
                    <button type="button" onclick="closeEditModal()" class="text-slate-300 hover:text-white transition">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-4">
                    <!-- Nom du serveur -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom du serveur <span class="text-red-500">*</span></label>
                        <input type="text" name="nom_serveur" id="edit_nom_serveur" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Adresse IP / Hôte -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Adresse IP / Hôte <span class="text-red-500">*</span></label>
                        <input type="text" name="ip_serveur" id="edit_ip_serveur" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Protocole et Port -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Protocole</label>
                            <select name="protocole" id="edit_protocole" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="Apache">Apache</option>
                                <option value="MySQL">Mysql</option>
                                <option value="SFTP">SFTP</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Port</label>
                            <input type="number" name="port" id="edit_port" value="22" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <!-- Chemin du log -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Chemin absolu vers le fichier de log</label>
                        <input type="text" name="chemin_log" id="edit_chemin_log" placeholder="/var/log/apache2/access.log" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono text-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Type d'OS -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type d'OS</label>
                        <select name="os" id="edit_os" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="Linux">Linux (Ubuntu / Debian)</option>
                            <option value="Alpine">Alpine</option>
                            <option value="Rocky">Rocky</option>
                            <option value="CentOS">CentOS / RHEL</option>
                            <option value="Windows">Windows Server</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-end space-x-3">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Annuler</button>
                    <button type="submit" name="submit_update_server" class="px-4 py-2 bg-blue-600 rounded-lg text-sm font-medium text-white hover:bg-blue-700 transition">Enregistrer les modifications</button>
                </div>
            </form>
        </div>
    </div>
    <!-- Script Modal -->
    <script>
        // --- Gestion de la modale d'AJOUT ---
        const addModal = document.getElementById('addServerModal');
        
        function openModal() {
            addModal.classList.remove('hidden');
        }
        
        function closeModal() {
            addModal.classList.add('hidden');
        }
        
        addModal.addEventListener('click', function(event) {
            if (event.target === addModal) {
                closeModal();
            }
        });

        // --- Gestion de la modale de MODIFICATION ---
        const editModal = document.getElementById('editServerModal');

        function openEditModal(id, nom, ip, protocole, port, chemin, os) {
                document.getElementById('edit_id_serveur').value = id;
                document.getElementById('edit_nom_serveur').value = nom;
                document.getElementById('edit_ip_serveur').value = ip;
                document.getElementById('edit_protocole').value = protocole;
                document.getElementById('edit_port').value = port;
                document.getElementById('edit_chemin_log').value = chemin;
                document.getElementById('edit_os').value = os;

                editModal.classList.remove('hidden');
            }

        function closeEditModal() {
            editModal.classList.add('hidden');
        }

        editModal.addEventListener('click', function(event) {
            if (event.target === editModal) {
                closeEditModal();
            }
        });
    </script>
</body>
</html>