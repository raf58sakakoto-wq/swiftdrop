<?php
$bp='../'; $active_page='mes_commandes';
require_once '../includes/db.php'; guard();
$u=me(); $page_title='Choisir un livreur — SwiftDrop';
$id=(int)($_GET['id']??0);
$db=getDB();

// Vérifier que la commande appartient au client
$cmd=$db->query("SELECT * FROM commandes WHERE id=$id AND client_id={$u['id']} LIMIT 1")->fetch_assoc();
if(!$cmd){ header('Location: dashboard.php'); exit; }

// ── Paramètres de tri et filtres ────────────────────────
$tri     = $_GET['tri']     ?? 'note';       // note | courses | dispo | vehicule
$vehicule= $_GET['vehicule']?? 'tous';       // tous | Moto | Tricycle | Voiture
$dispo   = isset($_GET['dispo']) ? (int)$_GET['dispo'] : -1; // -1=tous 1=dispo 0=hors ligne

// Construire ORDER BY
$orderBy = match($tri){
    'courses' => 'l.nb_courses DESC, l.note_moyenne DESC',
    'dispo'   => 'l.disponible DESC, l.note_moyenne DESC',
    'vehicule'=> 'l.type_vehicule ASC, l.note_moyenne DESC',
    default   => 'l.note_moyenne DESC, l.nb_courses DESC',
};

// Construire WHERE supplémentaire
$extraWhere = '';
if($vehicule !== 'tous')
    $extraWhere .= " AND l.type_vehicule='".addslashes($vehicule)."'";
if($dispo !== -1)
    $extraWhere .= " AND l.disponible=$dispo";

// Requête livreurs
$livreurs = $db->query(
    "SELECT u.*, l.note_moyenne, l.nb_courses, l.disponible, l.type_vehicule, l.quartier
     FROM users u
     JOIN livreurs l ON l.user_id=u.id
     WHERE u.role='livreur' AND u.statut='actif' AND l.validation='valide'
     $extraWhere
     ORDER BY $orderBy
     LIMIT 20"
)->fetch_all(MYSQLI_ASSOC);

// Compteurs pour les filtres
$nb_dispo  = $db->query("SELECT COUNT(*) c FROM livreurs l JOIN users u ON u.id=l.user_id WHERE l.validation='valide' AND u.statut='actif' AND l.disponible=1")->fetch_assoc()['c'];
$nb_moto   = $db->query("SELECT COUNT(*) c FROM livreurs l JOIN users u ON u.id=l.user_id WHERE l.validation='valide' AND u.statut='actif' AND l.type_vehicule='Moto'")->fetch_assoc()['c'];
$nb_tric   = $db->query("SELECT COUNT(*) c FROM livreurs l JOIN users u ON u.id=l.user_id WHERE l.validation='valide' AND u.statut='actif' AND l.type_vehicule='Tricycle'")->fetch_assoc()['c'];
$nb_voit   = $db->query("SELECT COUNT(*) c FROM livreurs l JOIN users u ON u.id=l.user_id WHERE l.validation='valide' AND u.statut='actif' AND l.type_vehicule='Voiture'")->fetch_assoc()['c'];
$nb_total  = $db->query("SELECT COUNT(*) c FROM livreurs l JOIN users u ON u.id=l.user_id WHERE l.validation='valide' AND u.statut='actif'")->fetch_assoc()['c'];

// Assigner un livreur
if($_SERVER['REQUEST_METHOD']==='POST'){
    $lid=(int)($_POST['livreur_id']??0);
    if($lid){
        // Vérifier que ce livreur est valide
        $lv_check=$db->query("SELECT id FROM livreurs WHERE user_id=$lid AND validation='valide' LIMIT 1")->fetch_assoc();
        if($lv_check){
            $db->query("UPDATE commandes SET livreur_id=$lid, statut='acceptee' WHERE id=$id");
            $msg="Nouvelle mission #".addslashes($cmd['reference'])." : ".addslashes($cmd['lieu_enlevement'])." → ".addslashes($cmd['lieu_livraison']);
            $db->query("INSERT INTO notifications(user_id,titre,message,type)VALUES($lid,'Nouvelle mission','$msg','info')");
            header("Location: suivi.php?id=$id&new=1"); exit;
        }
    }
}

// Helper pour conserver les paramètres dans les URLs de tri
function triUrl($param, $val, $id, $extras=[]){
    $p = array_merge(['id'=>$id,'tri'=>$_GET['tri']??'note','vehicule'=>$_GET['vehicule']??'tous','dispo'=>$_GET['dispo']??-1], $extras, [$param=>$val]);
    return '?'.http_build_query($p);
}

