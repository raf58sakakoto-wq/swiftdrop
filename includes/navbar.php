<?php
// includes/navbar.php
$u = me();
$r = role();
$navLinks = match($r) {
  'client'  => [
    ['href'=>$bp.'client/dashboard.php',      'ico'=>'bi-house',         'lbl'=>'Accueil'],
    ['href'=>$bp.'client/nouvelle_demande.php','ico'=>'bi-plus-circle',   'lbl'=>'Nouvelle demande'],
    ['href'=>$bp.'client/mes_commandes.php',   'ico'=>'bi-box-seam',      'lbl'=>'Mes commandes'],
    ['href'=>$bp.'client/profil.php',          'ico'=>'bi-person-circle', 'lbl'=>'Profil'],
  ],
  'livreur' => [
    ['href'=>$bp.'livreur/dashboard.php',  'ico'=>'bi-house',         'lbl'=>'Tableau de bord'],
    ['href'=>$bp.'livreur/missions.php',   'ico'=>'bi-bicycle',       'lbl'=>'Missions'],
    ['href'=>$bp.'livreur/gains.php',      'ico'=>'bi-wallet2',       'lbl'=>'Mes gains'],
    ['href'=>$bp.'livreur/profil.php',     'ico'=>'bi-person-circle', 'lbl'=>'Profil'],
  ],
  'admin'   => [
    ['href'=>$bp.'admin/dashboard.php',    'ico'=>'bi-speedometer2',  'lbl'=>'Dashboard'],
    ['href'=>$bp.'admin/commandes.php',    'ico'=>'bi-box-seam',      'lbl'=>'Commandes'],
    ['href'=>$bp.'admin/livreurs.php',     'ico'=>'bi-bicycle',       'lbl'=>'Livreurs'],
    ['href'=>$bp.'admin/litiges.php',      'ico'=>'bi-exclamation-triangle','lbl'=>'Litiges'],
    ['href'=>$bp.'admin/utilisateurs.php', 'ico'=>'bi-people',        'lbl'=>'Utilisateurs'],
  ],
  default => []
};
$cur = $_SERVER['PHP_SELF'];
$initials = $u ? strtoupper(substr($u['nom'],0,1)) : '?';
?>
<nav class="sd-navbar">
  <div class="inner">
    <a href="<?=$bp?>index.php" class="sd-brand">Swift<span>Drop</span></a>

    <?php if($u): ?>
    <div class="sd-nav-links">
      <?php foreach($navLinks as $l): ?>
      <a href="<?=e($l['href'])?>" class="sd-nav-link <?=strpos($cur,$l['href'])!==false?'active':''?>">
        <i class="bi <?=e($l['ico'])?>"></i><?=e($l['lbl'])?>
      </a>
      <?php endforeach; ?>
    </div>
    <div class="sd-nav-right">
      <a href="<?=$bp?>client/notifications.php" class="sd-nav-notif" title="Notifications">
        <i class="bi bi-bell"></i>
        <span class="notif-dot"></span>
      </a>
      <div class="dropdown">
        <div class="sd-nav-avatar" data-bs-toggle="dropdown">
          <?php if(!empty($u['photo']) && $u['photo']!=='default.png'): ?>
            <img src="<?=$bp?>assets/img/users/<?=e($u['photo'])?>" alt="">
          <?php else: ?><?=$initials?><?php endif; ?>
        </div>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius:14px;min-width:200px;padding:8px;">
          <li><div class="px-3 py-2 border-bottom mb-1">
            <div class="fw-bold" style="font-size:14px;"><?=e($u['nom'])?></div>
            <div class="text-muted" style="font-size:12px;"><?=ucfirst($r)?></div>
          </div></li>
          <li><a class="dropdown-item rounded-2 py-2" href="<?=$bp?><?=$r?>/profil.php"><i class="bi bi-person me-2 text-orange"></i>Mon profil</a></li>
          <li><a class="dropdown-item rounded-2 py-2" href="<?=$bp?><?=$r?>/parametres.php"><i class="bi bi-gear me-2 text-orange"></i>Paramètres</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item rounded-2 py-2 text-danger" href="<?=$bp?>auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
        </ul>
      </div>
    </div>
    <?php else: ?>
    <div class="sd-nav-right">
      <a href="<?=$bp?>auth/login.php" class="btn-sd btn-outline-sd btn-sm-sd">Se connecter</a>
      <a href="<?=$bp?>auth/register_client.php" class="btn-sd btn-primary-sd btn-sm-sd">S'inscrire</a>
    </div>
    <?php endif; ?>

    <!-- Hamburger mobile -->
    <button class="hamburger" id="hamburger" onclick="toggleMenu()">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<!-- Menu mobile -->
<div class="sd-mobile-menu" id="mobileMenu">
  <?php if($u): ?>
    <div class="d-flex align-items-center gap-3 mb-4 p-2">
      <div class="lav" style="width:48px;height:48px;"><?=$initials?></div>
      <div><div class="fw-bold"><?=e($u['nom'])?></div><div class="text-muted" style="font-size:12px;"><?=ucfirst($r)?></div></div>
    </div>
    <?php foreach($navLinks as $l): ?>
    <a href="<?=e($l['href'])?>" class="sd-mobile-link">
      <i class="bi <?=e($l['ico'])?>" style="font-size:20px;color:var(--sd-orange);"></i><?=e($l['lbl'])?>
    </a>
    <?php endforeach; ?>
    <a href="<?=$bp?>auth/logout.php" class="sd-mobile-link" style="color:var(--sd-red);margin-top:16px;">
      <i class="bi bi-box-arrow-right" style="font-size:20px;"></i>Déconnexion
    </a>
  <?php else: ?>
    <a href="<?=$bp?>auth/login.php" class="sd-mobile-link"><i class="bi bi-box-arrow-in-right" style="font-size:20px;color:var(--sd-orange);"></i>Se connecter</a>
    <a href="<?=$bp?>auth/register_client.php" class="sd-mobile-link"><i class="bi bi-person-plus" style="font-size:20px;color:var(--sd-orange);"></i>S'inscrire gratuitement</a>
    <a href="<?=$bp?>auth/register_livreur.php" class="sd-mobile-link"><i class="bi bi-bicycle" style="font-size:20px;color:var(--sd-orange);"></i>Devenir livreur</a>
  <?php endif; ?>
</div>
