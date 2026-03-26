<?php
$bp='../'; $active_page='mes_commandes';
require_once '../includes/db.php'; guard();
$u=me(); $page_title='Mes commandes — SwiftDrop';
$filtre=e($_GET['filtre']??'toutes');
$db=getDB();
$where="client_id={$u['id']}";
if($filtre!=='toutes') $where.=" AND statut='$filtre'";
$cmds=$db->query("SELECT * FROM commandes WHERE $where ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$statusLabel=['en_attente'=>'En attente','acceptee'=>'Acceptée','en_cours'=>'En cours','livree'=>'Livrée','annulee'=>'Annulée','litige'=>'Litige'];
$statusBadge=['en_attente'=>'b-gray','acceptee'=>'b-blue','en_cours'=>'b-orange','livree'=>'b-green','annulee'=>'b-red','litige'=>'b-red'];
require_once '../includes/header.php'; require_once '../includes/layout_open.php';
?>
<div class="page-wrap"><div class="page-main">
<div class="container py-4">
  <div class="d-flex align-items-center justify-content-between mb-4">
    <h1 style="font-size:24px;margin:0;">Mes commandes</h1>
    <a href="nouvelle_demande.php" class="btn-sd btn-primary-sd btn-sm-sd"><i class="bi bi-plus"></i>Nouvelle</a>
  </div>
  <!-- Filtres -->
  <div class="d-flex gap-2 flex-wrap mb-4">
    <?php foreach(['toutes'=>'Toutes','en_attente'=>'En attente','en_cours'=>'En cours','livree'=>'Livrées','annulee'=>'Annulées'] as $k=>$v):?>
    <a href="?filtre=<?=$k?>" class="badge-sd <?=$filtre===$k?'b-orange':'b-gray'?>" style="text-decoration:none;cursor:pointer;"><?=$v?></a>
    <?php endforeach;?>
  </div>
  <?php if(!$cmds):?>
  <div class="sd-card sd-card-body text-center py-5">
    <div style="font-size:48px;margin-bottom:12px;">📭</div>
    <h3 style="font-size:18px;">Aucune commande</h3>
    <a href="nouvelle_demande.php" class="btn-sd btn-primary-sd mt-3">Créer une demande</a>
  </div>
  <?php else:?>
  <div class="sd-card">
    <div class="table-responsive">
    <table class="sd-table">
      <thead><tr><th>Référence</th><th>Trajet</th><th>Montant</th><th>Statut</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($cmds as $c):?>
      <tr>
        <td><span style="font-family:var(--fd);font-weight:700;color:var(--sd-orange);"><?=e($c['reference'])?></span></td>
        <td style="font-size:13px;max-width:200px;">
          <div><?=e(mb_substr($c['lieu_enlevement'],0,25))?></div>
          <div style="color:var(--sd-muted);">→ <?=e(mb_substr($c['lieu_livraison'],0,25))?></div>
        </td>
        <td><strong><?=number_format($c['montant'],0,',',' ')?> F</strong></td>
        <td><span class="badge-sd <?=$statusBadge[$c['statut']]??'b-gray'?>"><?=$statusLabel[$c['statut']]??$c['statut']?></span></td>
        <td style="font-size:12px;color:var(--sd-muted);"><?=date('d/m/Y',strtotime($c['created_at']))?></td>
        <td>
          <div class="d-flex gap-1">
            <a href="suivi.php?id=<?=$c['id']?>" class="btn-sd btn-ghost-sd btn-sm-sd"><i class="bi bi-eye"></i></a>
            <?php if($c['statut']==='en_cours'):?>
            <a href="chat.php?id=<?=$c['id']?>" class="btn-sd btn-outline-sd btn-sm-sd"><i class="bi bi-chat-dots"></i></a>
            <?php endif;?>
          </div>
        </td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
    </div>
  </div>
  <?php endif;?>
</div>
</div>
<?php require_once '../includes/layout_close.php';
require_once '../includes/footer.php';?>
</div>
