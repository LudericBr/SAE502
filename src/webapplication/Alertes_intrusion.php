<?php
// Alertes_intrusion.php : état du parc (sain / compromis / bloqué), isolement et déblocage.
// Un serveur passe "compromis" quand son compteur de logs critiques atteint Seuil_Blocage
// (voir traiterLogCritique() dans includes/alertes.php).
require_once 'Securlog.php';
requireLogin();
$pdo = Connection();

// Bloquer / débloquer : POST + CSRF (avant : simple lien GET, déclenchable par un lien piégé)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_serveur'] ?? 0);
    $action = $_POST['action'] ?? '';
    if (!verifierCsrf() || $id <= 0) {
        flash(['success' => false, 'message' => 'Requête invalide ou formulaire expiré.']);
    } elseif ($action === 'bloquer') {
        flash(['success' => bloquerServeur($pdo, $id), 'message' => 'Serveur isolé (bloqué).']);
    } elseif ($action === 'debloquer') {
        flash(['success' => debloquerServeur($pdo, $id), 'message' => 'Serveur débloqué, compteur remis à zéro.']);
    }
    header('Location: Alertes_intrusion.php');
    exit();
}

$serveurs = getTousLesServeurs($pdo);
$stats    = countStats($pdo);
$ind      = getIndicateursMenaces($pdo);
$attaque  = getStats($pdo, 'ATTAQUE'); // valeurs saisies dans DashboardStats (lecture seule)
$niveau   = niveauMenace((int)$ind['alertes_1h']);

