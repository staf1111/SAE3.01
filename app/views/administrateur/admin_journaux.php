<?php
$filtres        = $filtres ?? [];
$filtreActif    = $filtreActif ?? 'tout';
$journauxPage   = $journauxPage ?? [];
$page           = $page ?? 1;
$nbPages        = $nbPages ?? 1;
$total          = $total ?? 0;
$debut          = $debut ?? 0;
$recherche      = $recherche ?? '';
$role           = $role ?? '';
$rolesPossibles = $rolesPossibles ?? [];

$lienBase = BASE_URL . '/index.php?page=admin-journaux'
    . '&q=' . urlencode($recherche)
    . '&role=' . urlencode($role);
$lienPagination = $lienBase . '&filtre=' . urlencode($filtreActif) . '&p=';

$classesEtat = [
    'terminée' => 'succes',
    'en cours' => 'info',
    'échec'    => 'alerte',
];
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/administrateur_css/journaux.css">

<div class="entete-journaux">
    <div class="titre-bloc">
        <h1 class="titre-journaux">Journaux d'activité</h1>
    </div>
</div>

<form method="get" action="<?= BASE_URL ?>/index.php" class="barre-filtres">
    <input type="hidden" name="page" value="admin-journaux">
    <input type="hidden" name="filtre" value="<?= htmlspecialchars($filtreActif) ?>">

    <div class="recherche">
        <img src="<?= BASE_URL ?>/images/chercher.png" alt="" class="icone-recherche">
        <label for="q" class="visuellement-cache">Rechercher</label>
        <input type="text" id="q" name="q" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher un utilisateur, un e-mail, une IP…">
    </div>

    <label for="role" class="visuellement-cache">Rôle</label>
    <select id="role" name="role" class="filtre-role">
        <option value="">Tous les rôles</option>
        <?php foreach ($rolesPossibles as $r): ?>
            <option value="<?= htmlspecialchars($r) ?>" <?= $r === $role ? 'selected' : '' ?>><?= htmlspecialchars($r) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="page-btn actif">Filtrer</button>
    <a href="<?= BASE_URL ?>/index.php?page=admin-journaux" class="page-btn">Réinitialiser</a>
</form>

<div class="filtres">
    <?php foreach ($filtres as $cle => $filtre): ?>
        <a href="<?= $lienBase ?>&filtre=<?= urlencode($cle) ?>"
            class="filtre <?= $cle === $filtreActif ? 'actif' : '' ?>">
            <?= htmlspecialchars($filtre['label']) ?> (<?= number_format($filtre['nombre'], 0, ',', ' ') ?>)
        </a>
    <?php endforeach; ?>
</div>

<div class="panneau-journaux">
    <h2 class="titre-tableau"><?= number_format($total, 0, ',', ' ') ?> entrée(s)</h2>

    <table class="tableau-journaux">
        <thead>
            <tr>
                <th>Date</th>
                <th>Utilisateur</th>
                <th>Détail</th>
                <th>Adresse IP</th>
                <th>Session</th>
                <th>État</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($journauxPage)): ?>
                <tr>
                    <td colspan="6">Aucune entrée pour ces critères.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($journauxPage as $ligne): ?>
                <tr>
                    <td class="heure"><?= htmlspecialchars($ligne['jour']) ?><br><?= htmlspecialchars($ligne['heure_debut']) ?></td>
                    <td>
                        <span class="utilisateur"><?= htmlspecialchars($ligne['utilisateur']) ?></span>
                        <span class="role"><?= htmlspecialchars($ligne['roles']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($ligne['erreurs_connexion'] ?? 'Connexion réussie') ?></td>
                    <td><?= htmlspecialchars($ligne['adresse_ip']) ?></td>
                    <td>
                        <?php if ($ligne['etat'] == 'échec'): ?>
                            —
                        <?php elseif ($ligne['etat'] == 'en cours'): ?>
                            <?= htmlspecialchars($ligne['heure_debut']) ?> → en cours
                        <?php else: ?>
                            <?= htmlspecialchars($ligne['heure_debut']) ?> → <?= htmlspecialchars($ligne['heure_fin']) ?> (<?= (int) $ligne['duree_minutes'] ?> min)
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge-resultat <?= $classesEtat[$ligne['etat']] ?? '' ?>">
                            <?= htmlspecialchars(mb_strtoupper(mb_substr($ligne['etat'], 0, 1)) . mb_substr($ligne['etat'], 1)) ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="pied-tableau">
        <span class="compteur">
            <?= $total > 0 ? $debut + 1 : 0 ?>–<?= $debut + count($journauxPage) ?> sur <?= $total ?>
        </span>

        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="<?= $lienPagination . ($page - 1) ?>" class="page-btn">Précédent</a>
            <?php else: ?>
                <span class="page-btn desactive">Précédent</span>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($nbPages, $page + 2); $i++): ?>
                <a href="<?= $lienPagination . $i ?>" class="page-btn <?= $i === $page ? 'actif' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $nbPages): ?>
                <a href="<?= $lienPagination . ($page + 1) ?>" class="page-btn">Suivant</a>
            <?php else: ?>
                <span class="page-btn desactive">Suivant</span>
            <?php endif; ?>
        </div>
    </div>
</div>