<?php
// Tableau de bord de l'enseignant
// Le contrôleur donne : $nbEnCours, $nbValidees, $nbEnAttente, $dernieres et $demandes
?>

<div class="page-head">
  <div>
    <h1>Tableau de bord</h1>
    <p class="sub">Enseignant-chercheur · <?= htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></p>
  </div>
  <div class="tools">
    <span class="btn">Français ▾</span>
    <span class="btn">☾</span>
    <a class="btn btn-accent" href="<?= BASE_URL ?>/index.php?page=nouvelle-experimentation">+ Nouvelle expérimentation</a>
  </div>
</div>

<div class="grid g3">
  <div class="card kpi">
    <strong><?= $nbEnCours ?></strong>
    <span class="label">Expérimentation(s) en cours</span>
  </div>
  <div class="card kpi">
    <strong><?= $nbValidees ?></strong>
    <span class="label">Participant(s) validé(s) au total</span>
  </div>
  <a class="card kpi lien-carte" href="<?= BASE_URL ?>/index.php?page=participants">
    <strong><?= $nbEnAttente ?></strong>
    <span class="label">Demande(s) d'inscription à traiter</span>
  </a>
</div>

<div class="grid g-main">
  <div class="card">
    <h2>Dernières expérimentations</h2>
    <?php if (count($dernieres) == 0): ?>
      <p class="muted">Aucune expérimentation. Créez-en une avec « + Nouvelle expérimentation ».</p>
    <?php else: ?>
      <table>
        <tr>
          <th>Expérimentation</th>
          <th>Statut</th>
          <th>Remplissage</th>
          <th>Prochain créneau</th>
        </tr>
        <?php foreach ($dernieres as $exp): ?>
          <?php
          $statut = Experimentation::STATUTS[$exp['statut_experimentation']];

          $capacite = (int) $exp['capacite'];
          if ($capacite > 0) {
              $pourcentage = round($exp['nb_inscrits'] / $capacite * 100);
          } else {
              $pourcentage = 0;
          }

          if ($exp['prochain_creneau'] == null) {
              $prochain = '—';
          } else {
              $prochain = date('d/m à H\hi', strtotime($exp['prochain_creneau']));
          }
          ?>
          <tr>
            <td><a class="lien" href="<?= BASE_URL ?>/index.php?page=experimentation&id=<?= $exp['id_experimentation'] ?>"><?= htmlspecialchars($exp['titre']) ?></a></td>
            <td><span class="tag tag-<?= $statut['couleur'] ?>"><?= $statut['libelle'] ?></span></td>
            <td><div class="bar"><i style="width:<?= min($pourcentage, 100) ?>%"></i></div></td>
            <td><?= $prochain ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>
      Demandes d'inscription
      <a class="voir-tout" href="<?= BASE_URL ?>/index.php?page=participants">voir tout ›</a>
    </h2>
    <?php if (count($demandes) == 0): ?>
      <p class="muted">Aucune demande en attente.</p>
    <?php endif; ?>

    <?php foreach ($demandes as $demande): ?>
      <div class="list-row">
        <span class="avatar"><?= htmlspecialchars(mb_substr($demande['prenom'], 0, 1)) ?></span>
        <div class="grow">
          <strong><?= htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']) ?></strong>
          <span class="muted"><?= htmlspecialchars($demande['titre']) ?></span>
        </div>
        <!-- mêmes boutons que la page Participants, avec retour sur le tableau de bord -->
        <form class="boutons-ligne" method="post" action="<?= BASE_URL ?>/index.php?page=participants">
          <input type="hidden" name="action" value="decider">
          <input type="hidden" name="retour" value="dashboard">
          <input type="hidden" name="id_inscription" value="<?= $demande['id_inscription'] ?>">
          <button class="btn btn-petit btn-vert" name="decision" value="validée" aria-label="Valider">✔</button>
          <button class="btn btn-petit btn-danger" name="decision" value="refusée" aria-label="Refuser">✖</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</div>
