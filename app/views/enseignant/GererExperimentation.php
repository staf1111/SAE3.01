<?php
// Page Gérer d'une expérimentation
// Le contrôleur donne : $exp, $documents, $typesDocument, $tailleMax et $nbValidees

$statut = Experimentation::STATUTS[$exp['statut_experimentation']];
$id = $exp['id_experimentation'];
$lienPage = BASE_URL . '/index.php?page=experimentation&id=' . $id;

if ($exp['description_experimentation'] == null) {
    $description = 'Aucune description.';
} else {
    $description = $exp['description_experimentation'];
}

if ($exp['titre_modele'] == null) {
    $modele = 'Aucun';
} else {
    $modele = $exp['titre_modele'];
}

// restrictions en texte (null = pas de restriction)
$restrictions = [];
if ($exp['genre_requis'] != null) {
    $restrictions[] = Experimentation::GENRES[$exp['genre_requis']];
}
if ($exp['lunettes_requises'] !== null) {
    $restrictions[] = Experimentation::LUNETTES[$exp['lunettes_requises']];
}
if ($exp['libelle_langue'] != null) {
    $restrictions[] = 'Parle ' . $exp['libelle_langue'];
}

$modifiable = $exp['statut_experimentation'] == 'brouillon' || $exp['statut_experimentation'] == 'ouverte';
$supprimable = $exp['statut_experimentation'] == 'brouillon' && $exp['nb_inscriptions'] == 0;
?>

<p class="sub"><a class="lien" href="<?= BASE_URL ?>/index.php?page=experimentations">← Mes expérimentations</a></p>

<div class="page-head">
  <div>
    <h1>
      <?= htmlspecialchars($exp['titre']) ?>
      <span class="tag tag-<?= $statut['couleur'] ?>"><?= $statut['libelle'] ?></span>
    </h1>
    <p class="sub">
      Du <?= date('d/m/Y', strtotime($exp['date_debut'])) ?> au <?= date('d/m/Y', strtotime($exp['date_fin'])) ?>
      · <?= htmlspecialchars($exp['nom_equipe']) ?>
    </p>
  </div>

  <div class="tools">
    <?php if ($modifiable): ?>
      <a class="btn" href="<?= BASE_URL ?>/index.php?page=modifier-experimentation&id=<?= $id ?>">Modifier</a>
    <?php endif; ?>

    <!-- changement de statut : même formulaire que sur la liste, retour sur cette page -->
    <?php if ($exp['statut_experimentation'] == 'brouillon'): ?>
      <form method="post" action="<?= BASE_URL ?>/index.php?page=changer-statut">
        <input type="hidden" name="id_experimentation" value="<?= $id ?>">
        <input type="hidden" name="retour" value="gerer">
        <button class="btn btn-accent" name="action" value="publier">Publier</button>
      </form>
    <?php endif; ?>
    <?php if ($exp['statut_experimentation'] == 'ouverte'): ?>
      <form method="post" action="<?= BASE_URL ?>/index.php?page=changer-statut">
        <input type="hidden" name="id_experimentation" value="<?= $id ?>">
        <input type="hidden" name="retour" value="gerer">
        <button class="btn" name="action" value="cloturer" onclick="return confirm('Clôturer cette expérimentation ? Les inscriptions seront fermées.')">Clôturer</button>
      </form>
    <?php endif; ?>
    <?php if ($exp['statut_experimentation'] == 'brouillon' || $exp['statut_experimentation'] == 'clôturée'): ?>
      <form method="post" action="<?= BASE_URL ?>/index.php?page=changer-statut">
        <input type="hidden" name="id_experimentation" value="<?= $id ?>">
        <input type="hidden" name="retour" value="gerer">
        <button class="btn" name="action" value="archiver" onclick="return confirm('Archiver cette expérimentation ?')">Archiver</button>
      </form>
    <?php endif; ?>
    <?php if ($supprimable): ?>
      <form method="post" action="<?= BASE_URL ?>/index.php?page=supprimer-experimentation">
        <input type="hidden" name="id_experimentation" value="<?= $id ?>">
        <button class="btn btn-danger" onclick="return confirm('Supprimer définitivement ce brouillon, ses créneaux et ses documents ?')">Supprimer</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php if ($exp['statut_experimentation'] == 'brouillon'): ?>
  <p class="encadre">
    Brouillon : les participants ne la voient pas encore.
    <?php if ($exp['nb_creneaux'] == 0): ?>
      Ajoutez au moins un créneau dans la page <a class="lien" href="<?= BASE_URL ?>/index.php?page=creneaux&exp=<?= $id ?>">Créneaux</a>, puis publiez-la.
    <?php else: ?>
      Cliquez sur « Publier » quand elle est prête.
    <?php endif; ?>
  </p>
<?php endif; ?>

