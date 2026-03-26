<?php
$bp='../'; $active_page='mes_commandes';
require_once '../includes/db.php'; guard();
$page_title='Déclarer un litige — SwiftDrop';
$u=me(); $db=getDB();

$id=(int)($_GET['id']??0);
if(!$id){ header('Location: mes_commandes.php'); exit; }

// Vérifier la commande
$cmd=$db->query(
    "SELECT c.*, u.nom lnom FROM commandes c
     LEFT JOIN users u ON u.id=c.livreur_id
     WHERE c.id=$id AND c.client_id={$u['id']}
     AND c.statut NOT IN('en_attente','annulee') LIMIT 1"
)->fetch_assoc();
if(!$cmd){ header('Location: mes_commandes.php'); exit; }

// ── Règles métier ─────────────────────────────────────────
// 1. Délai maximal : 1 heure après création de la commande
$created_ts   = strtotime($cmd['created_at']);
$delai_expire = (time() - $created_ts) > 3600;  // 3600s = 1 heure

// 2. Si livreur a déjà récupéré le colis (en_cours ou livree)
//    les 500 F de frais de base ne sont PAS remboursés
$colis_recup  = in_array($cmd['statut'], ['en_cours','livree']);
$frais_base   = 500;
$remboursable = $cmd['montant'] - ($colis_recup ? $frais_base : 0);

// Vérifier s'il y a déjà un litige ouvert
$litige_exist=$db->query(
    "SELECT id FROM litiges WHERE commande_id=$id AND statut IN('ouvert','en_cours') LIMIT 1"
)->fetch_assoc();

$success=''; $errors=[];

