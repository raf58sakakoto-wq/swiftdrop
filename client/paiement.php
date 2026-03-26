<?php
$bp='../'; $active_page='mes_commandes';
require_once '../includes/db.php'; guard();
$u=me(); $page_title='Paiement — SwiftDrop';
$id=(int)($_GET['id']??0);
$db=getDB();
$cmd=$db->query("SELECT * FROM commandes WHERE id=$id AND client_id={$u['id']} LIMIT 1")->fetch_assoc();
if(!$cmd){header('Location: dashboard.php');exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $op=e($_POST['operateur']??'');$tel=e($_POST['tel_paiement']??'');
  if(!$op||!$tel){$err='Remplissez tous les champs.';}
  else{
    $db->query("UPDATE commandes SET paiement_statut='bloque',operateur_paiement='$op',statut='en_attente' WHERE id=$id");
    header("Location: choix_livreur.php?id=$id");exit;
  }
}
require_once '../includes/header.php'; require_once '../includes/layout_open.php';
?>
<div class="page-wrap"><div class="page-main">
<div class="container py-4" style="max-width:520px;">
  <a href="nouvelle_demande.php" class="text-muted d-block mb-3" style="font-size:13px;"><i class="bi bi-arrow-left me-1"></i>Retour</a>
  <h1 style="font-size:24px;margin-bottom:4px;">Paiement sécurisé</h1>
  <p class="text-muted" style="font-size:13px;margin-bottom:24px;">Référence : <strong class="text-orange"><?=e($cmd['reference'])?></strong></p>

  <?php if($err):?><div class="sd-alert al-error"><i class="bi bi-exclamation-circle"></i><?=e($err)?></div><?php endif;?>

  <!-- Montant -->
  <div class="sd-card mb-4" style="border:2px solid var(--sd-orange);">
    <div class="sd-card-body text-center">
      <div style="font-size:14px;color:var(--sd-muted);margin-bottom:6px;">Montant total</div>
      <div style="font-family:var(--fd);font-size:48px;font-weight:900;color:var(--sd-orange);"><?=number_format($cmd['montant'],0,',',' ')?> F</div>
      <div class="infobox mt-3 text-start"><i class="bi bi-lock-fill text-orange me-2"></i><strong>Argent bloqué</strong> jusqu'à confirmation de livraison par code SMS</div>
    </div>
  </div>

  <!-- Récap trajet -->
  <div class="sd-card mb-4">
    <div class="sd-card-body">
      <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:12px;">Récapitulatif</div>
      <div class="d-flex gap-3 align-items-start mb-2">
        <i class="bi bi-circle-fill text-orange" style="font-size:10px;margin-top:5px;"></i>
        <div><div style="font-size:13px;font-weight:600;"><?=e($cmd['lieu_enlevement'])?></div><?php if($cmd['repere_enlevement']):?><div style="font-size:12px;color:var(--sd-muted);"><?=e($cmd['repere_enlevement'])?></div><?php endif;?></div>
      </div>
      <div style="border-left:2px dashed var(--sd-border);margin-left:4px;height:16px;"></div>
      <div class="d-flex gap-3 align-items-start">
        <i class="bi bi-geo-alt-fill text-orange" style="font-size:14px;margin-top:2px;"></i>
        <div><div style="font-size:13px;font-weight:600;"><?=e($cmd['lieu_livraison'])?></div><?php if($cmd['repere_livraison']):?><div style="font-size:12px;color:var(--sd-muted);"><?=e($cmd['repere_livraison'])?></div><?php endif;?></div>
      </div>
    </div>
  </div>

  <!-- Formulaire paiement -->
  <form method="POST">
    <div class="fgroup">
      <label class="sd-label req">Opérateur Mobile Money</label>
      <div class="row g-2">
        <?php foreach(['MTN MoMo'=>'🟡','Moov Money'=>'🔵','Celtiis Cash'=>'🟣'] as $op=>$ico):?>
        <div class="col-4">
          <label style="cursor:pointer;display:block;">
            <input type="radio" name="operateur" value="<?=e($op)?>" class="d-none" required>
            <div class="op-card" style="border:2px solid var(--sd-border);border-radius:12px;padding:12px 8px;text-align:center;transition:all .2s;">
              <div style="font-size:24px;"><?=$ico?></div>
              <div style="font-size:11px;font-weight:700;margin-top:4px;"><?=e($op)?></div>
            </div>
          </label>
        </div>
        <?php endforeach;?>
      </div>
    </div>
    <div class="fgroup">
      <label class="sd-label req">Numéro Mobile Money</label>
      <div class="iw"><i class="bi bi-phone-fill iico"></i><input type="tel" name="tel_paiement" class="sd-input" placeholder="97 12 34 56" data-tel value="<?=e($u['numero_momo']??'')?>" required></div>
    </div>
    <button type="submit" class="btn-sd btn-success-sd btn-block btn-lg-sd">
      <i class="bi bi-shield-check"></i>Confirmer le paiement de <?=number_format($cmd['montant'],0,',',' ')?> F
    </button>
  </form>
</div>
</div>
<?php require_once '../includes/layout_close.php';
require_once '../includes/footer.php';?>
</div>
<script>
document.querySelectorAll('input[name="operateur"]').forEach(r=>{
  r.addEventListener('change',()=>{
    document.querySelectorAll('.op-card').forEach(c=>{c.style.borderColor='var(--sd-border)';c.style.background='';});
    r.closest('label').querySelector('.op-card').style.borderColor='var(--sd-orange)';
    r.closest('label').querySelector('.op-card').style.background='var(--sd-ol)';
  });
});
</script>