<div class="grid g-main">
  <div>
    <div class="card bloc">
      <h2>Description</h2>
      <p><?= nl2br(htmlspecialchars($description)) ?></p>
    </div>

    <div class="card bloc">
      <h2>Documents</h2>
      <?php if (count($documents) == 0): ?>
        <p class="muted">Aucun document pour le moment (protocole, questionnaire, fiche de consentement...).</p>
      <?php endif; ?>

      <?php foreach ($documents as $document): ?>
        <div class="list-row">
          <span class="tag tag-grey"><?= htmlspecialchars($typesDocument[$document['type_document']]) ?></span>
          <div class="grow">
            <a class="lien" href="<?= BASE_URL . htmlspecialchars($document['chemin_fichier']) ?>" target="_blank"><?= htmlspecialchars($document['nom_document']) ?></a>
          </div>
          <form method="post" action="<?= $lienPage ?>">
            <input type="hidden" name="action" value="supprimer_document">
            <input type="hidden" name="id_document" value="<?= $document['id_document'] ?>">
            <button class="btn btn-danger btn-petit" onclick="return confirm('Supprimer ce document ?')">Supprimer</button>
          </form>
        </div>
      <?php endforeach; ?>

      <!-- enctype obligatoire pour envoyer un fichier -->
      <form class="formulaire ajout-document" method="post" action="<?= $lienPage ?>" enctype="multipart/form-data">
        <input type="hidden" name="action" value="ajouter_document">
        <h3>Ajouter un document</h3>
        <div class="ligne-champs">
          <div>
            <label for="type_document">Type</label>
            <select id="type_document" name="type_document" class="champ">
              <?php foreach ($typesDocument as $valeur => $texte): ?>
                <option value="<?= $valeur ?>"><?= $texte ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="nom_document">Nom affiché (facultatif)</label>
            <input id="nom_document" name="nom_document" class="champ" maxlength="150">
          </div>
        </div>
        <label for="fichier">Fichier (<?= implode(', ', Document::EXTENSIONS) ?> · <?= $tailleMax ?> Mo maximum)</label>
        <input id="fichier" name="fichier" type="file" class="champ" required>
        <button class="btn btn-navy">Envoyer le document</button>
      </form>
    </div>

    <div class="card bloc">
      <h2>Message aux participants</h2>
      <?php if ($nbValidees == 0): ?>
        <p class="muted">Aucun participant validé pour le moment.</p>
      <?php else: ?>
        <form class="formulaire" method="post" action="<?= $lienPage ?>">
          <input type="hidden" name="action" value="message">
          <label for="message">Envoyé dans la messagerie des <?= $nbValidees ?> participant(s) validé(s)</label>
          <textarea id="message" name="message" class="champ" rows="3" maxlength="300" required placeholder="Ex : pensez à apporter vos lunettes le jour de la séance."></textarea>
          <button class="btn btn-navy">Envoyer</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div>
    <div class="card bloc">
      <h2>Paramètres</h2>
      <dl class="details">
        <dt>Sessions</dt>
        <dd><?= $exp['nombre_sessions'] ?> par participant</dd>

        <dt>Durée d'une session</dt>
        <dd><?= $exp['duree_session'] ?> min</dd>

        <dt>Rétribution</dt>
        <dd><?= htmlspecialchars(ucfirst($exp['libelle_retrib'])) ?></dd>

        <dt>Modèle d'origine</dt>
        <dd><?= htmlspecialchars($modele) ?></dd>

        <dt>Créée le</dt>
        <dd><?= date('d/m/Y', strtotime($exp['date_creation'])) ?></dd>

        <dt>Restrictions</dt>
        <dd>
          <?php if (count($restrictions) == 0): ?>
            Aucune
          <?php else: ?>
            <?= htmlspecialchars(implode(' · ', $restrictions)) ?>
          <?php endif; ?>
        </dd>
      </dl>
    </div>

    <div class="card bloc">
      <h2>Suivi</h2>
      <a class="list-row lien-ligne" href="<?= BASE_URL ?>/index.php?page=creneaux&exp=<?= $id ?>">
        <span class="grow"><strong>Créneaux</strong><span class="muted">Planning, ajout, modification</span></span>
        <span class="tag tag-grey"><?= $exp['nb_creneaux'] ?></span>
      </a>
      <a class="list-row lien-ligne" href="<?= BASE_URL ?>/index.php?page=participants&exp=<?= $id ?>">
        <span class="grow"><strong>Participants</strong><span class="muted">Inscriptions, présences, rétributions</span></span>
        <span class="tag tag-grey"><?= $exp['nb_inscriptions'] ?></span>
      </a>
      <a class="list-row lien-ligne" href="<?= BASE_URL ?>/index.php?page=statistiques&exp=<?= $id ?>">
        <span class="grow"><strong>Statistiques</strong><span class="muted">Participation et profils</span></span>
        <span class="tag tag-grey">›</span>
      </a>
    </div>
  </div>
</div>
