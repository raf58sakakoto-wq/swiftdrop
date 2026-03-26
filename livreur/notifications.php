<?php
$bp='../'; $active_page='notifications';
require_once '../includes/db.php'; guard();
if(role()!=='livreur'){ header('Location:../client/dashboard.php'); exit; }
$page_title='Notifications — SwiftDrop';
$u=me(); $db=getDB();

// Marquer toutes comme lues au chargement
$db->query("UPDATE notifications SET lu=1 WHERE user_id={$u['id']} AND lu=0");

// Supprimer une notification
if(isset($_GET['delete'])){
    $did=(int)$_GET['delete'];
    $db->query("DELETE FROM notifications WHERE id=$did AND user_id={$u['id']}");
    header('Location: notifications.php'); exit;
}

// Tout supprimer
if(isset($_GET['delete_all'])){
    $db->query("DELETE FROM notifications WHERE user_id={$u['id']}");
    header('Location: notifications.php'); exit;
}

// Filtre
$filtre = $_GET['filtre'] ?? 'toutes';
$where  = "user_id={$u['id']}";
if($filtre === 'mission')    $where .= " AND type='info'";
if($filtre === 'paiement')   $where .= " AND type='paiement'";
if($filtre === 'systeme')    $where .= " AND type='systeme'";

$notifs = $db->query(
    "SELECT * FROM notifications WHERE $where ORDER BY created_at DESC LIMIT 50"
)->fetch_all(MYSQLI_ASSOC);

$nb_total = $db->query("SELECT COUNT(*) c FROM notifications WHERE user_id={$u['id']}")->fetch_assoc()['c'];

// AJAX notif count
if(isset($_GET['action'])&&$_GET['action']==='notif_count'){
    header('Content-Type:application/json');
    echo json_encode(['count'=>0]); exit;
}

require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 style="font-size:24px;margin-bottom:2px;">Notifications</h1>
    <p class="text-muted" style="font-size:14px;"><?=$nb_total?> notification<?=$nb_total>1?'s':''?> au total</p>
  </div>
  <?php if($notifs): ?>
  <a href="?delete_all=1"
     onclick="return confirm('Supprimer toutes les notifications ?')"
     class="btn-sd btn-outline-sd btn-sm-sd" style="color:var(--sd-red);border-color:var(--sd-red);">
    <i class="bi bi-trash3"></i>Tout effacer
  </a>
  <?php endif; ?>
</div>

<!-- Filtres -->
<div class="sd-card mb-4">
  <div class="sd-card-body">
    <div class="d-flex gap-2 flex-wrap">
      <?php foreach([
        'toutes'   => 'Toutes',
        'mission'  => '🏍️ Missions',
        'paiement' => '💰 Paiements',
        'systeme'  => '⚙️ Système',
      ] as $k=>$v): ?>
      <a href="?filtre=<?=$k?>"
         class="badge-sd <?=$filtre===$k?'b-orange':'b-gray'?>"
         style="text-decoration:none;padding:7px 14px;font-size:12px;cursor:pointer;">
        <?=$v?>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Liste notifications -->
<div class="sd-card">
<?php if(!$notifs): ?>
  <div class="sd-card-body text-center py-5">
    <div style="font-size:48px;margin-bottom:16px;">🔔</div>
    <h3 style="font-size:18px;margin-bottom:8px;">Aucune notification</h3>
    <p class="text-muted" style="font-size:14px;">Vous êtes à jour ! Les nouvelles missions et paiements apparaîtront ici.</p>
  </div>
<?php else:
  $typeIco  = ['info'=>'bi-bicycle','paiement'=>'bi-wallet2','systeme'=>'bi-gear-fill','alerte'=>'bi-exclamation-triangle-fill'];
  $typeBg   = ['info'=>'var(--sd-ol)','paiement'=>'var(--sd-gl)','systeme'=>'var(--sd-bg)','alerte'=>'var(--sd-rl)'];
  $typeClr  = ['info'=>'var(--sd-orange)','paiement'=>'var(--sd-green)','systeme'=>'var(--sd-muted)','alerte'=>'var(--sd-red)'];
  foreach($notifs as $i=>$n):
    $ico = $typeIco[$n['type']]  ?? 'bi-bell-fill';
    $bg  = $typeBg[$n['type']]   ?? 'var(--sd-bg)';
    $clr = $typeClr[$n['type']]  ?? 'var(--sd-muted)';
    $ago = time() - strtotime($n['created_at']);
    if($ago < 60)           $when = 'À l\'instant';
    elseif($ago < 3600)     $when = floor($ago/60).'min';
    elseif($ago < 86400)    $when = floor($ago/3600).'h';
    else                    $when = date('d/m/Y',strtotime($n['created_at']));
?>
  <div style="display:flex;align-items:flex-start;gap:14px;padding:16px;border-bottom:1px solid var(--sd-border);<?=$n['lu']?'':'background:var(--sd-ol);'?>">

    <!-- Icône type -->
    <div style="width:42px;height:42px;border-radius:12px;background:<?=$bg?>;display:flex;align-items:center;justify-content:center;color:<?=$clr?>;font-size:18px;flex-shrink:0;">
      <i class="bi <?=$ico?>"></i>
    </div>

    <!-- Contenu -->
    <div style="flex:1;min-width:0;">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:4px;">
        <div style="font-weight:700;font-size:14px;<?=$n['lu']?'':'color:var(--sd-orange);'?>"><?=e($n['titre'])?></div>
        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
          <span style="font-size:11px;color:var(--sd-muted);"><?=$when?></span>
          <?php if(!$n['lu']): ?>
          <span style="width:8px;height:8px;border-radius:50%;background:var(--sd-orange);display:inline-block;"></span>
          <?php endif; ?>
        </div>
      </div>
      <div style="font-size:13px;color:var(--sd-muted);line-height:1.5;"><?=e($n['message'])?></div>

      <!-- Lien action selon le type -->
      <?php if($n['type']==='info'): ?>
      <a href="missions.php" class="btn-sd btn-primary-sd btn-sm-sd mt-2 d-inline-flex" style="font-size:12px;">
        <i class="bi bi-bicycle"></i>Voir les missions
      </a>
      <?php elseif($n['type']==='paiement'): ?>
      <a href="gains.php" class="btn-sd btn-ghost-sd btn-sm-sd mt-2 d-inline-flex" style="font-size:12px;">
        <i class="bi bi-wallet2"></i>Voir mes gains
      </a>
      <?php endif; ?>
    </div>

    <!-- Supprimer -->
    <a href="?delete=<?=$n['id']?>&filtre=<?=$filtre?>"
       style="color:var(--sd-muted);text-decoration:none;padding:4px;border-radius:6px;flex-shrink:0;"
       title="Supprimer"
       onmouseover="this.style.color='var(--sd-red)'"
       onmouseout="this.style.color='var(--sd-muted)'">
      <i class="bi bi-x-lg" style="font-size:14px;"></i>
    </a>
  </div>
<?php endforeach; endif; ?>
</div>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php'; ?>