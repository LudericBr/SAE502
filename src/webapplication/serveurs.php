<?php
// serveurs.php : liste, ajout, modification et suppression des serveurs surveillés.
// Toutes les modifications passent en POST + jeton CSRF, puis redirection (Post/Redirect/Get).
require_once 'Securlog.php';
requireLogin();
$pdo = Connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrf()) {
        flash(['success' => false, 'message' => 'Formulaire expiré, veuillez réessayer.']);
    } elseif (($_POST['action'] ?? '') === 'supprimer') {
        flash(supprimerServeur($pdo, (int)($_POST['id_serveur'] ?? 0)));
    } elseif (($_POST['action'] ?? '') === 'enregistrer') {
        // id_serveur = 0 -> ajout, sinon modification (même formulaire)
        flash(enregistrerServeur(
            $pdo,
            (int)($_POST['id_serveur'] ?? 0),
            trim((string)($_POST['nom_serveur'] ?? '')),
            trim((string)($_POST['ip_serveur'] ?? '')),
            (string)($_POST['protocole'] ?? ''),
            (string)($_POST['os'] ?? ''),
            trim((string)($_POST['chemin_log'] ?? ''))
        ));
    }
    header('Location: serveurs.php');
    exit();
}

$serveurs = getTousLesServeurs($pdo);

