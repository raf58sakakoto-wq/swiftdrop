<?php
// includes/sidebar.php
// Variables attendues : $bp (base path), $active_page (nom de la page active)
$u    = me();
$r    = role();
$page = $active_page ?? '';

$menus = [
  'client' => [
    ['label' => 'Tableau de bord',   'icon' => 'bi-house-fill',           'href' => 'dashboard.php',       'key' => 'dashboard'],
    ['label' => 'Nouvelle demande',  'icon' => 'bi-plus-circle-fill',     'href' => 'nouvelle_demande.php','key' => 'nouvelle_demande'],
    ['label' => 'Mes commandes',     'icon' => 'bi-box-seam',             'href' => 'mes_commandes.php',   'key' => 'mes_commandes'],
    ['label' => 'Suivi livraison',   'icon' => 'bi-geo-alt-fill',         'href' => 'suivi.php',           'key' => 'suivi'],
    ['label' => 'Messagerie',        'icon' => 'bi-chat-dots-fill',       'href' => 'chat.php',            'key' => 'chat'],
    ['label' => 'Notifications',     'icon' => 'bi-bell-fill',            'href' => 'notifications.php',   'key' => 'notifications'],
    ['sep' => true],
    ['label' => 'Mon profil',        'icon' => 'bi-person-fill',          'href' => 'profil.php',          'key' => 'profil'],
    ['label' => 'Paramètres',        'icon' => 'bi-gear-fill',            'href' => 'parametres.php',      'key' => 'parametres'],
  ],
  'livreur' => [
    ['label' => 'Tableau de bord',   'icon' => 'bi-house-fill',           'href' => 'dashboard.php',       'key' => 'dashboard'],
    ['label' => 'Missions dispo',    'icon' => 'bi-bicycle',              'href' => 'missions.php',        'key' => 'missions'],
    ['label' => 'Valider livraison', 'icon' => 'bi-check2-circle',        'href' => 'valider_livraison.php','key' => 'valider'],
    ['label' => 'Mes gains',         'icon' => 'bi-wallet2',              'href' => 'gains.php',           'key' => 'gains'],
    ['label' => 'Messagerie',        'icon' => 'bi-chat-dots-fill',       'href' => 'chat.php',            'key' => 'chat'],
    ['label' => 'Notifications',     'icon' => 'bi-bell-fill',            'href' => 'notifications.php',   'key' => 'notifications'],
    ['sep' => true],
    ['label' => 'Mon profil',        'icon' => 'bi-person-fill',          'href' => 'profil.php',          'key' => 'profil'],
    ['label' => 'Paramètres',        'icon' => 'bi-gear-fill',            'href' => 'parametres.php',      'key' => 'parametres'],
  ],
  'admin' => [
    ['label' => 'Dashboard',         'icon' => 'bi-speedometer2',         'href' => 'dashboard.php',       'key' => 'dashboard'],
    ['label' => 'Commandes',         'icon' => 'bi-box-seam',             'href' => 'commandes.php',       'key' => 'commandes'],
    ['label' => 'Livreurs',          'icon' => 'bi-bicycle',              'href' => 'livreurs.php',        'key' => 'livreurs'],
    ['label' => 'Utilisateurs',      'icon' => 'bi-people-fill',          'href' => 'utilisateurs.php',    'key' => 'utilisateurs'],
    ['sep' => true],
    ['label' => 'Litiges',           'icon' => 'bi-exclamation-triangle-fill','href' => 'litiges.php',     'key' => 'litiges'],
    ['label' => 'Notifications',     'icon' => 'bi-bell-fill',            'href' => 'notifications.php',   'key' => 'notifications'],
  ],
];

$links    = $menus[$r] ?? [];
$initials = $u ? strtoupper(mb_substr($u['nom'], 0, 1)) : '?';
?>

<!-- ════════════════════════════════════════════════════════
     SIDEBAR — affichée partout après connexion
     ════════════════════════════════════════════════════════ -->
<aside id="sd-sidebar" class="sd-sidebar-left">

  <!-- Logo -->
  <div class="sdl-logo">
    <a href="<?= $bp ?>index.php" class="sdl-brand">Swift<span>Drop</span></a>
    <!-- Bouton fermer (mobile) -->
    <button class="sdl-close" id="sdl-close" onclick="closeSidebar()" aria-label="Fermer">
      <i class="bi bi-x-lg"></i>
    </button>
  </div>

  <!-- Profil mini -->
  <div class="sdl-profile">
    <div class="sdl-avatar">
      <?php if(!empty($u['photo']) && $u['photo'] !== 'default.png'): ?>
        <img src="<?= $bp ?>assets/img/users/<?= htmlspecialchars($u['photo']) ?>" alt="">
      <?php else: ?>
        <?= $initials ?>
      <?php endif; ?>
    </div>
    <div class="sdl-profile-info">
      <div class="sdl-profile-name"><?= htmlspecialchars(explode(' ', $u['nom'])[0]) ?></div>
      <div class="sdl-profile-role"><?= ucfirst($r) ?></div>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sdl-nav">
    <?php foreach($links as $link): ?>
      <?php if(isset($link['sep'])): ?>
        <div class="sdl-sep"></div>
      <?php else:
        $isActive = ($page === $link['key']);
      ?>
      <a href="<?= htmlspecialchars($link['href']) ?>"
         class="sdl-link <?= $isActive ? 'active' : '' ?>">
        <i class="bi <?= $link['icon'] ?>"></i>
        <span><?= htmlspecialchars($link['label']) ?></span>
        <?php if($link['key'] === 'notifications'): ?>
          <span class="sdl-badge" id="notif-count" style="display:none;">0</span>
        <?php endif; ?>
      </a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>

  <!-- Déconnexion en bas -->
  <div class="sdl-footer">
    <a href="<?= $bp ?>auth/logout.php" class="sdl-link sdl-logout">
      <i class="bi bi-box-arrow-left"></i>
      <span>Déconnexion</span>
    </a>
  </div>

</aside>

<!-- Overlay mobile -->
<div class="sdl-overlay" id="sdl-overlay" onclick="closeSidebar()"></div>