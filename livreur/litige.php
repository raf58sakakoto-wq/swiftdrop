<?php
$bp='../'; $active_page='missions';
require_once '../includes/db.php'; guard();
if(role()!=='livreur'){ header('Location:../client/dashboard.php'); exit; }
$page_title='Déclarer un litige — SwiftDrop';
$u=me(); $db=getDB();

$id=(int)($_GET['id']??0);
if(!$id){ header('Location: missions.php'); exit; }

// Vérifier la commande appartient à ce livreur
$cmd=$db->query(
    "SELECT c.*, uc.nom cnom FROM commandes c
     JOIN users uc ON uc.id=c.client_id
     WHERE c.id=$id AND c.livreur_id={$u['id']}
     AND c.statut NOT IN('en_attente','annulee') LIMIT 1"
)->fetch_assoc();
if(!$cmd){ header('Location: missions.php'); exit; }

// ── Règles métier ──────────────────────────────────────────
// 1. Délai maximal : 1 heure après création de la commande
$created_ts   = strtotime($cmd['created_at']);
$delai_expire = (time() - $created_ts) > 3600;

// 2. Frais de base 500 F non remboursables si colis déjà récupéré
$colis_recup  = in_array($cmd['statut'], ['en_cours','livree']);
$frais_base   = 500;
$remboursable = $cmd['montant'] - ($colis_recup ? $frais_base : 0);

$litige_exist=$db->query(
    "SELECT id FROM litiges WHERE commande_id=$id AND statut IN('ouvert','en_cours') LIMIT 1"
)->fetch_assoc();

$success=''; $errors=[];

