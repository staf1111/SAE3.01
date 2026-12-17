<?php
// Formulaire de création (Nouvelle expérimentation) ou de modification
// Le contrôleur donne : $donnees (valeurs des champs), $exp (null pour une création),
// $modeles, $equipes, $retributions et $langues

if ($exp == null) {
    $titrePage = 'Nouvelle expérimentation';
    $action = BASE_URL . '/index.php?page=nouvelle-experimentation';
    $lienRetour = BASE_URL . '/index.php?page=experimentations';
} else {
    $titrePage = 'Modifier l\'expérimentation';
    $action = BASE_URL . '/index.php?page=modifier-experimentation&id=' . $exp['id_experimentation'];
    $lienRetour = BASE_URL . '/index.php?page=experimentation&id=' . $exp['id_experimentation'];
}

// la durée est bloquée quand des créneaux existent (leur heure de fin en dépend)
$dureeBloquee = $exp != null && $exp['nb_creneaux'] > 0;
?>

<p class="sub"><a class="lien" href="<?= $lienRetour ?>">← Retour</a></p>

<div class="page-head">
  <div>
    <h1><?= $titrePage ?></h1>
    <p class="sub">
      <?php if ($exp == null): ?>
        Elle sera créée en brouillon : vous pourrez ajouter ses créneaux avant de la publier.
      <?php else: ?>
        <?= htmlspecialchars($exp['titre']) ?>
      <?php endif; ?>
    </p>
  </div>
</div>

<?php if ($exp == null && count($modeles) > 0): ?>
  <!-- partir d'un modèle : recharge la page avec ?modele=id (titre et description pré-remplis) -->
  <form class="card formulaire bandeau-modele" method="get" action="<?= BASE_URL ?>/index.php">
    <input type="hidden" name="page" value="nouvelle-experimentation">
    <label for="modele">Partir d'un modèle</label>
    <select id="modele" name="modele" class="champ">
      <option value="0">Aucun modèle</option>
      <?php foreach ($modeles as $modele): ?>
        <option value="<?= $modele['id_modele'] ?>" <?= $modele['id_modele'] == $donnees['id_modele'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($modele['titre_modele']) ?> (<?= $modele['type_modele'] == 'global' ? 'global' : 'personnel' ?>)
        </option>
      <?php endforeach; ?>
    </select>
    <button class="btn">Utiliser ce modèle</button>
  </form>
<?php endif; ?>

<?php if (count($equipes) == 0): ?>
  <p class="flash flash-erreur">Vous ne faites partie d'aucune équipe : demandez à l'administrateur de vous rattacher à une équipe.</p>
<?php endif; ?>

<form class="formulaire" method="post" action="<?= $action ?>">
  <input type="hidden" name="id_modele" value="<?= (int) $donnees['id_modele'] ?>">

  <div class="grid g-main">
    <div class="card">
      <h2>Informations</h2>

      <label for="titre">Titre *</label>
      <input id="titre" name="titre" class="champ" maxlength="150" required value="<?= htmlspecialchars($donnees['titre']) ?>">

      <label for="description">Description</label>
      <textarea id="description" name="description" class="champ" rows="5"><?= htmlspecialchars($donnees['description'] ?? '') ?></textarea>

      <label for="id_equipe">Équipe de rattachement *</label>
      <select id="id_equipe" name="id_equipe" class="champ" required>
        <?php foreach ($equipes as $equipe): ?>
          <option value="<?= $equipe['id_equipe'] ?>" <?= $equipe['id_equipe'] == $donnees['id_equipe'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($equipe['nom_equipe'] . ' – ' . $equipe['nom_labo']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <div class="ligne-champs">
        <div>
          <label for="date_debut">Date de début *</label>
          <input id="date_debut" name="date_debut" type="date" class="champ" required value="<?= htmlspecialchars($donnees['date_debut']) ?>">
        </div>
        <div>
          <label for="date_fin">Date de fin *</label>
          <input id="date_fin" name="date_fin" type="date" class="champ" required value="<?= htmlspecialchars($donnees['date_fin']) ?>">
        </div>
      </div>

      <div class="ligne-champs">
        <div>
          <label for="duree_session">Durée d'une session (min) *</label>
          <?php if ($dureeBloquee): ?>
            <input id="duree_session" type="number" class="champ" value="<?= (int) $donnees['duree_session'] ?>" disabled>
            <input type="hidden" name="duree_session" value="<?= (int) $donnees['duree_session'] ?>">
            <p class="aide">Des créneaux existent déjà : la durée ne peut plus changer.</p>
          <?php else: ?>
            <input id="duree_session" name="duree_session" type="number" min="1" max="480" class="champ" required value="<?= (int) $donnees['duree_session'] ?>">
          <?php endif; ?>
        </div>
        <div>
          <label for="nombre_sessions">Sessions par participant *</label>
          <input id="nombre_sessions" name="nombre_sessions" type="number" min="1" max="20" class="champ" required value="<?= (int) $donnees['nombre_sessions'] ?>">
        </div>
      </div>

      <label for="id_type_retrib">Rétribution</label>
      <select id="id_type_retrib" name="id_type_retrib" class="champ">
        <?php foreach ($retributions as $retribution): ?>
          <option value="<?= $retribution['id_type_retrib'] ?>" <?= $retribution['id_type_retrib'] == $donnees['id_type_retrib'] ? 'selected' : '' ?>>
            <?= htmlspecialchars(ucfirst($retribution['libelle_retrib'])) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="card">
      <h2>Restrictions de participation</h2>
      <p class="aide">Seuls les participants qui correspondent pourront voir l'expérimentation et s'inscrire.</p>

      <label for="genre_requis">Genre</label>
      <select id="genre_requis" name="genre_requis" class="champ">
        <option value="">Tout le monde</option>
        <?php foreach (Experimentation::GENRES as $valeur => $texte): ?>
          <option value="<?= $valeur ?>" <?= $valeur === $donnees['genre_requis'] ? 'selected' : '' ?>><?= $texte ?></option>
        <?php endforeach; ?>
      </select>

      <label for="lunettes_requises">Lunettes</label>
      <select id="lunettes_requises" name="lunettes_requises" class="champ">
        <option value="">Indifférent</option>
        <?php foreach (Experimentation::LUNETTES as $valeur => $texte): ?>
          <!-- (string) : 0 et null ne doivent pas être confondus -->
          <option value="<?= $valeur ?>" <?= $donnees['lunettes_requises'] !== null && (string) $donnees['lunettes_requises'] === (string) $valeur ? 'selected' : '' ?>><?= $texte ?></option>
        <?php endforeach; ?>
      </select>

      <label for="id_langue_requise">Langue parlée</label>
      <select id="id_langue_requise" name="id_langue_requise" class="champ">
        <option value="0">Indifférent</option>
        <?php foreach ($langues as $langue): ?>
          <option value="<?= $langue['id_langue'] ?>" <?= $langue['id_langue'] == $donnees['id_langue_requise'] ? 'selected' : '' ?>>
            <?= htmlspecialchars(ucfirst($langue['libelle_langue'])) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="boutons-formulaire">
    <a class="btn" href="<?= $lienRetour ?>">Annuler</a>
    <button class="btn btn-navy">
      <?php if ($exp == null): ?>
        Créer le brouillon
      <?php else: ?>
        Enregistrer
      <?php endif; ?>
    </button>
  </div>
</form>