pageEntete('Serveurs');
pageSidebar('serveurs.php');
?>
    <main class="flex-1 flex flex-col h-screen overflow-hidden">
        <?php pageTitre('Configuration des Serveurs Distants'); ?>

        <div class="flex-1 overflow-y-auto p-4 md:p-6">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-lg font-medium text-gray-800">Serveurs monitorés</h2>
                    <p class="text-sm text-gray-500">Logs reçus par rsyslog (UDP 514) dans <?= e(LOG_DIR_DEFAUT) ?>&lt;nom-serv&gt;.log</p>
                </div>
                <button type="button" id="btn-ajouter" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 shadow-sm flex items-center">
                    <i class="fa-solid fa-plus mr-2"></i> Ajouter un serveur
                </button>
            </div>

            <?php pageFlash(flash()); ?>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-4">Nom du serveur</th>
                            <th class="px-6 py-4">IP</th>
                            <th class="px-6 py-4">Protocole</th>
                            <th class="px-6 py-4">Fichier de log</th>
                            <th class="px-6 py-4">Statut</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                    <?php if (!$serveurs): ?>
                        <tr><td colspan="6" class="px-6 py-6 text-center text-gray-400">Aucun serveur enregistré pour le moment.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($serveurs as $s):
                        $type = typeServeur($s['Nom'], $s['Protocol'] ?? '');
                        $logOk = !empty($s['Chemin']) && cheminLogAutorise($s['Chemin']) && is_readable($s['Chemin']);
                    ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">
                                <i class="fa-solid <?= e($type['icon']) ?> mr-2"></i><?= e($s['Nom']) ?>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs"><?= e($s['IP']) ?></td>
                            <td class="px-6 py-4">
                                <span class="<?= e($type['badge']) ?> text-xs font-semibold px-2.5 py-0.5 rounded"><?= e($s['Protocol'] ?: 'Inconnu') ?></span>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs">
                                <?php if (empty($s['Chemin'])): ?>
                                    <span class="text-gray-400">Non défini</span>
                                <?php else: ?>
                                    <!-- Indique si Apache (www-data) arrive à lire le fichier sur cette machine -->
                                    <i class="fa-solid <?= $logOk ? 'fa-circle-check text-green-500' : 'fa-circle-exclamation text-amber-500' ?> mr-1"
                                       title="<?= $logOk ? 'Fichier lisible' : 'Fichier absent ou non lisible en local (droits ?) : lecture via api_logs.php' ?>"></i>
                                    <?= e($s['Chemin']) ?>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($s['Is_Blocked'] == 1): ?>
                                    <span class="text-amber-500 font-medium"><span class="inline-block w-2 h-2 rounded-full bg-amber-500 mr-1.5"></span>Bloqué</span>
                                <?php elseif ($s['Is_Compromised'] == 1): ?>
                                    <span class="text-red-600 font-medium"><span class="inline-block w-2 h-2 rounded-full bg-red-500 mr-1.5"></span>Compromis</span>
                                <?php else: ?>
                                    <span class="text-green-600 font-medium"><span class="inline-block w-2 h-2 rounded-full bg-green-500 mr-1.5"></span>Sain</span>
                                <?php endif; ?>
                                <span class="text-xs text-gray-400 ml-1"><?= (int)$s['Compteur'] ?>/<?= (int)($s['Seuil_Blocage'] ?: SEUIL_BLOCAGE_DEFAUT) ?></span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <!-- Valeurs passées en data-* (échappées) : jamais injectées dans du JS -->
                                <button type="button" class="btn-modifier text-blue-600 hover:text-blue-900 mr-3" title="Modifier"
                                        data-id="<?= (int)$s['ID'] ?>" data-nom="<?= e($s['Nom']) ?>" data-ip="<?= e($s['IP']) ?>"
                                        data-protocole="<?= e($s['Protocol']) ?>" data-os="<?= e($s['Type_OS']) ?>" data-chemin="<?= e($s['Chemin'] ?? '') ?>">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form method="POST" class="inline" data-confirm="Supprimer <?= e($s['Nom']) ?> ainsi que ses alertes et logs critiques ?">
                                    <?= csrfChamp() ?>
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id_serveur" value="<?= (int)$s['ID'] ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal unique ajout / modification (rempli par assets/js/serveurs.js) -->
    <div id="server-modal" class="modal fixed inset-0 z-50 hidden bg-gray-900/50 flex items-center justify-center backdrop-blur-sm p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg overflow-hidden">
            <form method="POST">
                <?= csrfChamp() ?>
                <input type="hidden" name="action" value="enregistrer">
                <input type="hidden" name="id_serveur" id="srv-id" value="0">

                <div class="bg-slate-900 px-6 py-4 flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-white">
                        <i id="srv-icone" class="fa-solid fa-server mr-2 text-blue-400"></i><span id="srv-titre">Ajouter un serveur distant</span>
                    </h3>
                    <button type="button" data-fermer-modal class="text-slate-300 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="srv-nom" class="block text-sm font-medium text-gray-700 mb-1">Nom du serveur <span class="text-red-500">*</span></label>
                            <!-- Même règle que validerServeur() côté PHP (le contrôle HTML n'est qu'un confort) -->
                            <input type="text" name="nom_serveur" id="srv-nom" required maxlength="64" pattern="[A-Za-z0-9._\-]+"
                                   title="Lettres, chiffres, . _ - uniquement" placeholder="ex: apache-prod"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="srv-ip" class="block text-sm font-medium text-gray-700 mb-1">Adresse IP <span class="text-red-500">*</span></label>
                            <input type="text" name="ip_serveur" id="srv-ip" required placeholder="192.168.56.2"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="srv-protocole" class="block text-sm font-medium text-gray-700 mb-1">Protocole</label>
                            <select name="protocole" id="srv-protocole" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <?php foreach (PROTOCOLES as $p): ?>
                                    <option value="<?= e($p) ?>"><?= e($p) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="srv-os" class="block text-sm font-medium text-gray-700 mb-1">Type d'OS</label>
                            <select name="os" id="srv-os" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <?php foreach (TYPES_OS as $val => $libelle): ?>
                                    <option value="<?= e($val) ?>"><?= e($libelle) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="srv-chemin" class="block text-sm font-medium text-gray-700 mb-1">Fichier de log (reçu par rsyslog)</label>
                        <input type="text" name="chemin_log" id="srv-chemin" data-dossier="<?= e(LOG_DIR_DEFAUT) ?>"
                               placeholder="<?= e(LOG_DIR_DEFAUT) ?>apache-prod.log"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono text-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-400 mt-1">Fichier .log sous <?= e(implode(', ', LOG_BASE_DIRS)) ?> — proposé automatiquement à partir du nom.</p>
                    </div>
                </div>

                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-end space-x-3">
                    <button type="button" data-fermer-modal class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Annuler</button>
                    <button type="submit" id="srv-submit" class="px-4 py-2 bg-blue-600 rounded-lg text-sm font-medium text-white hover:bg-blue-700">Enregistrer le serveur</button>
                </div>
            </form>
        </div>
    </div>
<?php pagePied(['assets/js/serveurs.js']); ?>