require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<!-- En-tête -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <a href="paiement.php?id=<?=$id?>" style="font-size:13px;color:var(--sd-muted);text-decoration:none;">
      <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
    <h1 style="font-size:24px;margin:6px 0 2px;">Choisir un livreur</h1>
    <p style="font-size:13px;color:var(--sd-muted);margin:0;">
      <?=$nb_dispo?> disponible<?=$nb_dispo>1?'s':''?> sur <?=$nb_total?> livreur<?=$nb_total>1?'s':''?> vérifiés
    </p>
  </div>
  <!-- Commande résumé -->
  <div style="background:var(--sd-ol);border-radius:12px;padding:10px 14px;font-size:13px;">
    <div style="font-weight:700;color:var(--sd-orange);"><?=e($cmd['reference'])?></div>
    <div style="color:var(--sd-muted);font-size:11px;"><?=number_format($cmd['montant'],0,',',' ')?> F CFA</div>
  </div>
</div>

<!-- ── FILTRES & TRIS ─────────────────────────────────── -->
<div class="sd-card mb-4">
  <div class="sd-card-body">

    <!-- Tri -->
    <div class="mb-3">
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--sd-muted);margin-bottom:8px;">
        <i class="bi bi-sort-down me-1"></i>Trier par
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <?php
        $tris=[
          'note'    =>['★ Mieux notés',    'bi-star-fill'],
          'courses' =>['Expérience',        'bi-bicycle'],
          'dispo'   =>['Disponibles d\'abord','bi-circle-fill'],
          'vehicule'=>['Type de véhicule',  'bi-car-front'],
        ];
        foreach($tris as $k=>[$lbl,$ico]):
          $active = $tri===$k;
        ?>
        <a href="<?=triUrl('tri',$k,$id)?>"
           class="badge-sd <?=$active?'b-orange':'b-gray'?>"
           style="text-decoration:none;padding:7px 14px;cursor:pointer;display:inline-flex;align-items:center;gap:5px;font-size:12px;">
          <i class="bi <?=$ico?>" style="font-size:11px;"></i><?=$lbl?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Filtre véhicule -->
    <div class="mb-3">
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--sd-muted);margin-bottom:8px;">
        <i class="bi bi-funnel me-1"></i>Type de véhicule
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <?php
        $vehs=[
          'tous'     =>['Tous ('.$nb_total.')',''],
          'Moto'     =>['🏍️ Moto ('.$nb_moto.')',''],
          'Tricycle' =>['🛺 Tricycle ('.$nb_tric.')',''],
          'Voiture'  =>['🚗 Voiture ('.$nb_voit.')',''],
        ];
        foreach($vehs as $k=>[$lbl,$_]):
          $active = $vehicule===$k;
        ?>
        <a href="<?=triUrl('vehicule',$k,$id)?>"
           class="badge-sd <?=$active?'b-blue':'b-gray'?>"
           style="text-decoration:none;padding:7px 14px;cursor:pointer;font-size:12px;">
          <?=$lbl?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Filtre disponibilité -->
    <div>
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--sd-muted);margin-bottom:8px;">
        <i class="bi bi-toggles me-1"></i>Disponibilité
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <?php
        $dispos=[
          -1=>['Tous','b-gray'],
           1=>['🟢 Disponibles ('.$nb_dispo.')','b-green'],
           0=>['⚫ Hors ligne','b-gray'],
        ];
        foreach($dispos as $k=>[$lbl,$cls]):
          $active = $dispo===$k;
        ?>
        <a href="<?=triUrl('dispo',$k,$id)?>"
           class="badge-sd <?=$active?'b-orange':$cls?>"
           style="text-decoration:none;padding:7px 14px;cursor:pointer;font-size:12px;">
          <?=$lbl?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

  </div>
</div>

