<?php
// Page Créneaux : planning des expérimentations de l'enseignant
// Le contrôleur donne : $aVenir, $passes, $idFiltre, $toutesExp et $expModifiables

$lienPage = BASE_URL . '/index.php?page=creneaux';
if ($idFiltre > 0) {
    $lienPage .= '&exp=' . $idFiltre;
}
?>

<div class="page-head">
  <div>
    <h1>Créneaux</h1>
    <p class="sub">Planning des séances de vos expérimentations.</p>
  </div>

  <!-- filtre par expérimentation (en GET : il reste dans l'adresse) -->
  <form class="tools" method="get" action="<?= BASE_URL ?>/index.php">
    <input type="hidden" name="page" value="creneaux">
    <label for="exp" class="cache">Expérimentation</label>
    <select id="exp" name="exp" class="champ champ-petit">
      <option value="0">Toutes mes expérimentations</option>
      <?php foreach ($toutesExp as $e): ?>
        <option value="<?= $e['id_experimentation'] ?>" <?= $e['id_experimentation'] == $idFiltre ? 'selected' : '' ?>><?= htmlspecialchars($e['titre']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn">Filtrer</button>
  </form>
</div>

<div class="card bloc">
  <h2>Ajouter un créneau</h2>
  <?php if (count($expModifiables) == 0): ?>
    <p class="muted">Aucune expérimentation en brouillon ou en cours : créez d'abord une expérimentation.</p>
  <?php else: ?>
    <form class="formulaire ligne-ajout" method="post" action="<?= $lienPage ?>">
      <input type="hidden" name="action" value="ajouter">
      <input type="hidden" name="filtre" value="<?= $idFiltre ?>">
      <div class="grand">
        <label for="ajout-exp">Expérimentation</label>
        <select id="ajout-exp" name="id_experimentation" class="champ">
          <?php foreach ($expModifiables as $e): ?>
            <option value="<?= $e['id_experimentation'] ?>" <?= $e['id_experimentation'] == $idFiltre ? 'selected' : '' ?>>
              <?= htmlspecialchars($e['titre']) ?> (<?= $e['duree_session'] ?> min)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="ajout-date">Date</label>
        <input id="ajout-date" name="date" type="date" class="champ" required min="<?= date('Y-m-d') ?>">
      </div>
      <div>
        <label for="ajout-heure">Heure de début</label>
        <input id="ajout-heure" name="heure" type="time" class="champ" required>
      </div>
      <div>
        <label for="ajout-capacite">Places</label>
        <input id="ajout-capacite" name="capacite" type="number" min="1" max="100" value="4" class="champ" required>
      </div>
      <button class="btn btn-navy">Ajouter</button>
    </form>
    <p class="aide">L'heure de fin est calculée avec la durée d'une session. Le créneau doit être dans la période de l'expérimentation.</p>
  <?php endif; ?>
</div>

<div class="card bloc">
  <h2>À venir (<?= count($aVenir) ?>)</h2>
  <?php if (count($aVenir) == 0): ?>
    <p class="muted">Aucun créneau à venir.</p>
  <?php endif; ?>

  <?php foreach ($aVenir as $creneau): ?>
    <?php $idc = $creneau['id_creneau']; ?>
    <div class="list-row">
      <div class="date"><?= $creneau['jour'] ?><small><?= $creneau['mois'] ?></small></div>
      <div class="grow">
        <strong><?= htmlspecialchars($creneau['titre']) ?></strong>
        <span class="muted"><?= $creneau['heure'] ?> · <?= $creneau['nb_participants'] ?> / <?= $creneau['capacite_maximale'] ?> places prises</span>
      </div>
      <?php if ($creneau['places_restantes'] <= 0): ?>
        <span class="tag tag-yellow">Complet</span>
      <?php endif; ?>

      <?php if ($creneau['modifiable']): ?>
        <button type="button" class="btn btn-petit" popovertarget="modifier-<?= $idc ?>">Modifier</button>
        <button type="button" class="btn btn-danger btn-petit" popovertarget="supprimer-<?= $idc ?>">Supprimer</button>

        <!-- ===== POP-UP : modifier le créneau (s'ouvre sans JavaScript) ===== -->
        <div popover id="modifier-<?= $idc ?>" class="fenetre">
          <h2>Modifier le créneau</h2>
          <p class="muted"><?= htmlspecialchars($creneau['titre']) ?></p>
          <form class="formulaire" method="post" action="<?= $lienPage ?>">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id_creneau" value="<?= $idc ?>">
            <input type="hidden" name="filtre" value="<?= $idFiltre ?>">
            <label for="date-<?= $idc ?>">Date</label>
            <input id="date-<?= $idc ?>" name="date" type="date" class="champ" required value="<?= date('Y-m-d', strtotime($creneau['date_heure_debut'])) ?>">
            <label for="heure-<?= $idc ?>">Heure de début</label>
            <input id="heure-<?= $idc ?>" name="heure" type="time" class="champ" required value="<?= date('H:i', strtotime($creneau['date_heure_debut'])) ?>">
            <label for="capacite-<?= $idc ?>">Places (au moins <?= max(1, $creneau['nb_participants']) ?>)</label>
            <input id="capacite-<?= $idc ?>" name="capacite" type="number" min="<?= max(1, $creneau['nb_participants']) ?>" max="100" class="champ" required value="<?= $creneau['capacite_maximale'] ?>">
            <?php if ($creneau['nb_participants'] > 0): ?>
              <p class="aide">Si l'heure change, les <?= $creneau['nb_participants'] ?> participant(s) seront prévenus dans leur messagerie.</p>
            <?php endif; ?>
            <div class="boutons-formulaire">
              <button type="button" class="btn" popovertarget="modifier-<?= $idc ?>" popovertargetaction="hide">Annuler</button>
              <button class="btn btn-navy">Enregistrer</button>
            </div>
          </form>
        </div>

        <!-- ===== POP-UP : supprimer / annuler le créneau ===== -->
        <div popover id="supprimer-<?= $idc ?>" class="fenetre">
          <h2>Supprimer le créneau</h2>
          <p class="muted"><?= htmlspecialchars($creneau['titre']) ?> · <?= $creneau['jour'] ?> <?= $creneau['mois'] ?> <?= $creneau['annee'] ?> · <?= $creneau['heure'] ?></p>
          <form class="formulaire" method="post" action="<?= $lienPage ?>">
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="id_creneau" value="<?= $idc ?>">
            <input type="hidden" name="filtre" value="<?= $idFiltre ?>">
            <?php if ($creneau['nb_participants'] > 0): ?>
              <!-- incident : les participants reçoivent le motif dans leur messagerie -->
              <label for="motif-<?= $idc ?>"><?= $creneau['nb_participants'] ?> participant(s) ont choisi ce créneau. Motif de l'annulation (envoyé aux participants) *</label>
              <textarea id="motif-<?= $idc ?>" name="motif" class="champ" rows="3" maxlength="250" required placeholder="Ex : salle indisponible"></textarea>
            <?php else: ?>
              <p>Personne n'a encore choisi ce créneau.</p>
            <?php endif; ?>
            <div class="boutons-formulaire">
              <button type="button" class="btn" popovertarget="supprimer-<?= $idc ?>" popovertargetaction="hide">Annuler</button>
              <button class="btn btn-accent">Supprimer le créneau</button>
            </div>
          </form>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h2>Passés (<?= count($passes) ?>)</h2>
  <?php if (count($passes) == 0): ?>
    <p class="muted">Aucun créneau passé.</p>
  <?php else: ?>
    <p class="aide">La présence des participants se note dans la page <a class="lien" href="<?= BASE_URL ?>/index.php?page=participants<?= $idFiltre > 0 ? '&exp=' . $idFiltre : '' ?>">Participants</a>.</p>
  <?php endif; ?>

  <?php foreach ($passes as $creneau): ?>
    <div class="list-row passe">
      <div class="date"><?= $creneau['jour'] ?><small><?= $creneau['mois'] ?></small></div>
      <div class="grow">
        <strong><?= htmlspecialchars($creneau['titre']) ?></strong>
        <span class="muted"><?= $creneau['annee'] ?> · <?= $creneau['heure'] ?> · <?= $creneau['nb_participants'] ?> / <?= $creneau['capacite_maximale'] ?> places prises</span>
      </div>
    </div>
  <?php endforeach; ?>
</div>
