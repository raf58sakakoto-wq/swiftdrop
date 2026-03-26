<?php $bp='../'; $active_page='gains';
require_once '../includes/db.php'; guard();
if(role()!=='livreur'){header('Location: ../client/dashboard.php');exit;}
$u=me(); $page_title='Mes gains — SwiftDrop';
$db=getDB();
$gains=$db->query("SELECT c.*,u.nom as cnom FROM commandes c JOIN users u ON u.id=c.client_id WHERE c.livreur_id={$u['id']} AND c.statut='livree' ORDER BY c.updated_at DESC")->fetch_all(MYSQLI_ASSOC);
$lv=$db->query("SELECT solde,nb_courses,note_moyenne FROM livreurs WHERE user_id={$u['id']} LIMIT 1")->fetch_assoc();
require_once '../includes/header.php'; require_once '../includes/layout_open.php';
?>
<div class="page-wrap"><div class="page-main">
<div class="container py-4">
  <h1 style="font-size:24px;margin-bottom:20px;">Mes gains</h1>
  <div class="row g-3 mb-4">
    <div class="col-md-4"><div class="sd-stat green"><div class="val"><?=number_format($lv['solde']??0,0,',',' ')?> F</div><div class="lbl">Solde disponible</div></div></div>
    <div class="col-md-4"><div class="sd-stat"><div class="val"><?=$lv['nb_courses']??0?></div><div class="lbl">Courses effectuées</div></div></div>
    <div class="col-md-4"><div class="sd-stat blue"><div class="val"><?=number_format($lv['note_moyenne']??5,1)?>★</div><div class="lbl">Note moyenne</div></div></div>
  </div>
  <div class="sd-card">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);"><h2 style="font-size:16px;margin:0;">Historique des gains</h2></div>
    <?php if(!$gains):?><div class="sd-card-body text-center py-4"><p class="text-muted">Aucune course livrée pour l'instant.</p></div>
    <?php else:?><div class="table-responsive"><table class="sd-table"><thead><tr><th>Réf.</th><th>Client</th><th>Trajet</th><th>Gain</th><th>Date</th></tr></thead><tbody>
    <?php foreach($gains as $g):?>
    <tr><td><span style="font-family:var(--fd);color:var(--sd-orange);font-weight:700;"><?=e($g['reference'])?></span></td><td><?=e($g['cnom'])?></td><td style="font-size:12px;"><?=e(mb_substr($g['lieu_enlevement'],0,18))?> → <?=e(mb_substr($g['lieu_livraison'],0,18))?></td><td><strong class="text-orange"><?=number_format($g['montant']*0.80,0,',',' ')?> F</strong></td><td style="font-size:12px;color:var(--sd-muted);"><?=date('d/m/Y',strtotime($g['updated_at']))?></td></tr>
    <?php endforeach;?></tbody></table></div><?php endif;?>
  </div>
</div></div>
<?php require_once '../includes/layout_close.php';
require_once '../includes/footer.php';?>
</div>
