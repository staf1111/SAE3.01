<?php
// Page Statistiques de l'enseignant
// Le contrôleur donne : $details (une ligne par expérimentation), $total, $tauxPresence,
// $aDeclencher, $profils, $idFiltre et $toutesExp

$nbInscriptions = $total['validees'] + $total['attente'] + $total['refusees'];

if ($tauxPresence === null) {
    $textePresence = '—';
} else {
    $textePresence = $tauxPresence . ' %';
}
?>

<div class="page-head">
  <div>
    <h1>Statistiques</h1>
    <p class="sub">Enseignant-chercheur · <?= htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></p>
  </div>

  <form class="tools" method="get" action="<?= BASE_URL ?>/index.php">
    <input type="hidden" name="page" value="statistiques">
    <label for="exp" class="cache">Expérimentation</label>
    <select id="exp" name="exp" class="champ champ-petit">
      <option value="0">Toutes mes expérimentations</option>
      <?php foreach ($toutesExp as $e): ?>
        <option value="<?= $e['id_experimentation'] ?>" <?= $e['id_experimentation'] == $idFiltre ? 'selected' : '' ?>><?= htmlspecialchars($e['titre']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn">Afficher</button>
  </form>
</div>

<div class="grid g4">
  <div class="card kpi">
    <span class="label">Inscriptions validées</span>
    <strong><?= $total['validees'] ?></strong>
    <small class="muted"><?= $total['attente'] ?> en attente · <?= $total['refusees'] ?> refusé(s) sur <?= $nbInscriptions ?> demandes</small>
  </div>
  <div class="card kpi">
    <span class="label">Taux de présence</span>
    <strong><?= $textePresence ?></strong>
    <small class="green"><?= $total['presents'] ?> présence(s) · <?= $total['absents'] ?> absence(s)</small>
  </div>
  <div class="card kpi">
    <span class="label">Absences / annulations</span>
    <strong><?= $total['absents'] + $total['annules'] ?></strong>
    <small class="red"><?= $total['absents'] ?> absence(s) · <?= $total['annules'] ?> créneau(x) annulé(s)</small>
  </div>
  <div class="card kpi">
    <span class="label">Rétributions envoyées</span>
    <strong><?= $total['retributions'] ?></strong>
    <small class="muted"><?= $aDeclencher ?> à déclencher</small>
  </div>
</div>

<div class="grid g-main">
  <div class="card">
    <h2>Détail par expérimentation</h2>
    <?php if (count($details) == 0): ?>
      <p class="muted">Aucune expérimentation.</p>
    <?php else: ?>
      <table>
        <tr>
          <th>Expérimentation</th>
          <th>Places prises</th>
          <th>Présence</th>
          <th>Créneaux complets</th>
        </tr>
        <?php foreach ($details as $ligne): ?>
          <?php
          $statut = Experimentation::STATUTS[$ligne['statut_experimentation']];

          // remplissage des créneaux (0 si aucun créneau)
          if ($ligne['places'] > 0) {
              $remplissage = round($ligne['places_prises'] / $ligne['places'] * 100);
          } else {
              $remplissage = 0;
          }
          ?>
          <tr>
            <td>
              <?= htmlspecialchars($ligne['titre']) ?>
              <br><span class="tag tag-<?= $statut['couleur'] ?>"><?= $statut['libelle'] ?></span>
            </td>
            <td>
              <?= $ligne['places_prises'] ?> / <?= $ligne['places'] ?>
              <div class="bar bar-dessous"><i style="width:<?= min($remplissage, 100) ?>%"></i></div>
            </td>
            <td>
              <?php if ($ligne['taux_presence'] === null): ?>
                —
              <?php else: ?>
                <?= round($ligne['taux_presence']) ?> %
                <div class="bar green bar-dessous"><i style="width:<?= (int) $ligne['taux_presence'] ?>%"></i></div>
              <?php endif; ?>
            </td>
            <td><?= $ligne['creneaux_complets'] ?> / <?= $ligne['nb_creneaux'] ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Profil des participants</h2>
    <?php if ($profils['nb'] == 0): ?>
      <p class="muted">Aucun participant validé pour le moment.</p>
    <?php else: ?>
      <p class="aide"><?= $profils['nb'] ?> participant(s) validé(s)</p>
      <?php foreach ($profils['categories'] as $categorie => $valeurs): ?>
        <div class="group">
          <h3><?= $categorie ?></h3>
          <?php foreach ($valeurs as $nom => $pourcentage): ?>
            <div class="row-bar">
              <span><?= htmlspecialchars($nom) ?></span>
              <div class="bar"><i style="width:<?= $pourcentage ?>%"></i></div>
              <span><?= $pourcentage ?> %</span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
