<?php
$chiffres     = $chiffres ?? [];
$raccourcis   = $raccourcis ?? [];
$demandesRgpd = $demandesRgpd ?? [];
$evenements   = $evenements ?? [];
$modeles      = $modeles ?? [];
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/administrateur_css/dashboard.css">

<div class="page-head">
  <div>
    <h1>Tableau de bord</h1>
    <p class="sub">Administrateur · <?= htmlspecialchars(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')) ?></p>
  </div>
  <div class="tools">
    <button type="button" class="langue-connexion">
      <img src="<?= BASE_URL ?>/images/globe.png" alt="" class="icone">
      Français
      <img src="<?= BASE_URL ?>/images/fleche.png" alt="" class="icone-fleche">
    </button>

    <button type="button" class="night" aria-label="Mode sombre">
      <img src="<?= BASE_URL ?>/images/dark.png" alt="" class="icone-night">
    </button>

    <a class="btn btn-accent" href="<?= lien('admin-utilisateurs') ?>">+ Créer un compte</a>
  </div>
</div>

<div class="grid g4">
  <?php foreach ($chiffres as $chiffre): ?>
    <div class="card kpi">
      <span class="label"><?= htmlspecialchars($chiffre['texte']) ?></span>
      <strong><?= htmlspecialchars($chiffre['valeur']) ?></strong>
      <small class="<?= $chiffre['couleur'] ?>"><?= htmlspecialchars($chiffre['detail']) ?></small>
    </div>
  <?php endforeach; ?>
</div>

<div class="card bloc-raccourcis">
  <h2>Gestion de l'application</h2>
  <div class="raccourcis">
    <?php foreach ($raccourcis as $r): ?>
      <a class="raccourci" href="<?= htmlspecialchars($r['lien']) ?>">
        <strong><?= htmlspecialchars($r['titre']) ?></strong>
        <span class="muted"><?= htmlspecialchars($r['texte']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<div class="grid g-main">

  <div class="card">
    <h2>
      Derniers événements de sécurité
      <a href="<?= lien('admin-journaux') ?>" class="voir-tout">voir les journaux ›</a>
    </h2>
    <table>
      <tr>
        <th>Date</th>
        <th>Événement</th>
        <th>État</th>
      </tr>
      <?php if (empty($evenements)): ?>
        <tr>
          <td colspan="3" class="muted">Aucun événement récent.</td>
        </tr>
      <?php endif; ?>
      <?php foreach ($evenements as $e): ?>
        <tr>
          <td><?= htmlspecialchars($e['derniere_tentative']) ?></td>
          <td><?= htmlspecialchars($e['compte'] ?? 'inconnu') ?> (<?= htmlspecialchars($e['ip']) ?>) : <?= (int) $e['tentatives'] ?> échec(s)</td>
          <td><span class="tag <?= $e['etat'] == 'OK' ? 'tag-green' : 'tag-red' ?>"><?= htmlspecialchars($e['etat']) ?></span></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="card" id="rgpd">
    <h2>Demandes RGPD en attente</h2>
    <?php if (empty($demandesRgpd)): ?>
      <p class="muted">Aucune demande en attente.</p>
    <?php endif; ?>

    <?php foreach ($demandesRgpd as $d): ?>
      <div class="list-row">
        <span class="avatar"><?= htmlspecialchars(mb_substr($d['prenom'], 0, 1)) ?></span>
        <div class="grow">
          <strong><?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']) ?></strong>
          <span class="muted"><?= htmlspecialchars($d['email']) ?> · en attente depuis <?= (int) $d['jours_attente'] ?> j</span>
        </div>

        <button type="button" class="btn btn-icone green" popovertarget="accepter-<?= (int) $d['id_demande'] ?>" aria-label="Accepter la demande">✔</button>
        <button type="button" class="btn btn-icone red" popovertarget="refuser-<?= (int) $d['id_demande'] ?>" aria-label="Refuser la demande">✖</button>

        <div popover id="accepter-<?= (int) $d['id_demande'] ?>" class="confirmation">
          <p>Accepter la demande de <?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']) ?> ? Son compte sera anonymisé définitivement.</p>
          <form method="post" class="actions-confirmation">
            <input type="hidden" name="id_demande" value="<?= (int) $d['id_demande'] ?>">
            <button type="button" class="btn" popovertarget="accepter-<?= (int) $d['id_demande'] ?>" popovertargetaction="hide">Annuler</button>
            <button type="submit" name="decision_rgpd" value="accepter" class="btn btn-danger">Accepter et anonymiser</button>
          </form>
        </div>

        <div popover id="refuser-<?= (int) $d['id_demande'] ?>" class="confirmation">
          <p>Refuser la demande de <?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']) ?> ?</p>
          <form method="post" class="actions-confirmation">
            <input type="hidden" name="id_demande" value="<?= (int) $d['id_demande'] ?>">
            <button type="button" class="btn" popovertarget="refuser-<?= (int) $d['id_demande'] ?>" popovertargetaction="hide">Annuler</button>
            <button type="submit" name="decision_rgpd" value="refuser" class="btn btn-navy">Refuser</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

</div>

<div class="card" id="modeles">
  <h2>Modèles globaux d'expérimentations</h2>

  <table>
    <tr>
      <th>Modèle</th>
      <th>Utilisations</th>
      <th>Actions</th>
    </tr>
    <?php foreach ($modeles as $m): ?>
      <tr>
        <td><?= htmlspecialchars($m['titre_modele']) ?></td>
        <td><?= (int) $m['utilisations'] ?> expérimentation(s)</td>
        <td>
          <button type="button" class="btn btn-danger" popovertarget="supprimer-<?= (int) $m['id_modele'] ?>">Supprimer</button>

          <div popover id="supprimer-<?= (int) $m['id_modele'] ?>" class="confirmation">
            <p>Supprimer le modèle « <?= htmlspecialchars($m['titre_modele']) ?> » ? Cette action est définitive.</p>

            <form method="post" class="actions-confirmation">
              <input type="hidden" name="id_modele" value="<?= (int) $m['id_modele'] ?>">
              <button type="button" class="btn" popovertarget="supprimer-<?= (int) $m['id_modele'] ?>" popovertargetaction="hide">Annuler</button>
              <button type="submit" name="supprimer_modele" class="btn btn-danger">Supprimer</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>

  <form method="post" class="form-modele">
    <input type="text" name="titre" placeholder="Titre du nouveau modèle" required>
    <input type="text" name="description" placeholder="Description (facultatif)">
    <button type="submit" name="creer_modele" class="btn btn-accent">+ Ajouter</button>
  </form>
</div>