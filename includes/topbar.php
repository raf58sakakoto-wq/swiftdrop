<?php
// includes/topbar.php
// Affiche la topbar avec hamburger (mobile) et actions rapides
$u        = me();
$r        = role();
$initials = $u ? strtoupper(mb_substr($u['nom'], 0, 1)) : '?';
?>
<header class="sd-topbar">

  <!-- Hamburger (mobile uniquement) -->
  <button class="sdl-hamburger" id="sdl-hamburger" onclick="openSidebar()" aria-label="Menu">
    <span></span><span></span><span></span>
  </button>

  <!-- Titre de la page courante -->
  <div class="sd-topbar-title"><?= htmlspecialchars($page_title ?? 'SwiftDrop') ?></div>

  <!-- Actions droite -->
  <div class="sd-topbar-right">

    <!-- Bouton "Nouvelle demande" (client uniquement) -->
    <?php if($r === 'client'): ?>
    <a href="nouvelle_demande.php" class="sd-topbar-btn d-none d-md-inline-flex">
      <i class="bi bi-plus-circle-fill"></i>
      <span>Nouvelle demande</span>
    </a>
    <?php endif; ?>

    <!-- Notifications -->
    <a href="notifications.php" class="sd-topbar-icon" id="btn-notif" title="Notifications">
      <i class="bi bi-bell"></i>
      <span class="sd-topbar-dot" id="topbar-notif-dot" style="display:none;"></span>
    </a>

    <!-- Avatar + dropdown -->
    <div class="dropdown">
      <div class="sd-topbar-avatar" data-bs-toggle="dropdown" role="button" aria-label="Mon compte">
        <?php if(!empty($u['photo']) && $u['photo'] !== 'default.png'): ?>
          <img src="<?= $bp ?>assets/img/users/<?= htmlspecialchars($u['photo']) ?>" alt="">
        <?php else: ?>
          <?= $initials ?>
        <?php endif; ?>
      </div>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0"
          style="border-radius:14px;min-width:200px;padding:8px;margin-top:6px;">
        <li>
          <div style="padding:8px 12px 10px;border-bottom:1px solid var(--bd);">
            <div style="font-weight:700;font-size:14px;"><?= htmlspecialchars($u['nom']) ?></div>
            <div style="font-size:12px;color:var(--mu);"><?= htmlspecialchars($u['telephone']) ?></div>
          </div>
        </li>
        <li><a class="dropdown-item py-2 rounded-2" href="profil.php">
          <i class="bi bi-person me-2" style="color:var(--or);"></i>Mon profil</a></li>
        <li><a class="dropdown-item py-2 rounded-2" href="parametres.php">
          <i class="bi bi-gear me-2" style="color:var(--or);"></i>Paramètres</a></li>
        <li><hr class="dropdown-divider my-1"></li>
        <li><a class="dropdown-item py-2 rounded-2 text-danger" href="<?= $bp ?>auth/logout.php">
          <i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
      </ul>
    </div>
  </div>

</header>
