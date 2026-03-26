<?php
$bp='../'; $active_page='valider';
require_once '../includes/db.php'; guard();
if(role()!=='livreur'){header('Location: ../client/dashboard.php');exit;}
$u=me(); $page_title='Valider livraison — SwiftDrop'; $err=''; $ok='';
$id=(int)($_GET['id']??0);
$db=getDB();
// Si id précisé, récupérer la commande
$cmd=null;
if($id) $cmd=$db->query("SELECT * FROM commandes WHERE id=$id AND livreur_id={$u['id']} AND statut='en_cours' LIMIT 1")->fetch_assoc();

if($_SERVER['REQUEST_METHOD']==='POST'){
  $code_saisi=trim(($_POST['c1']??'').($_POST['c2']??'').($_POST['c3']??'').($_POST['c4']??''));
  $cmd_id=(int)($_POST['cmd_id']??0);
  $c2=$db->query("SELECT * FROM commandes WHERE id=$cmd_id AND livreur_id={$u['id']} AND statut='en_cours' LIMIT 1")->fetch_assoc();
  if(!$c2){$err='Commande introuvable.';}
  elseif($code_saisi!==$c2['code_validation']){$err='Code incorrect. Demandez au destinataire son SMS.';}
  else{
    $gains=round($c2['montant']*0.80,2);
    $db->query("UPDATE commandes SET statut='livree',paiement_statut='libere' WHERE id=$cmd_id");
    $db->query("UPDATE livreurs SET solde=solde+$gains,nb_courses=nb_courses+1 WHERE user_id={$u['id']}");
    // Notif client
    $db->query("INSERT INTO notifications(user_id,titre,message,type)VALUES({$c2['client_id']},'Livraison confirmée','Votre colis #{$c2['reference']} a été livré. Merci !','succes')");
    $ok='Livraison validée ! '.number_format($gains,0,',',' ').' F ajoutés à votre solde.';
  }
}
// Missions en cours du livreur
$missions=$db->query("SELECT c.*,u.nom as cnom FROM commandes c JOIN users u ON u.id=c.client_id WHERE c.livreur_id={$u['id']} AND c.statut='en_cours' ORDER BY c.created_at DESC")->fetch_all(MYSQLI_ASSOC);
require_once '../includes/header.php'; require_once '../includes/layout_open.php';
?>
<div class="page-wrap"><div class="page-main">
<div class="container py-4" style="max-width:560px;">
  <a href="dashboard.php" class="text-muted d-block mb-3" style="font-size:13px;"><i class="bi bi-arrow-left me-1"></i>Tableau de bord</a>
  <h1 style="font-size:24px;margin-bottom:4px;">Valider une livraison</h1>
  <p class="text-muted" style="font-size:13px;margin-bottom:24px;">Saisissez le code SMS reçu par le destinataire</p>

  <?php if($ok):?><div class="sd-alert al-success"><i class="bi bi-check-circle"></i><?=e($ok)?></div><?php endif;?>
  <?php if($err):?><div class="sd-alert al-error"><i class="bi bi-exclamation-circle"></i><?=e($err)?></div><?php endif;?>

  <?php if(!$missions):?>
  <div class="sd-card sd-card-body text-center py-5">
    <div style="font-size:48px;margin-bottom:12px;">✅</div>
    <h3>Aucune livraison en cours</h3>
    <a href="missions.php" class="btn-sd btn-primary-sd mt-3">Voir les missions disponibles</a>
  </div>
  <?php else:?>
  <?php foreach($missions as $m):?>
  <div class="sd-card mb-4">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <div class="d-flex justify-content-between align-items-center">
        <span style="font-family:var(--fd);font-weight:700;color:var(--sd-orange);"><?=e($m['reference'])?></span>
        <span class="price-pill"><?=number_format($m['montant']*0.80,0,',',' ')?> F</span>
      </div>
      <div style="font-size:13px;margin-top:8px;">
        <?=e($m['lieu_enlevement'])?> → <?=e($m['lieu_livraison'])?>
      </div>
      <div style="font-size:12px;color:var(--sd-muted);margin-top:4px;">Client : <?=e($m['cnom'])?></div>
    </div>
    <div class="sd-card-body">
      <form method="POST">
        <input type="hidden" name="cmd_id" value="<?=$m['id']?>">
        <p style="font-size:14px;font-weight:600;margin-bottom:4px;">Code de validation (4 chiffres)</p>
        <p style="font-size:12px;color:var(--sd-muted);margin-bottom:12px;">Le destinataire a reçu ce code par SMS au <?=e($m['tel_destinataire'])?>.</p>
        <div class="otp-row">
          <input type="text" name="c1" class="otp-d" maxlength="1" autofocus>
          <input type="text" name="c2" class="otp-d" maxlength="1">
          <input type="text" name="c3" class="otp-d" maxlength="1">
          <input type="text" name="c4" class="otp-d" maxlength="1">
        </div>
        <button type="submit" class="btn-sd btn-success-sd btn-block btn-lg-sd mt-2">
          <i class="bi bi-check2-circle"></i>Valider — Recevoir <?=number_format($m['montant']*0.80,0,',',' ')?> F
        </button>
      </form>
    </div>
  </div>
  <?php endforeach;endif;?>
</div>
</div>
<?php require_once '../includes/layout_close.php';
require_once '../includes/footer.php';?>
</div>
