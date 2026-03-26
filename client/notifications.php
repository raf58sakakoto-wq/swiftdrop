<?php $bp='../'; $active_page='notifications';
require_once '../includes/db.php'; guard();
$u=me(); $page_title='Notifications — SwiftDrop';
$db=getDB();
$db->query("UPDATE notifications SET lu=1 WHERE user_id={$u['id']}");
$notifs=$db->query("SELECT * FROM notifications WHERE user_id={$u['id']} ORDER BY created_at DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);
require_once '../includes/header.php'; require_once '../includes/layout_open.php';
?>
<div class="page-wrap"><div class="page-main"><div class="container py-4" style="max-width:680px;">
<h1 style="font-size:24px;margin-bottom:20px;">Notifications</h1>
<?php if(!$notifs):?>
<div class="sd-card sd-card-body text-center py-5"><div style="font-size:40px;margin-bottom:12px;">🔔</div><h3>Aucune notification</h3></div>
<?php else: foreach($notifs as $n):
  $icons=['info'=>'bi-info-circle','succes'=>'bi-check-circle-fill','alerte'=>'bi-exclamation-triangle-fill','erreur'=>'bi-x-circle-fill'];
  $colors=['info'=>'var(--sd-blue)','succes'=>'var(--sd-green)','alerte'=>'var(--sd-orange)','erreur'=>'var(--sd-red)'];
?>
<div class="sd-card sd-card-body mb-2" style="display:flex;gap:14px;align-items:flex-start;">
  <i class="bi <?=$icons[$n['type']]??'bi-bell'?>" style="font-size:20px;color:<?=$colors[$n['type']]??'var(--sd-orange)'?>;flex-shrink:0;margin-top:2px;"></i>
  <div style="flex:1;"><div style="font-weight:600;font-size:14px;"><?=e($n['titre']??'Notification')?></div><div style="font-size:13px;color:var(--sd-muted);"><?=e($n['message'])?></div><div style="font-size:11px;color:var(--sd-muted);margin-top:4px;"><?=date('d/m/Y H:i',strtotime($n['created_at']))?></div></div>
</div>
<?php endforeach;endif;?>
</div></div>
<?php require_once '../includes/layout_close.php';
require_once '../includes/footer.php';?>
</div>
