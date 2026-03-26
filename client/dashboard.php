<?php
$bp='../'; $active_page='dashboard';
require_once '../includes/db.php'; guard();
$page_title='Tableau de bord — SwiftDrop';
$u=me(); $db=getDB();
$stats=$db->query("SELECT COUNT(*) c,COALESCE(SUM(montant),0) total FROM commandes WHERE client_id={$u['id']}")->fetch_assoc();
$recent=$db->query("SELECT * FROM commandes WHERE client_id={$u['id']} ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$sl=['en_attente'=>'En attente','acceptee'=>'Acceptée','en_cours'=>'En cours','livree'=>'Livrée','annulee'=>'Annulée','litige'=>'Litige'];
$sb=['en_attente'=>'b-gray','acceptee'=>'b-blue','en_cours'=>'b-orange','livree'=>'b-green','annulee'=>'b-red','litige'=>'b-red'];
if(isset($_GET['action'])&&$_GET['action']==='notif_count'){
  $nb=$db->query("SELECT COUNT(*) c FROM notifications WHERE user_id={$u['id']} AND lu=0")->fetch_assoc()['c'];
  header('Content-Type:application/json');echo json_encode(['count'=>(int)$nb]);exit;
}
require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>
<?php if(isset($_GET['welcome'])):?>
<div class="sd-alert al-success mb-4"><i class="bi bi-hand-thumbs-up"></i><span>Bienvenue <strong><?=e($u['nom'])?></strong> ! Votre compte est activé.</span></div>
<?php endif;?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 style="font-size:24px;margin-bottom:2px;">Bonjour, <?=e(explode(' ',$u['nom'])[0])?> 👋</h1>
    <p class="text-muted" style="font-size:14px;">Que souhaitez-vous envoyer aujourd'hui ?</p>
  </div>
  <a href="nouvelle_demande.php" class="btn-sd btn-primary-sd"><i class="bi bi-plus-circle"></i>Nouvelle demande</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="sd-stat"><div class="val"><?=(int)($stats['c']??0)?></div><div class="lbl">Commandes totales</div></div></div>
  <div class="col-6 col-md-3"><div class="sd-stat green"><div class="val"><?=number_format($stats['total']??0,0,',',' ')?> F</div><div class="lbl">Total dépensé</div></div></div>
  <div class="col-6 col-md-3"><div class="sd-stat blue"><div class="val">4.8 ★</div><div class="lbl">Note livreurs</div></div></div>
  <div class="col-6 col-md-3"><div class="sd-stat"><div class="val">45 min</div><div class="lbl">Délai moyen</div></div></div>
</div>

<div class="row g-3 mb-4">
  <?php foreach([
    ['nouvelle_demande.php','bi-plus-circle','var(--sd-ol)','var(--sd-orange)','Nouvelle demande'],
    ['mes_commandes.php','bi-box-seam','var(--sd-gl)','var(--sd-green)','Mes commandes'],
    ['suivi.php','bi-geo-alt-fill','var(--sd-bl)','var(--sd-blue)','Suivi livraison'],
    ['notifications.php','bi-bell-fill','#f3e5f5','#7b1fa2','Notifications'],
  ] as [$href,$ico,$bg,$clr,$lbl]):?>
  <div class="col-6 col-md-3">
    <a href="<?=$href?>" class="sd-card sd-card-body d-block text-decoration-none text-center" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
      <div style="width:50px;height:50px;background:<?=$bg?>;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;color:<?=$clr?>;margin:0 auto 10px;"><i class="bi <?=$ico?>"></i></div>
      <div style="font-weight:700;font-size:13px;"><?=$lbl?></div>
    </a>
  </div>
  <?php endforeach;?>
</div>

<div class="sd-card">
  <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);display:flex;justify-content:space-between;align-items:center;">
    <h2 style="font-size:16px;margin:0;">Commandes récentes</h2>
    <a href="mes_commandes.php" class="btn-sd btn-ghost-sd btn-sm-sd">Voir tout <i class="bi bi-arrow-right"></i></a>
  </div>
  <?php if(!$recent):?>
  <div class="sd-card-body text-center py-5">
    <div style="font-size:48px;margin-bottom:12px;">📦</div>
    <h3 style="font-size:18px;margin-bottom:8px;">Aucune commande</h3>
    <a href="nouvelle_demande.php" class="btn-sd btn-primary-sd mt-2 d-inline-flex"><i class="bi bi-plus-circle"></i>Commencer</a>
  </div>
  <?php else:?>
  <div class="table-responsive">
    <table class="sd-table">
      <thead><tr><th>Référence</th><th>Trajet</th><th>Montant</th><th>Statut</th><th>Date</th><th></th></tr></thead>
      <tbody>
        <?php foreach($recent as $cmd):?>
        <tr>
          <td><span style="font-family:var(--fd);font-weight:700;color:var(--sd-orange);"><?=e($cmd['reference'])?></span></td>
          <td style="font-size:13px;"><div><?=e(mb_substr($cmd['lieu_enlevement'],0,22))?></div><div style="color:var(--sd-muted);">→ <?=e(mb_substr($cmd['lieu_livraison'],0,22))?></div></td>
          <td><strong><?=number_format($cmd['montant'],0,',',' ')?> F</strong></td>
          <td><span class="badge-sd <?=$sb[$cmd['statut']]??'b-gray'?>"><?=$sl[$cmd['statut']]??$cmd['statut']?></span></td>
          <td style="font-size:12px;color:var(--sd-muted);"><?=date('d/m/Y H:i',strtotime($cmd['created_at']))?></td>
          <td><a href="suivi.php?id=<?=$cmd['id']?>" class="btn-sd btn-ghost-sd btn-sm-sd"><i class="bi bi-eye"></i></a></td>
        </tr>
        <?php endforeach;?>
      </tbody>
    </table>
  </div>
  <?php endif;?>
</div>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php';?>
