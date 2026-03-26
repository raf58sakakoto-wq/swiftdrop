<?php
$bp='../'; $active_page='dashboard';
require_once '../includes/db.php'; guard();
if(role()!=='admin'){header('Location:../index.php');exit;}
$page_title='Administration — SwiftDrop';
$u=me(); $db=getDB();
$stats=[
  'commandes'  =>$db->query("SELECT COUNT(*) c FROM commandes")->fetch_assoc()['c'],
  'today'      =>$db->query("SELECT COUNT(*) c FROM commandes WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['c'],
  'ca_total'   =>$db->query("SELECT COALESCE(SUM(commission),0) s FROM commandes WHERE statut='livree'")->fetch_assoc()['s'],
  'livreurs'   =>$db->query("SELECT COUNT(*) c FROM livreurs WHERE validation='valide'")->fetch_assoc()['c'],
  'clients'    =>$db->query("SELECT COUNT(*) c FROM users WHERE role='client'")->fetch_assoc()['c'],
  'litiges'    =>$db->query("SELECT COUNT(*) c FROM litiges WHERE statut='ouvert'")->fetch_assoc()['c'],
  'en_attente' =>$db->query("SELECT COUNT(*) c FROM livreurs WHERE validation='en_attente'")->fetch_assoc()['c'],
];
$recents=$db->query("SELECT c.*,uc.nom cnom,ul.nom lnom FROM commandes c JOIN users uc ON uc.id=c.client_id LEFT JOIN users ul ON ul.id=c.livreur_id ORDER BY c.created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
$sb=['en_attente'=>'b-gray','acceptee'=>'b-blue','en_cours'=>'b-orange','livree'=>'b-green','annulee'=>'b-red','litige'=>'b-red'];
if(isset($_GET['action'])&&$_GET['action']==='notif_count'){header('Content-Type:application/json');echo json_encode(['count'=>0]);exit;}
require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 style="font-size:24px;margin-bottom:2px;">Tableau de bord</h1>
    <p class="text-muted" style="font-size:14px;"><?=date('l d F Y')?></p>
  </div>
  <a href="livreurs.php?filtre=en_attente" class="btn-sd btn-primary-sd btn-sm-sd"><i class="bi bi-person-check"></i>Valider livreurs</a>
</div>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-2"><div class="sd-stat"><div class="val"><?=$stats['commandes']?></div><div class="lbl">Commandes</div></div></div>
  <div class="col-6 col-lg-2"><div class="sd-stat blue"><div class="val"><?=$stats['today']?></div><div class="lbl">Aujourd'hui</div></div></div>
  <div class="col-6 col-lg-2"><div class="sd-stat green"><div class="val"><?=number_format($stats['ca_total'],0,',',' ')?> F</div><div class="lbl">Commissions</div></div></div>
  <div class="col-6 col-lg-2"><div class="sd-stat"><div class="val"><?=$stats['livreurs']?></div><div class="lbl">Livreurs actifs</div></div></div>
  <div class="col-6 col-lg-2"><div class="sd-stat"><div class="val"><?=$stats['clients']?></div><div class="lbl">Clients</div></div></div>
  <div class="col-6 col-lg-2"><div class="sd-stat" style="<?=$stats['litiges']>0?'background:var(--sd-rl);':''?>"><div class="val" style="<?=$stats['litiges']>0?'color:var(--sd-red);':''?>"><?=$stats['litiges']?></div><div class="lbl">Litiges</div></div></div>
</div>
<?php if($stats['en_attente']>0):?>
<div class="sd-alert al-blue mb-4"><i class="bi bi-person-clock"></i><span><strong><?=$stats['en_attente']?> livreur(s)</strong> en attente. <a href="livreurs.php?filtre=en_attente">Vérifier →</a></span></div>
<?php endif;?>
<div class="sd-card">
  <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);display:flex;justify-content:space-between;align-items:center;">
    <h2 style="font-size:16px;margin:0;">Dernières commandes</h2>
    <a href="commandes.php" class="btn-sd btn-ghost-sd btn-sm-sd">Voir tout <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="table-responsive">
    <table class="sd-table">
      <thead><tr><th>Réf.</th><th>Client</th><th>Livreur</th><th>Trajet</th><th>Montant</th><th>Statut</th><th>Date</th><th></th></tr></thead>
      <tbody>
        <?php foreach($recents as $r):?>
        <tr>
          <td><span style="font-family:var(--fd);font-weight:700;color:var(--sd-orange);font-size:13px;"><?=e($r['reference'])?></span></td>
          <td style="font-size:13px;"><?=e($r['cnom'])?></td>
          <td style="font-size:13px;"><?=$r['lnom']?'<span class="badge-sd b-green" style="font-size:10px;">✓</span> '.e($r['lnom']):'<span class="text-muted">—</span>'?></td>
          <td style="font-size:12px;"><div><?=e(mb_substr($r['lieu_enlevement'],0,18))?></div><div style="color:var(--sd-muted);">→ <?=e(mb_substr($r['lieu_livraison'],0,18))?></div></td>
          <td style="font-size:13px;font-weight:600;"><?=number_format($r['montant'],0,',',' ')?> F</td>
          <td><span class="badge-sd <?=$sb[$r['statut']]??'b-gray'?>" style="font-size:10px;"><?=ucfirst($r['statut'])?></span></td>
          <td style="font-size:11px;color:var(--sd-muted);"><?=date('d/m H:i',strtotime($r['created_at']))?></td>
          <td><a href="#" class="btn-sd btn-ghost-sd btn-sm-sd" style="padding:5px 10px;"><i class="bi bi-eye"></i></a></td>
        </tr>
        <?php endforeach;?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php';?>
