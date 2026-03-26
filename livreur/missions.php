<?php
$bp='../'; $active_page='missions';
require_once '../includes/db.php'; guard();
if(role()!=='livreur'){ header('Location:../client/dashboard.php'); exit; }
$u=me(); $page_title='Missions disponibles — SwiftDrop';
$db=getDB();

// Accepter une mission
if(isset($_POST['accepter'])){
    $mid=(int)($_POST['mission_id']??0);
    if($mid){
        // Vérifier que la mission est toujours disponible avant d'assigner
        $ok=$db->query("UPDATE commandes SET livreur_id={$u['id']}, statut='acceptee' WHERE id=$mid AND livreur_id IS NULL AND statut='en_attente'")->affected_rows;
        if($ok){
            // Notifier le client
            $cmd=$db->query("SELECT client_id,reference FROM commandes WHERE id=$mid LIMIT 1")->fetch_assoc();
            if($cmd){
                $msg="Un livreur a accepté votre commande ".$cmd['reference'].". Suivez votre livraison en temps réel.";
                $db->query("INSERT INTO notifications(user_id,titre,message,type)VALUES({$cmd['client_id']},'Livreur trouvé !','$msg','info')");
            }
        }
    }
    header('Location: dashboard.php'); exit;
}

// Filtres
$vehicule = $_GET['vehicule'] ?? 'tous';
$tri      = $_GET['tri']      ?? 'recent';

$extraWhere = '';
$livreur_veh = $db->query("SELECT type_vehicule FROM livreurs WHERE user_id={$u['id']} LIMIT 1")->fetch_assoc()['type_vehicule']??'';

$orderBy = $tri === 'gain' ? 'c.montant DESC' : 'c.created_at DESC';

$missions=$db->query(
    "SELECT c.*, u.nom cnom, u.telephone ctel
     FROM commandes c
     JOIN users u ON u.id=c.client_id
     WHERE c.livreur_id IS NULL
       AND c.statut='en_attente'
       AND c.paiement_statut='bloque'
     ORDER BY $orderBy"
)->fetch_all(MYSQLI_ASSOC);

require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<!-- En-tête -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 style="font-size:24px;margin-bottom:2px;">Missions disponibles</h1>
    <p class="text-muted" style="font-size:14px;">
      <?=count($missions)?> mission<?=count($missions)>1?'s':''?> en attente de livreur
    </p>
  </div>
  <!-- Actualiser -->
  <a href="missions.php" class="btn-sd btn-ghost-sd btn-sm-sd">
    <i class="bi bi-arrow-clockwise"></i>Actualiser
  </a>
</div>

<!-- Tris -->
<div class="sd-card mb-4">
  <div class="sd-card-body" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
    <span style="font-size:12px;font-weight:700;color:var(--sd-muted);">Trier :</span>
    <a href="?tri=recent" class="badge-sd <?=$tri==='recent'?'b-orange':'b-gray'?>"
       style="text-decoration:none;padding:6px 14px;font-size:12px;">
      <i class="bi bi-clock me-1"></i>Plus récentes
    </a>
    <a href="?tri=gain" class="badge-sd <?=$tri==='gain'?'b-orange':'b-gray'?>"
       style="text-decoration:none;padding:6px 14px;font-size:12px;">
      <i class="bi bi-wallet2 me-1"></i>Meilleur gain
    </a>
  </div>
</div>

<?php if(!$missions): ?>
<!-- Aucune mission -->
<div class="sd-card sd-card-body text-center py-5">
  <div style="font-size:48px;margin-bottom:16px;">🔍</div>
  <h3 style="font-size:18px;margin-bottom:8px;">Aucune mission disponible</h3>
  <p class="text-muted" style="font-size:14px;margin-bottom:20px;">
    Toutes les commandes en attente ont été prises.<br>Revenez dans quelques minutes.
  </p>
  <div class="d-flex justify-content-center gap-2 flex-wrap">
    <a href="missions.php" class="btn-sd btn-primary-sd btn-sm-sd">
      <i class="bi bi-arrow-clockwise"></i>Actualiser
    </a>
    <a href="dashboard.php" class="btn-sd btn-ghost-sd btn-sm-sd">
      <i class="bi bi-house"></i>Tableau de bord
    </a>
  </div>
</div>

<?php else:
$vehIco = ['Moto'=>'🏍️','Tricycle'=>'🛺','Voiture'=>'🚗'];
foreach($missions as $m):
    $gain     = number_format($m['montant']*0.80, 0, ',', ' ');
    $nuit     = (bool)($m['heure_nuit']??0);
    $mins_ago = round((time()-strtotime($m['created_at']))/60);
    if($mins_ago < 60)     $quand = "il y a {$mins_ago} min";
    elseif($mins_ago < 1440) $quand = "il y a ".floor($mins_ago/60)."h";
    else                   $quand = date('d/m à H:i', strtotime($m['created_at']));