pageEntete('Alertes Intrusion');
pageSidebar('Alertes_intrusion.php');
?>
    <main class="flex-1 flex flex-col h-screen overflow-hidden">
        <?php pageTitre('Surveillance et Menaces',
            '<span class="flex items-center px-3 py-1 rounded-full text-sm font-bold border ' . e($niveau['classe']) . '" title="' . (int)$ind['alertes_1h'] . ' alerte(s) sur la dernière heure">
                <span class="animate-ping w-2 h-2 rounded-full mr-2 ' . e($niveau['ping']) . '"></span>' . e($niveau['niveau']) . '</span>'); ?>

        <div class="flex-1 overflow-y-auto p-4 md:p-6 space-y-8">
            <?php pageFlash(flash()); ?>

            <!-- Indicateurs : DashboardStats (ATTAQUE) + état des serveurs + dernière détection -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <?php
                $cartes = [
                    // DashboardStats : Type_Stat = 'ATTAQUE'
                    ['fa-skull', 'bg-red-100 text-red-600', 'Attaques bloquées (24h)', number_format((int)($attaque['Attaques_Bloquees_24h'] ?? 0), 0, ',', ' ')],
                    ['fa-ban', 'bg-orange-100 text-orange-600', 'IP bannies', number_format((int)($attaque['IP_Bannies'] ?? 0), 0, ',', ' ')],
                    // Table Server / CriticalLogs
                    ['fa-triangle-exclamation', 'bg-rose-100 text-rose-600', 'Serveurs compromis / bloqués', (int)$stats['total_compromis'] . ' / ' . (int)$stats['total_bloques']],
                    ['fa-clock', 'bg-blue-100 text-blue-600', 'Dernière détection', $ind['derniere'] ? date('d/m H:i', strtotime($ind['derniere'])) : 'Aucune'],
                ];
                foreach ($cartes as [$icone, $couleur, $libelle, $valeur]): ?>
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 flex items-center">
                    <div class="w-12 h-12 rounded-full <?= $couleur ?> flex items-center justify-center text-xl mr-4"><i class="fa-solid <?= $icone ?>"></i></div>
                    <div>
                        <p class="text-sm text-gray-500 font-medium"><?= e($libelle) ?></p>
                        <p class="text-2xl font-bold text-gray-800"><?= e($valeur) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- État du parc -->
            <section class="pb-10">
                <h2 class="text-lg font-bold text-gray-800">État du Parc Serveurs</h2>
                <p class="text-sm text-gray-500 mb-4">Compteur de logs critiques / seuil de compromission par serveur.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($serveurs as $s):
                    $bloque = (int)$s['Is_Blocked'] === 1;
                    $compromis = (int)$s['Is_Compromised'] === 1;
                    $seuil = (int)($s['Seuil_Blocage'] ?: SEUIL_BLOCAGE_DEFAUT);
                    if ($compromis) {
                        [$bordure, $badge, $etat, $point] = ['border-2 border-red-600', 'bg-red-50 text-red-900 border-red-200', 'Compromission critique', 'bg-red-600'];
                    } elseif ($bloque) {
                        [$bordure, $badge, $etat, $point] = ['border-2 border-amber-400', 'bg-amber-50 text-amber-900 border-amber-200', 'Serveur bloqué', 'bg-amber-500'];
                    } else {
                        [$bordure, $badge, $etat, $point] = ['border border-green-200', 'bg-green-50 text-green-800 border-green-100', 'État sain', 'bg-green-500'];
                    }
                ?>
                    <div class="bg-white rounded-xl shadow-sm <?= $bordure ?> p-5">
                        <h3 class="text-lg font-bold text-gray-900 mb-1"><i class="fa-solid fa-server text-gray-400 mr-2"></i><?= e($s['Nom']) ?></h3>
                        <p class="text-xs font-mono text-gray-500 mb-4"><?= e($s['IP']) ?></p>

                        <div class="<?= $badge ?> text-sm p-3 rounded border">
                            <p class="font-semibold flex items-center"><span class="w-2 h-2 rounded-full <?= $point ?> mr-2"></span><?= e($etat) ?></p>
                            <p class="text-xs mt-1">Protocole : <?= e($s['Protocol']) ?> — Logs critiques : <?= (int)$s['Compteur'] ?> / <?= $seuil ?></p>
                        </div>

                        <div class="mt-4 space-y-2">
                            <?php if ($compromis): ?>
                                <button type="button" class="btn-incident w-full bg-red-600 hover:bg-red-700 text-white py-2 rounded text-sm font-bold"
                                        data-id="<?= (int)$s['ID'] ?>" data-nom="<?= e($s['Nom']) ?>" data-bloque="<?= $bloque ? 1 : 0 ?>">
                                    <i class="fa-solid fa-magnifying-glass mr-1"></i> Voir les détails de l'incident
                                </button>
                            <?php endif; ?>
                            <?php if ($bloque): ?>
                                <form method="POST" data-confirm="Débloquer <?= e($s['Nom']) ?> ? Son compteur sera remis à zéro.">
                                    <?= csrfChamp() ?>
                                    <input type="hidden" name="action" value="debloquer">
                                    <input type="hidden" name="id_serveur" value="<?= (int)$s['ID'] ?>">
                                    <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-white py-2 rounded text-sm font-bold">
                                        <i class="fa-solid fa-unlock mr-1"></i> Débloquer le serveur
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- Modal timeline d'incident : remplie par assets/js/alertes.js avec les CriticalLogs du serveur -->
    <div id="incident-modal" class="modal fixed inset-0 z-50 hidden bg-gray-900/60 flex items-center justify-center backdrop-blur-sm p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="bg-slate-900 px-6 py-4 flex justify-between items-center shrink-0">
                <h3 class="text-lg font-semibold text-white"><i class="fa-solid fa-timeline mr-2 text-blue-400"></i>Chronologie d'investigation : <span id="incident-nom"></span></h3>
                <button type="button" data-fermer-modal class="text-slate-300 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <div class="p-6 overflow-y-auto bg-gray-50 scroll-fin">
                <div id="incident-timeline" class="relative border-l-2 border-gray-300 ml-3 md:ml-6 space-y-6"></div>
            </div>
            <div class="bg-white px-6 py-4 border-t border-gray-200 flex justify-end space-x-3 shrink-0">
                <button type="button" data-fermer-modal class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Fermer</button>
                <form method="POST" id="form-isoler" data-confirm="Isoler (bloquer) ce serveur ?">
                    <?= csrfChamp() ?>
                    <input type="hidden" name="action" value="bloquer">
                    <input type="hidden" name="id_serveur" id="isoler-id" value="0">
                    <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium"><i class="fa-solid fa-ban mr-1"></i> Isoler le serveur</button>
                </form>
            </div>
        </div>
    </div>
<?php pagePied(['assets/js/alertes.js']); ?>