if($_SERVER['REQUEST_METHOD']==='POST' && !$litige_exist && !$delai_expire){
    $motif_type = trim($_POST['motif_type'] ?? '');
    $motif_desc = trim($_POST['motif_desc'] ?? '');
    $motifs_valides=['client_absent','colis_dangereux','fausse_adresse','client_agressif','paiement','autre'];

    if(!$motif_type || !in_array($motif_type,$motifs_valides))
        $errors['motif_type']='Veuillez sélectionner un motif.';
    if(!$motif_desc || strlen($motif_desc)<20)
        $errors['motif_desc']='Décrivez le problème en au moins 20 caractères.';

    if(empty($errors)){
        $motif_complet="[$motif_type] $motif_desc";
        $s=$db->prepare("INSERT INTO litiges(commande_id,declare_par,motif)VALUES(?,?,?)");
        $s->bind_param('iis',$id,$u['id'],$motif_complet);
        if($s->execute()){
            $db->query("UPDATE commandes SET statut='litige' WHERE id=$id");
            $db->query("INSERT INTO notifications(user_id,titre,message,type)
                SELECT id,'Nouveau litige livreur','Litige déclaré par livreur {$u['nom']} sur commande #{$cmd['reference']}','alerte'
                FROM users WHERE role='admin' LIMIT 1");
            $success='Votre litige a été enregistré. Notre équipe vous contactera sous 24h.';
            $litige_exist=['id'=>$db->insert_id];
        } else { $errors['global']='Erreur serveur.'; }
        $s->close();
    }
}

require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="missions.php" style="font-size:13px;color:var(--sd-muted);text-decoration:none;">
    <i class="bi bi-arrow-left me-1"></i>Retour aux missions
  </a>
</div>

<div style="max-width:600px;">
  <div class="mb-4">
    <h1 style="font-size:24px;margin-bottom:4px;">Signaler un problème</h1>
    <p class="text-muted" style="font-size:14px;">Commande <strong><?=e($cmd['reference'])?></strong> · Client : <?=e($cmd['cnom'])?></p>
  </div>

  <?php if($delai_expire && !$success && !$litige_exist): ?>
  <div class="sd-alert al-error mb-4">
    <i class="bi bi-clock-fill"></i>
    <span><strong>Délai dépassé.</strong> Les litiges doivent être déclarés dans l'heure suivant la création de la commande.</span>
  </div>
  <div class="sd-card sd-card-body text-center py-4">
    <div style="font-size:48px;margin-bottom:12px;">⏰</div>
    <h3 style="font-size:18px;margin-bottom:8px;">Délai expiré</h3>
    <p class="text-muted" style="font-size:14px;margin-bottom:20px;">
      Commande créée le <strong><?=date('d/m/Y à H:i', strtotime($cmd['created_at']))?></strong>.<br>
      Contactez notre support pour toute réclamation hors délai.
    </p>
    <a href="../pages/contact.php" class="btn-sd btn-primary-sd d-inline-flex"><i class="bi bi-telephone"></i>Contacter le support</a>
  </div>
  <?php elseif($success): ?>
  <div class="sd-alert al-success mb-4"><i class="bi bi-check-circle-fill"></i><span><?=e($success)?></span></div>
  <div class="sd-card sd-card-body text-center py-4">
    <div style="font-size:48px;margin-bottom:12px;">🛡️</div>
    <h3 style="font-size:18px;margin-bottom:8px;">Signalement enregistré</h3>
    <p class="text-muted" style="font-size:14px;margin-bottom:20px;">Notre équipe examine votre dossier. N° litige : <strong>#<?=$litige_exist['id']?></strong></p>
    <div class="d-flex gap-2 justify-content-center">
      <a href="dashboard.php" class="btn-sd btn-ghost-sd btn-sm-sd"><i class="bi bi-house"></i>Tableau de bord</a>
      <a href="../pages/contact.php" class="btn-sd btn-primary-sd btn-sm-sd"><i class="bi bi-telephone"></i>Support</a>
    </div>
  </div>

  <?php elseif($litige_exist): ?>
  <div class="sd-alert al-blue mb-4"><i class="bi bi-info-circle-fill"></i><span>Un litige est déjà en cours sur cette commande.</span></div>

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
    </div>
  </div>

  <?php if(!empty($errors['global'])): ?>
  <div class="sd-alert al-error mb-4"><i class="bi bi-exclamation-circle-fill"></i><span><?=e($errors['global'])?></span></div>
  <?php endif; ?>

  <div class="sd-card">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <h2 style="font-size:16px;margin:0;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-exclamation-triangle-fill" style="color:var(--sd-red);"></i>Formulaire de signalement
      </h2>
    </div>
    <div class="sd-card-body">
      <form method="POST">
        <div class="fgroup mb-4">
          <label class="sd-label req">Type de problème</label>
          <div class="row g-2 mt-1">
            <?php
            $motifs=[
              ['client_absent',   'bi-person-x',         'Client absent',          'Le destinataire n\'était pas présent à la livraison'],
              ['colis_dangereux', 'bi-radioactive',       'Colis dangereux',        'Le colis contient des matières dangereuses non déclarées'],
              ['fausse_adresse',  'bi-geo-alt',           'Adresse incorrecte',     'L\'adresse fournie est incorrecte ou introuvable'],
              ['client_agressif', 'bi-person-exclamation','Comportement du client', 'Le client a eu un comportement agressif ou irrespectueux'],
              ['paiement',        'bi-credit-card',       'Problème de paiement',   'Le paiement n\'a pas été reçu ou est en litige'],
              ['autre',           'bi-three-dots',        'Autre problème',         'Un autre problème non listé ci-dessus'],
            ];
            foreach($motifs as [$val,$ico,$lbl,$desc]):
              $sel=($_POST['motif_type']??'')===$val;
            ?>
            <div class="col-md-6">
              <label style="cursor:pointer;display:block;width:100%;">
                <input type="radio" name="motif_type" value="<?=$val?>" class="d-none motif-radio" <?=$sel?'checked':''?>>
                <div class="motif-card" style="border:2px solid <?=$sel?'var(--sd-red)':'var(--sd-border)'?>;background:<?=$sel?'#fff5f5':'var(--wh)'?>;border-radius:12px;padding:12px 14px;display:flex;align-items:flex-start;gap:10px;transition:all .2s;">
                  <div style="width:36px;height:36px;border-radius:10px;background:#ffebee;display:flex;align-items:center;justify-content:center;color:var(--sd-red);font-size:16px;flex-shrink:0;">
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
          <div style="font-size:12px;color:var(--sd-red);margin-top:8px;font-weight:600;"><i class="bi bi-exclamation-circle-fill me-1"></i><?=e($errors['motif_type'])?></div>
          <?php endif; ?>
        </div>

        <div class="mb-4">
          <label class="sd-label req">Décrivez le problème</label>
          <textarea name="motif_desc" class="sd-input <?=isset($errors['motif_desc'])?'is-invalid':''?>"
                    rows="5" placeholder="Expliquez précisément ce qui s'est passé…"
                    style="height:auto;resize:vertical;"><?=e($_POST['motif_desc']??'')?></textarea>
          <?php if(isset($errors['motif_desc'])): ?>
          <div style="font-size:12px;color:var(--sd-red);margin-top:6px;font-weight:600;"><i class="bi bi-exclamation-circle-fill me-1"></i><?=e($errors['motif_desc'])?></div>
          <?php endif; ?>
        </div>

        <div class="sd-alert al-blue mb-4">
          <i class="bi bi-info-circle-fill"></i>
          <span style="font-size:13px;">Le litige sera traité sous <strong>24–48h</strong>. Le paiement est suspendu jusqu'à résolution.</span>
        </div>
        <?php if($colis_recup): ?>
        <div class="sd-alert mb-4" style="background:#fff8e1;border:1px solid #ffe082;color:#e65100;display:flex;gap:10px;">
          <i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0;margin-top:2px;"></i>
          <div style="font-size:13px;">
            <strong>Information remboursement :</strong> le colis ayant déjà été récupéré, les <strong>500 F CFA de frais de base</strong> ne seront pas remboursés au client en cas de litige accordé en sa faveur.
          </div>
        </div>
        <?php endif; ?>

        <div class="d-flex gap-3 flex-wrap">
          <button type="submit" class="btn-sd" style="background:var(--sd-red);color:#fff;border:none;display:flex;align-items:center;gap:8px;padding:12px 22px;border-radius:12px;font-weight:700;cursor:pointer;">
            <i class="bi bi-exclamation-triangle-fill"></i>Soumettre le signalement
          </button>
          <a href="missions.php" class="btn-sd btn-ghost-sd">Annuler</a>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php'; ?>

<script>
document.querySelectorAll('.motif-radio').forEach(r=>{
  r.addEventListener('change',()=>{
    document.querySelectorAll('.motif-card').forEach(c=>{c.style.borderColor='var(--sd-border)';c.style.background='';});
    const card=r.closest('label').querySelector('.motif-card');
    card.style.borderColor='var(--sd-red)';card.style.background='#fff5f5';
  });
});
</script>