?>
<div class="sd-card mb-3">
  <div class="sd-card-body">
    <div class="d-flex justify-content-between align-items-start gap-3">

      <!-- Infos mission -->
      <div style="flex:1;min-width:0;">

        <!-- Référence + heure + badge nuit -->
        <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
          <span style="font-family:var(--fd);font-weight:700;color:var(--sd-orange);font-size:14px;">
            <?=e($m['reference'])?>
          </span>
          <span style="font-size:11px;color:var(--sd-muted);"><?=$quand?></span>
          <?php if($nuit): ?>
          <span style="background:#1a1a2e;color:#F45B1A;font-size:10px;font-weight:700;padding:2px 7px;border-radius:10px;">🌙 Nuit</span>
          <?php endif; ?>
          <?php if($m['type_service']==='transporteur'): ?>
          <span class="badge-sd b-blue" style="font-size:10px;">🚌 Transporteur</span>
          <?php endif; ?>
        </div>

        <!-- Trajet -->
        <div style="display:flex;gap:8px;margin-bottom:6px;align-items:flex-start;">
          <div style="width:10px;height:10px;border-radius:50%;background:var(--sd-orange);margin-top:4px;flex-shrink:0;"></div>
          <div>
            <div style="font-size:13px;font-weight:700;"><?=e($m['lieu_enlevement'])?></div>
            <?php if($m['repere_enlevement']): ?>
            <div style="font-size:11px;color:var(--sd-muted);"><?=e($m['repere_enlevement'])?></div>
            <?php endif; ?>
          </div>
        </div>
        <div style="display:flex;gap:8px;margin-bottom:10px;align-items:flex-start;">
          <i class="bi bi-geo-alt-fill" style="color:var(--sd-orange);font-size:12px;margin-top:3px;flex-shrink:0;"></i>
          <div>
            <div style="font-size:13px;font-weight:700;"><?=e($m['lieu_livraison'])?></div>
            <?php if($m['repere_livraison']): ?>
            <div style="font-size:11px;color:var(--sd-muted);"><?=e($m['repere_livraison'])?></div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Infos colis -->
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <?php if($m['description_colis']??''): ?>
          <span style="font-size:11px;background:var(--sd-bg);padding:3px 8px;border-radius:6px;color:var(--sd-muted);">
            📦 <?=e(mb_substr($m['description_colis'],0,30))?>
          </span>
          <?php endif; ?>
          <?php if(($m['nb_articles']??1) > 1): ?>
          <span style="font-size:11px;background:var(--sd-bg);padding:3px 8px;border-radius:6px;color:var(--sd-muted);">
            × <?=$m['nb_articles']?> articles
          </span>
          <?php endif; ?>
          <!-- Tel destinataire masqué (sécurité) -->
          <span style="font-size:11px;background:var(--sd-bg);padding:3px 8px;border-radius:6px;color:var(--sd-muted);">
            <i class="bi bi-telephone me-1"></i>Destinataire confirmé
          </span>
        </div>
      </div>

      <!-- Gain + bouton -->
      <div style="text-align:right;flex-shrink:0;min-width:100px;">
        <!-- Gain -->
        <div class="price-pill mb-1"><?=$gain?> F</div>
        <div style="font-size:10px;color:var(--sd-muted);margin-bottom:10px;">votre gain (80%)</div>

        <?php if($nuit): ?>
        <div style="font-size:10px;color:#e65100;margin-bottom:6px;">
          dont +<?=number_format(($m['supplement_nuit']??0)*0.80,0,',',' ')?> F nuit
        </div>
        <?php endif; ?>

        <!-- Accepter -->
        <form method="POST"
              onsubmit="return confirm('Accepter la mission <?=e(addslashes($m['reference']))?> ?\nTrajet : <?=e(addslashes(mb_substr($m['lieu_enlevement'],0,20)))?> → <?=e(addslashes(mb_substr($m['lieu_livraison'],0,20)))?>')">
          <input type="hidden" name="mission_id" value="<?=$m['id']?>">
          <button type="submit" name="accepter"
                  class="btn-sd btn-primary-sd btn-sm-sd">
            <i class="bi bi-check2-circle"></i>Accepter
          </button>
        </form>
      </div>

    </div>
  </div>
</div>
<?php endforeach; endif; ?>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php'; ?>