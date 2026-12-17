<?php
$filtres          = $filtres ?? [];
$filtreActif      = $filtreActif ?? 'tout';
$utilisateursPage = $utilisateursPage ?? [];
$total            = $total ?? 0;
$debut            = $debut ?? 0;
$page             = $page ?? 1;
$nbPages          = $nbPages ?? 1;
$roles            = $roles ?? [];
$permissions      = $permissions ?? [];
$rolesBase        = $rolesBase ?? [];

$classesRoles = [
    'Participant'          => 'role-participant',
    'Enseignant-chercheur' => 'role-enseignant',
    'Administrateur'       => 'role-admin',
];
$lienPage = BASE_URL . '/index.php?page=admin-utilisateurs';
$lienPagination = $lienPage . '&filtre=' . urlencode($filtreActif) . '&p=';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/administrateur_css/utilisateurs.css">

<div class="entete-users">
    <div class="titre-bloc">
        <h1 class="titre-users">Utilisateurs</h1>
    </div>

    <div class="exporter">
        <button type="button" class="new-users" popovertarget="creer-utilisateur">
            <img src="<?= BASE_URL ?>/images/plus.png" alt="" class="icone-plus">
            Créer un utilisateur
        </button>
    </div>
</div>

<div popover id="creer-utilisateur" class="confirmation">
    <h2>Créer un utilisateur</h2>
    <form method="post" action="<?= $lienPagination . $page ?>" class="form-utilisateur">
        <label for="nouveau-prenom">Prénom</label>
        <input type="text" id="nouveau-prenom" name="prenom" maxlength="50" required>

        <label for="nouveau-nom">Nom</label>
        <input type="text" id="nouveau-nom" name="nom" maxlength="50" required>

        <label for="nouveau-email">Adresse e-mail</label>
        <input type="email" id="nouveau-email" name="email" maxlength="100" required>

        <label for="nouveau-mdp">Mot de passe provisoire (8 caractères min.)</label>
        <input type="password" id="nouveau-mdp" name="mot_de_passe" minlength="8" required>

        <label for="nouveau-role">Rôle</label>
        <select id="nouveau-role" name="id_role">
            <?php foreach ($rolesBase as $idRole => $libelle): ?>
                <option value="<?= (int) $idRole ?>"><?= htmlspecialchars($libelle) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="actions-confirmation">
            <button type="button" class="page-btn" popovertarget="creer-utilisateur" popovertargetaction="hide">Annuler</button>
            <button type="submit" name="creer_utilisateur" class="page-btn actif">Créer le compte</button>
        </div>
    </form>
</div>

<div class="filtres">
    <?php foreach ($filtres as $cle => $filtre): ?>
        <a href="<?= $lienPage ?>&filtre=<?= urlencode($cle) ?>"
            class="filtre <?= $cle === $filtreActif ? 'actif' : '' ?>">
            <?= htmlspecialchars($filtre['label']) ?> (<?= number_format($filtre['nombre'], 0, ',', ' ') ?>)
        </a>
    <?php endforeach; ?>
</div>

