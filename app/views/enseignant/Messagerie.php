<?php
// Messagerie : notifications reçues (nouvelles inscriptions, messages de l'administrateur...)
// Le contrôleur donne : $notifications

$nbNonLues = 0;
foreach ($notifications as $notification) {
    if ($notification['est_lu'] == 0) {
        $nbNonLues++;
    }
}
$lienPage = BASE_URL . '/index.php?page=messagerie-enseignant';
?>

<div class="page-head">
  <div>
    <h1>Messagerie</h1>
    <p class="sub"><?= $nbNonLues ?> message(s) non lu(s)</p>
  </div>
  <?php if ($nbNonLues > 0): ?>
    <form class="tools" method="post" action="<?= $lienPage ?>">
      <input type="hidden" name="id_notification" value="0">
      <button class="btn">Tout marquer comme lu</button>
    </form>
  <?php endif; ?>
</div>

<div class="card">
  <?php if (count($notifications) == 0): ?>
    <p class="muted">Aucun message.</p>
  <?php endif; ?>

  <?php foreach ($notifications as $notification): ?>
    <div class="list-row <?= $notification['est_lu'] == 0 ? 'non-lu' : '' ?>">
      <div class="grow">
        <strong><?= htmlspecialchars($notification['message']) ?></strong>
        <span class="muted">Reçu le <?= date('d/m/Y à H:i', strtotime($notification['date_envoi'])) ?></span>
      </div>
      <?php if ($notification['est_lu'] == 0): ?>
        <form method="post" action="<?= $lienPage ?>">
          <input type="hidden" name="id_notification" value="<?= $notification['id_notification'] ?>">
          <button class="btn btn-petit">Marquer comme lu</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
