<?php
$bp='../'; $active_page='litiges';
require_once '../includes/db.php'; guard();
if(role()!=='admin'){header('Location: ../index.php');exit;}
$u=me(); $page_title='Litiges — SwiftDrop';
$db=getDB();
$litiges=$db->query("SELECT li.*,c.reference,c.montant,c.photo_colis,uc.nom as cnom,ul.nom as lnom FROM litiges li JOIN commandes c ON c.id=li.commande_id JOIN users uc ON uc.id=c.client_id LEFT JOIN users ul ON ul.id=c.livreur_id ORDER BY li.created_at DESC")->fetch_all(MYSQLI_ASSOC);
if(isset($_POST['resoudre'])){
  $lid=(int)$_POST['litige_id'];$decision=e($_POST['decision']);$res=e($_POST['resolution']??'');
  $db->query("UPDATE litiges SET statut='resolu',resolution='$res' WHERE id=$lid");
  // selon décision: rembourser client ou payer livreur
  $l=$db->query("SELECT * FROM litiges WHERE id=$lid")->fetch_assoc();
  $c=$db->query("SELECT * FROM commandes WHERE id={$l['commande_id']}")->fetch_assoc();
  if($decision==='rembourser') $db->query("UPDATE commandes SET statut='annulee',paiement_statut='rembourse' WHERE id={$c['id']}");
  else $db->query("UPDATE commandes SET paiement_statut='libere' WHERE id={$c['id']}");
  header('Location: litiges.php?ok=1');exit;
}
require_once '../includes/header.php'; require_once '../includes/layout_open.php';
?>
<div class="page-wrap"><div class="page-main">

  <?php if(isset($_GET['ok'])):?><div class="sd-alert al-success mb-3"><i class="bi bi-check-circle"></i>Litige résolu avec succès.</div><?php endif;?>
  <h1 style="font-size:24px;margin-bottom:20px;">Gestion des litiges</h1>
  <?php if(!$litiges):?>
  <div class="sd-card sd-card-body text-center py-5"><div style="font-size:40px;margin-bottom:12px;">✅</div><h3>Aucun litige</h3></div>
  <?php else: foreach($litiges as $lt):?>
  <div class="sd-card mb-4">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);background:<?=$lt['statut']==='ouvert'?'var(--sd-rl)':'var(--sd-bg)'?>;">
      <div class="d-flex align-items-center gap-3">
        <div>
          <div style="font-weight:700;"><?=e($lt['reference'])?> — <?=number_format($lt['montant'],0,',',' ')?> F</div>
          <div style="font-size:13px;color:var(--sd-muted);"><?=e($lt['cnom'])?> vs <?=e($lt['lnom']??'Sans livreur')?></div>
          <div style="font-size:12px;color:var(--sd-muted);"><?=date('d/m/Y H:i',strtotime($lt['created_at']))?></div>
        </div>
        <span class="badge-sd ms-auto <?=$lt['statut']==='ouvert'?'b-red':($lt['statut']==='resolu'?'b-green':'b-orange')?>"><?=$lt['statut']?></span>
      </div>
    </div>
    <div class="sd-card-body">
      <div class="row g-3">
        <div class="col-md-8">
          <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">Motif du litige</div>
          <p style="font-size:14px;margin-bottom:12px;"><?=nl2br(e($lt['motif']))?></p>
          <?php if($lt['resolution']):?>
          <div class="infobox"><strong>Résolution :</strong> <?=e($lt['resolution'])?></div>
          <?php endif;?>
        </div>
        <?php if(!empty($lt['photo_colis'])):?>
        <div class="col-md-4">
          <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">Photo du colis</div>
          <a href="../assets/img/colis/<?=e($lt['photo_colis'])?>" target="_blank">
            <img src="../assets/img/colis/<?=e($lt['photo_colis'])?>" style="width:100%;border-radius:12px;border:1px solid var(--sd-border);" alt="Colis">
          </a>
        </div>
        <?php endif;?>
      </div>
      <?php if($lt['statut']==='ouvert'):?>
      <form method="POST" class="mt-3">
        <input type="hidden" name="litige_id" value="<?=$lt['id']?>">
        <div class="fgroup">
          <label class="sd-label">Note de résolution</label>
          <textarea name="resolution" class="sd-input" rows="2" placeholder="Expliquez la décision prise…" style="height:auto;"></textarea>
        </div>
        <div class="d-flex gap-2 mt-2">
          <button type="submit" name="resoudre" value="1" class="btn-sd btn-danger-sd" onclick="document.querySelector('[name=decision]').value='rembourser'"><i class="bi bi-arrow-left-circle"></i>Rembourser le client</button>
          <button type="submit" name="resoudre" value="1" class="btn-sd btn-success-sd" onclick="document.querySelector('[name=decision]').value='payer'"><i class="bi bi-check2-circle"></i>Payer le livreur</button>
          <input type="hidden" name="decision" value="">
        </div>
      </form>
      <?php endif;?>
    </div>
  </div>
  <?php endforeach;endif;?>
</main>
</div>
</div>
<?php require_once '../includes/layout_close.php';
require_once '../includes/footer.php';?>
</div>