<div class="panneau-users">
    <table class="tableau-utilisateurs">
        <thead>
            <tr>
                <th>Utilisateur</th>
                <th>Rôles</th>
                <th>Équipe</th>
                <th>Dernière connexion</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($utilisateursPage)): ?>
                <tr>
                    <td colspan="6">Aucun utilisateur.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($utilisateursPage as $u): ?>
                <?php
                $id = (int) $u['id_utilisateur'];
                $rolesUtilisateur = $u['roles'] == '' ? [] : explode(', ', $u['roles']);
                ?>
                <tr>
                    <td>
                        <span class="nom-utilisateur"><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></span>
                        <span class="email-utilisateur"><?= htmlspecialchars($u['email']) ?></span>
                    </td>

                    <td>
                        <?php foreach ($rolesUtilisateur as $role): ?>
                            <span class="pastille <?= $classesRoles[$role] ?? '' ?>"><?= htmlspecialchars($role) ?></span>
                        <?php endforeach; ?>
                    </td>

                    <td><?= htmlspecialchars($u['equipe']) ?></td>

                    <td><?= htmlspecialchars($u['derniere_connexion']) ?></td>

                    <td>
                        <?php if ($u['anonymise'] == 'oui'): ?>
                            <span class="statut bloque">Anonymisé</span>
                        <?php elseif ($u['statut_compte'] == 'actif'): ?>
                            <span class="statut actif">Actif</span>
                        <?php else: ?>
                            <span class="statut bloque">Désactivé</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if ($u['anonymise'] == 'non'): ?>
                            <div class="actions-ligne">
                                <button type="button" class="bouton-icone" popovertarget="roles-<?= $id ?>" aria-label="Gérer les rôles de <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>">
                                    <img src="<?= BASE_URL ?>/images/modifier.png" alt="">
                                </button>
                                <?php if ($id != $_SESSION['id_utilisateur']): ?>
                                    <button type="button" class="bouton-icone supprimer" popovertarget="statut-<?= $id ?>" aria-label="<?= $u['statut_compte'] == 'actif' ? 'Désactiver' : 'Réactiver' ?> le compte">
                                        <img src="<?= BASE_URL ?>/images/supprimer.png" alt="">
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div popover id="roles-<?= $id ?>" class="confirmation">
                                <h2>Rôles de <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></h2>
                                <?php foreach ($rolesBase as $idRole => $libelle): ?>
                                    <?php $possede = in_array($libelle, $rolesUtilisateur); ?>
                                    <form method="post" action="<?= $lienPagination . $page ?>" class="ligne-role-popover">
                                        <input type="hidden" name="id_utilisateur" value="<?= $id ?>">
                                        <input type="hidden" name="id_role" value="<?= (int) $idRole ?>">
                                        <span class="pastille <?= $classesRoles[$libelle] ?? '' ?>"><?= htmlspecialchars($libelle) ?></span>
                                        <?php if ($possede): ?>
                                            <button type="submit" name="action_role" value="retirer" class="page-btn">Retirer</button>
                                        <?php else: ?>
                                            <button type="submit" name="action_role" value="ajouter" class="page-btn actif">Ajouter</button>
                                        <?php endif; ?>
                                    </form>
                                <?php endforeach; ?>
                                <div class="actions-confirmation">
                                    <button type="button" class="page-btn" popovertarget="roles-<?= $id ?>" popovertargetaction="hide">Fermer</button>
                                </div>
                            </div>

                            <?php if ($id != $_SESSION['id_utilisateur']): ?>
                                <div popover id="statut-<?= $id ?>" class="confirmation">
                                    <?php if ($u['statut_compte'] == 'actif'): ?>
                                        <p>Désactiver le compte de <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?> ? Il ne pourra plus se connecter, mais son historique est conservé.</p>
                                    <?php else: ?>
                                        <p>Réactiver le compte de <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?> ?</p>
                                    <?php endif; ?>
                                    <form method="post" action="<?= $lienPagination . $page ?>" class="actions-confirmation">
                                        <input type="hidden" name="id_utilisateur" value="<?= $id ?>">
                                        <button type="button" class="page-btn" popovertarget="statut-<?= $id ?>" popovertargetaction="hide">Annuler</button>
                                        <?php if ($u['statut_compte'] == 'actif'): ?>
                                            <button type="submit" name="changer_statut" value="desactiver" class="page-btn actif">Désactiver</button>
                                        <?php else: ?>
                                            <button type="submit" name="changer_statut" value="activer" class="page-btn actif">Réactiver</button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="pied-tableau">
        <span class="compteur">
            <?= $total > 0 ? $debut + 1 : 0 ?>–<?= $debut + count($utilisateursPage) ?> sur <?= $total ?>
        </span>

        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="<?= $lienPagination . ($page - 1) ?>" class="page-btn">Précédent</a>
            <?php else: ?>
                <span class="page-btn desactive">Précédent</span>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $nbPages; $i++): ?>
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

<div class="panneau-users panneau-permissions" id="permissions">
    <div class="entete-permissions">
        <h2 class="titre-panneau">Rôles et permissions</h2>
    </div>

    <table class="tableau-permissions">
        <thead>
            <tr>
                <th>Permission</th>
                <?php foreach ($roles as $role): ?>
                    <th class="centre"><?= htmlspecialchars($role) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($permissions as $permission => $acces): ?>
                <tr>
                    <td><?= htmlspecialchars($permission) ?></td>
                    <?php foreach ($acces as $autorise): ?>
                        <td class="centre">
                            <?php if ($autorise): ?>
                                <span class="case cochee">✓</span>
                            <?php else: ?>
                                <span class="case"></span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>