if($_SERVER['REQUEST_METHOD']==='POST' && !$litige_exist && !$delai_expire){
    $motif_type = trim($_POST['motif_type'] ?? '');
    $motif_desc = trim($_POST['motif_desc'] ?? '');
    $motifs_valides=['colis_endommage','colis_perdu','mauvais_lieu','livreur_absent','paiement','autre'];

    if(!$motif_type || !in_array($motif_type,$motifs_valides))
        $errors['motif_type']='Veuillez sélectionner un motif.';
    if(!$motif_desc || strlen($motif_desc)<20)
        $errors['motif_desc']='Décrivez le problème en au moins 20 caractères.';

    if(empty($errors)){
        $motif_complet = "[$motif_type] $motif_desc";
        $s=$db->prepare("INSERT INTO litiges(commande_id,declare_par,motif)VALUES(?,?,?)");
        $s->bind_param('iis',$id,$u['id'],$motif_complet);
        if($s->execute()){
            // Passer la commande en litige
            $db->query("UPDATE commandes SET statut='litige' WHERE id=$id");
            // Notifier l'admin
            $db->query("INSERT INTO notifications(user_id,titre,message,type)
                SELECT id,'Nouveau litige','Litige déclaré sur commande #{$cmd['reference']} par {$u['nom']}','alerte'
                FROM users WHERE role='admin' LIMIT 1");
            $success='Votre litige a été enregistré. Notre équipe vous contactera sous 24h.';
            $litige_exist=['id'=>$db->insert_id];
        } else {
            $errors['global']='Erreur serveur. Réessayez.';
        }
        $s->close();
    }
}

require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="suivi.php?id=<?=$id?>" style="font-size:13px;color:var(--sd-muted);text-decoration:none;">
    <i class="bi bi-arrow-left me-1"></i>Retour au suivi
  </a>
</div>

<div style="max-width:600px;">

  <div class="mb-4">
    <h1 style="font-size:24px;margin-bottom:4px;">Déclarer un litige</h1>
    <p class="text-muted" style="font-size:14px;">Commande <strong><?=e($cmd['reference'])?></strong></p>
  </div>

  <?php
  // Bloquer si délai dépassé (mais pas si litige déjà soumis avec succès)
  if($delai_expire && !$success && !$litige_exist):
  ?>
  <div class="sd-alert al-error mb-4">
    <i class="bi bi-clock-fill"></i>
    <span><strong>Délai dépassé.</strong> Les litiges doivent être déclarés dans l'heure suivant la création de la commande. Contactez notre support directement.</span>
  </div>
  <div class="sd-card sd-card-body text-center py-4">
    <div style="font-size:48px;margin-bottom:12px;">⏰</div>
    <h3 style="font-size:18px;margin-bottom:8px;">Délai expiré</h3>
    <p class="text-muted" style="font-size:14px;margin-bottom:20px;">
      Le délai de 1 heure pour déclarer un litige est écoulé.<br>
      Commande créée le <strong><?=date('d/m/Y à H:i', strtotime($cmd['created_at']))?></strong>.
    </p>
    <a href="../pages/contact.php" class="btn-sd btn-primary-sd d-inline-flex">
      <i class="bi bi-telephone"></i>Contacter le support
    </a>
  </div>
  <?php elseif($success): ?>
  <div class="sd-alert al-success mb-4">
    <i class="bi bi-check-circle-fill"></i>
    <span><?=e($success)?></span>
  </div>

  <div class="sd-card sd-card-body text-center py-4">
    <div style="font-size:48px;margin-bottom:12px;">🛡️</div>
    <h3 style="font-size:18px;margin-bottom:8px;">Litige enregistré</h3>
    <p class="text-muted" style="font-size:14px;margin-bottom:20px;">
      Notre équipe examine votre dossier et vous contactera dans les <strong>24h</strong>.<br>
      N° de litige : <strong>#<?=$litige_exist['id']?></strong>
    </p>
    <div class="d-flex gap-2 justify-content-center flex-wrap">
      <a href="mes_commandes.php" class="btn-sd btn-ghost-sd btn-sm-sd">
        <i class="bi bi-box-seam"></i>Mes commandes
      </a>
      <a href="../pages/contact.php" class="btn-sd btn-primary-sd btn-sm-sd">
        <i class="bi bi-telephone"></i>Contacter le support
      </a>
    </div>
  </div>

  <?php elseif($litige_exist): ?>
  <div class="sd-alert al-blue mb-4">
    <i class="bi bi-info-circle-fill"></i>
    <span>Un litige est déjà ouvert sur cette commande. Notre équipe le traite actuellement.</span>
  </div>

  <?php elseif(!$delai_expire): ?>

  <!-- Résumé commande -->
  <div class="sd-card sd-card-body mb-4" style="background:var(--sd-ol);border:1.5px solid var(--sd-om);">
    <div class="row g-2">
      <div class="col-md-6">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:4px;">Enlèvement</div>
        <div style="font-size:13px;font-weight:600;"><?=e($cmd['lieu_enlevement'])?></div>
      </div>
      <div class="col-md-6">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:4px;">Livraison</div>
        <div style="font-size:13px;font-weight:600;"><?=e($cmd['lieu_livraison'])?></div>
      </div>
      <?php if($cmd['lnom']): ?>
      <div class="col-md-6">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:4px;">Livreur</div>
        <div style="font-size:13px;font-weight:600;"><?=e($cmd['lnom'])?></div>
      </div>
      <?php endif; ?>
      <div class="col-md-6">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:4px;">Montant</div>
        <div style="font-size:13px;font-weight:600;"><?=number_format($cmd['montant'],0,',',' ')?> F CFA</div>
      </div>
    </div>
  </div>

  <?php if(!empty($errors['global'])): ?>
  <div class="sd-alert al-error mb-4"><i class="bi bi-exclamation-circle-fill"></i><span><?=e($errors['global'])?></span></div>
  <?php endif; ?>

  <div class="sd-card">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <h2 style="font-size:16px;margin:0;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-exclamation-triangle-fill" style="color:var(--sd-red);"></i>
        Formulaire de litige
      </h2>
    </div>
    <div class="sd-card-body">
      <form method="POST">

        <!-- Motif -->
        <div class="fgroup mb-4">
          <label class="sd-label req">Type de problème</label>
          <div class="row g-2 mt-1">
            <?php
            $motifs=[
              ['colis_endommage','bi-box-seam','Colis endommagé','Le colis est arrivé abîmé ou cassé'],
              ['colis_perdu',    'bi-question-circle','Colis perdu','Le colis n\'est pas arrivé à destination'],
              ['mauvais_lieu',   'bi-geo-alt','Mauvais lieu de livraison','Le livreur ne s\'est pas rendu au bon endroit'],
              ['livreur_absent', 'bi-person-x','Livreur absent','Le livreur n\'est pas venu récupérer le colis'],
              ['paiement',       'bi-credit-card','Problème de paiement','Le paiement a été débité mais la livraison n\'a pas eu lieu'],
              ['autre',          'bi-three-dots','Autre problème','Un problème non listé ci-dessus'],
            ];
            foreach($motifs as [$val,$ico,$lbl,$desc]):
              $sel=($_POST['motif_type']??'')===$val;
            ?>
            <div class="col-md-6">
              <label style="cursor:pointer;display:block;width:100%;">
                <input type="radio" name="motif_type" value="<?=$val?>" class="d-none motif-radio" <?=$sel?'checked':''?>>
                <div class="motif-card <?=$sel?'sel':''?>" style="border:2px solid var(--sd-border);border-radius:12px;padding:12px 14px;display:flex;align-items:flex-start;gap:10px;transition:all .2s;<?=$sel?'border-color:var(--sd-red);background:#fff5f5;':''?>">
                  <div style="width:36px;height:36px;border-radius:10px;background:var(--sd-rl,#ffebee);display:flex;align-items:center;justify-content:center;color:var(--sd-red);font-size:16px;flex-shrink:0;">
                    <i class="bi <?=$ico?>"></i>
                  </div>
                  <div>
                    <div style="font-weight:700;font-size:13px;"><?=$lbl?></div>
                    <div style="font-size:11px;color:var(--sd-muted);margin-top:2px;"><?=$desc?></div>
                  </div>
                </div>
              </label>
            </div>
            <?php endforeach; ?>
          </div>
          <?php if(isset($errors['motif_type'])): ?>
          <div style="font-size:12px;color:var(--sd-red);margin-top:8px;font-weight:600;">
            <i class="bi bi-exclamation-circle-fill me-1"></i><?=e($errors['motif_type'])?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Description -->
        <div class="mb-4">
          <label class="sd-label req">Décrivez le problème en détail</label>
          <textarea name="motif_desc" class="sd-input <?=isset($errors['motif_desc'])?'is-invalid':''?>"
                    rows="5" placeholder="Expliquez précisément ce qui s'est passé : heure, lieu, circonstances…"
                    style="height:auto;resize:vertical;"><?=e($_POST['motif_desc']??'')?></textarea>
          <?php if(isset($errors['motif_desc'])): ?>
          <div style="font-size:12px;color:var(--sd-red);margin-top:6px;font-weight:600;">
            <i class="bi bi-exclamation-circle-fill me-1"></i><?=e($errors['motif_desc'])?>
          </div>
          <?php else: ?>
          <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">Minimum 20 caractères. Plus vous êtes précis, plus vite nous pourrons résoudre votre litige.</div>
          <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="sd-alert al-blue mb-4">
          <i class="bi bi-info-circle-fill"></i>
          <span style="font-size:13px;">En déclarant un litige, le paiement sera <strong>suspendu</strong> jusqu'à résolution. Délai de traitement : <strong>24–48h</strong>.</span>
        </div>

        <?php if($colis_recup): ?>
        <div class="sd-alert al-error mb-4" style="background:#fff8e1;border-color:#ffe082;color:#e65100;">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <div>
            <div style="font-weight:700;margin-bottom:4px;">Remboursement partiel uniquement</div>
            <div style="font-size:13px;">Le livreur ayant déjà récupéré votre colis, les <strong>500 F CFA de frais de base</strong> ne sont pas remboursables.<br>
            Montant remboursable si litige accordé : <strong><?=number_format($remboursable,0,',',' ')?> F CFA</strong> sur <?=number_format($cmd['montant'],0,',',' ')?> F CFA.</div>
          </div>
        </div>
        <?php else: ?>
        <div class="sd-alert al-success mb-4" style="font-size:13px;">
          <i class="bi bi-check-circle-fill"></i>
          <span>Le livreur n'a pas encore récupéré le colis. <strong>Remboursement intégral</strong> possible : <?=number_format($cmd['montant'],0,',',' ')?> F CFA.</span>
        </div>
        <?php endif; ?>

        <div class="d-flex gap-3 flex-wrap">
          <button type="submit" class="btn-sd btn-danger-sd">
            <i class="bi bi-exclamation-triangle-fill"></i>Soumettre le litige
          </button>
          <a href="suivi.php?id=<?=$id?>" class="btn-sd btn-ghost-sd">
            Annuler
          </a>
        </div>

      </form>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php'; ?>

<style>
.btn-danger-sd{background:var(--sd-red)!important;color:#fff!important;border:none;}
.btn-danger-sd:hover{background:#c62828!important;}
</style>
<script>
document.querySelectorAll('.motif-radio').forEach(r => {
  r.addEventListener('change', () => {
    document.querySelectorAll('.motif-card').forEach(c => {
      c.style.borderColor = 'var(--sd-border)';
      c.style.background  = '';
    });
    const card = r.closest('label').querySelector('.motif-card');
    card.style.borderColor = 'var(--sd-red)';
    card.style.background  = '#fff5f5';
  });
});
</script>