<!-- ── LISTE LIVREURS ─────────────────────────────────── -->
<form method="POST">
  <div class="sd-card mb-4">

    <?php if(!$livreurs): ?>
    <div class="sd-card-body text-center py-5">
      <div style="font-size:42px;margin-bottom:12px;">🔍</div>
      <h3 style="font-size:18px;margin-bottom:8px;">Aucun livreur trouvé</h3>
      <p class="text-muted" style="font-size:14px;">Essayez de modifier vos filtres ou revenez dans quelques minutes.</p>
      <a href="?id=<?=$id?>" class="btn-sd btn-ghost-sd btn-sm-sd mt-2">
        <i class="bi bi-x-circle"></i>Réinitialiser les filtres
      </a>
    </div>

    <?php else:
      $vehIco=['Moto'=>'🏍️','Tricycle'=>'🛺','Voiture'=>'🚗'];
      foreach($livreurs as $lv):
        $ini   = strtoupper(substr($lv['nom'],0,1));
        $on    = (bool)$lv['disponible'];
        $note  = number_format($lv['note_moyenne'],1);
    ?>
    <label style="cursor:pointer;display:block;">
      <input type="radio" name="livreur_id" value="<?=$lv['id']?>" class="d-none lv-radio">
      <div class="lv-row" style="display:flex;align-items:center;gap:14px;padding:16px;border-bottom:1px solid var(--sd-border);transition:background .15s;">

        <!-- Avatar -->
        <div class="lav" style="width:52px;height:52px;flex-shrink:0;font-size:20px;position:relative;">
          <?php if(!empty($lv['photo'])&&$lv['photo']!=='default.png'): ?>
            <img src="../assets/img/users/<?=e($lv['photo'])?>" alt="">
          <?php else: ?>
            <?=$ini?>
          <?php endif; ?>
          <span class="ldot sdot <?=$on?'on':'out'?>" style="position:absolute;bottom:2px;right:2px;"></span>
        </div>

        <!-- Infos -->
        <div style="flex:1;min-width:0;">
          <div style="display:flex;align-items:center;gap:6px;margin-bottom:3px;flex-wrap:wrap;">
            <span style="font-weight:700;font-size:14px;"><?=e($lv['nom'])?></span>
            <span class="badge-sd b-green" style="font-size:9px;padding:2px 6px;">✓ Vérifié</span>
            <?php if($on): ?>
            <span class="badge-sd b-green" style="font-size:9px;padding:2px 6px;">Disponible</span>
            <?php else: ?>
            <span class="badge-sd b-gray" style="font-size:9px;padding:2px 6px;">Hors ligne</span>
            <?php endif; ?>
          </div>
          <div style="font-size:12px;color:var(--sd-muted);display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <span><i class="bi bi-star-fill text-warning me-1" style="font-size:10px;"></i><?=$note?>/5</span>
            <span><i class="bi bi-bicycle me-1" style="font-size:10px;"></i><?=$lv['nb_courses']?> courses</span>
            <?php if($lv['type_vehicule']): ?>
            <span><?=$vehIco[$lv['type_vehicule']]??''?> <?=e($lv['type_vehicule'])?></span>
            <?php endif; ?>
            <?php if($lv['quartier']): ?>
            <span><i class="bi bi-geo-alt me-1" style="font-size:10px;"></i><?=e($lv['quartier'])?></span>
            <?php endif; ?>
          </div>
        </div>

        <!-- Gain livreur + check -->
        <div style="text-align:right;flex-shrink:0;display:flex;align-items:center;gap:10px;">
          <div>
            <div class="price-pill" style="font-size:13px;"><?=number_format($cmd['montant']*0.80,0,',',' ')?> F</div>
            <div style="font-size:10px;color:var(--sd-muted);margin-top:2px;">Gain livreur</div>
          </div>
          <div class="lv-check" style="width:24px;height:24px;border-radius:50%;border:2px solid var(--sd-border);display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all .2s;"></div>
        </div>

      </div>
    </label>
    <?php endforeach; endif; ?>

  </div>

  <?php if($livreurs): ?>
  <button type="submit" class="btn-sd btn-primary-sd btn-block" id="btn-confirm" disabled style="opacity:.5;">
    <i class="bi bi-check2-circle"></i>Confirmer ce livreur
  </button>
  <?php endif; ?>

</form>

<!-- Info dispatch auto -->
<div class="infobox mt-3">
  <i class="bi bi-robot text-orange me-2"></i>
  Si vous ne choisissez pas, le système assignera automatiquement le meilleur livreur disponible.
</div>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php'; ?>

<script>
document.querySelectorAll('.lv-radio').forEach(radio => {
  radio.addEventListener('change', () => {
    // Reset tous
    document.querySelectorAll('.lv-row').forEach(row => {
      row.style.background = '';
      row.style.borderLeft = '';
    });
    document.querySelectorAll('.lv-check').forEach(c => {
      c.style.background    = '';
      c.style.borderColor   = 'var(--sd-border)';
      c.innerHTML           = '';
    });

    // Activer le sélectionné
    const row = radio.closest('label').querySelector('.lv-row');
    const chk = radio.closest('label').querySelector('.lv-check');
    row.style.background  = 'var(--sd-ol)';
    row.style.borderLeft  = '3px solid var(--sd-orange)';
    chk.style.background  = 'var(--sd-orange)';
    chk.style.borderColor = 'var(--sd-orange)';
    chk.innerHTML         = '<i class="bi bi-check" style="color:#fff;font-size:13px;"></i>';

    // Activer le bouton
    const btn = document.getElementById('btn-confirm');
    if(btn){ btn.disabled=false; btn.style.opacity='1'; }
  });
});
</script>