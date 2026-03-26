<?php
$bp='../'; $active_page='dashboard';
require_once '../includes/db.php'; guard();
if(role()!=='livreur'){header('Location:../client/dashboard.php');exit;}
$page_title='Tableau de bord livreur — SwiftDrop';
$u=me(); $db=getDB();
$lv=$db->query("SELECT * FROM livreurs WHERE user_id={$u['id']} LIMIT 1")->fetch_assoc();
if(!$lv){header('Location:../auth/login.php');exit;}
$stats=$db->query("SELECT COUNT(*) nb,COALESCE(SUM(montant*0.80),0) gains FROM commandes WHERE livreur_id={$u['id']} AND statut='livree'")->fetch_assoc();
$actives=$db->query("SELECT c.*,u.nom cnom,u.telephone ctel FROM commandes c JOIN users u ON u.id=c.client_id WHERE c.livreur_id={$u['id']} AND c.statut IN('acceptee','en_cours') ORDER BY c.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$disponible=(int)$lv['disponible'];
if(isset($_POST['toggle_dispo'])){
  $nd=$disponible?0:1;
  $db->query("UPDATE livreurs SET disponible=$nd WHERE user_id={$u['id']}");
  header('Location:dashboard.php');exit;
}

// Désistement : le livreur ne peut pas effectuer la mission
if(isset($_POST['desister'])){
  $mid=(int)($_POST['mission_id']??0);
  if($mid){
    // Remettre la commande en attente et libérer le livreur
    $db->query("UPDATE commandes SET livreur_id=NULL, statut='en_attente' WHERE id=$mid AND livreur_id={$u['id']} AND statut='acceptee'");
    // Notifier le client
    $cmd=$db->query("SELECT client_id,reference FROM commandes WHERE id=$mid LIMIT 1")->fetch_assoc();
    if($cmd){
      $msg="Votre livreur ne peut plus effectuer la mission ".$cmd['reference'].". Un nouveau livreur va être assigné.";
      $db->query("INSERT INTO notifications(user_id,titre,message,type)VALUES({$cmd['client_id']},'Livreur désisté','$msg','alerte')");
    }
  }
  header('Location:dashboard.php');exit;
}
if(isset($_GET['action'])&&$_GET['action']==='notif_count'){
  $nb=$db->query("SELECT COUNT(*) c FROM notifications WHERE user_id={$u['id']} AND lu=0")->fetch_assoc()['c'];
  header('Content-Type:application/json');echo json_encode(['count'=>(int)$nb]);exit;
}
require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<?php if($lv['validation']==='en_attente'):?>
<div class="sd-alert al-blue mb-4"><i class="bi bi-clock"></i><span>Votre dossier est en cours de vérification. Délai : 24–48h.</span></div>
<?php elseif($lv['validation']==='refuse'):?>
<div class="sd-alert al-error mb-4"><i class="bi bi-x-circle"></i><span>Votre candidature a été refusée. Contactez-nous au +229 97 00 00 00.</span></div>
<?php endif;?>

<!-- Barre GPS -->
<div id="gps-bar" class="gps-bar gps-off mb-3" style="display:flex;align-items:center;gap:10px;padding:10px 16px;border-radius:12px;font-size:13px;font-weight:600;transition:all .3s;">
  <span style="font-size:16px;">📡</span>
  <span id="gps-txt">Chargement GPS…</span>
</div>
<style>
.gps-bar { border: 1.5px solid transparent; }
.gps-live { background:#e8f8ee; color:#1DB954; border-color:#a5d6a7; }
.gps-wait { background:#fff8e1; color:#e65100; border-color:#ffe082; }
.gps-err  { background:#ffebee; color:#c62828; border-color:#ef9a9a; }
.gps-off  { background:var(--sd-bg); color:var(--sd-muted); border-color:var(--sd-border); }
</style>

<?php if(isset($_GET['welcome'])):?>
<div class="sd-alert al-success mb-4"><i class="bi bi-bicycle"></i><span>Bienvenue <strong><?=e($u['nom'])?></strong> ! Votre dossier est en cours de validation.</span></div>
<?php endif;?>

<!-- Entête + toggle disponibilité -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 style="font-size:24px;margin-bottom:2px;">Bonjour, <?=e(explode(' ',$u['nom'])[0])?> 🏍️</h1>
    <div style="font-size:14px;color:var(--sd-muted);"><i class="bi bi-star-fill text-warning me-1"></i><?=number_format($lv['note_moyenne'],1)?> · <?=$lv['nb_courses']?> courses</div>
  </div>
  <form method="POST">
    <button type="submit" name="toggle_dispo"
      class="btn-sd <?=$disponible?'btn-success-sd':'btn-outline-sd'?>"
      style="min-width:170px;">
      <span class="sdot <?=$disponible?'on':'out'?>"></span>
      <?=$disponible?'Je suis disponible':'Je suis hors ligne'?>
    </button>
  </form>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="sd-stat"><div class="val"><?=(int)($stats['nb']??0)?></div><div class="lbl">Livraisons</div></div></div>
  <div class="col-6 col-md-3"><div class="sd-stat green"><div class="val"><?=number_format($stats['gains']??0,0,',',' ')?> F</div><div class="lbl">Gains totaux</div></div></div>
  <div class="col-6 col-md-3"><div class="sd-stat blue"><div class="val"><?=number_format($lv['solde'],0,',',' ')?> F</div><div class="lbl">Solde dispo</div></div></div>
  <div class="col-6 col-md-3"><div class="sd-stat"><div class="val"><?=number_format($lv['note_moyenne'],1)?>★</div><div class="lbl">Note moyenne</div></div></div>
</div>

<!-- Actions rapides -->
<div class="row g-3 mb-4">
  <?php foreach([
    ['missions.php','bi-bicycle','var(--sd-ol)','var(--sd-orange)','Missions dispo'],
    ['gains.php','bi-wallet2','var(--sd-gl)','var(--sd-green)','Mes gains'],
    ['valider_livraison.php','bi-check2-circle','var(--sd-bl)','var(--sd-blue)','Valider livraison'],
    ['profil.php','bi-person-circle','#f3e5f5','#7b1fa2','Mon profil'],
  ] as [$href,$ico,$bg,$clr,$lbl]):?>
  <div class="col-6 col-md-3">
    <a href="<?=$href?>" class="sd-card sd-card-body d-block text-decoration-none text-center" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform=''">
      <div style="width:50px;height:50px;background:<?=$bg?>;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;color:<?=$clr?>;margin:0 auto 10px;"><i class="bi <?=$ico?>"></i></div>
      <div style="font-weight:700;font-size:13px;"><?=$lbl?></div>
    </a>
  </div>
  <?php endforeach;?>
</div>

<!-- Missions actives -->
<div class="sd-card">
  <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);display:flex;justify-content:space-between;align-items:center;">
    <h2 style="font-size:16px;margin:0;">Missions en cours</h2>
    <a href="missions.php" class="btn-sd btn-ghost-sd btn-sm-sd">Voir missions <i class="bi bi-arrow-right"></i></a>
  </div>

  <?php if(!$actives):?>
  <div class="sd-card-body text-center py-5">
    <div style="font-size:48px;margin-bottom:12px;">🏍️</div>
    <h3 style="font-size:18px;margin-bottom:8px;">Aucune mission active</h3>
    <p class="text-muted" style="font-size:14px;">Passez en ligne pour recevoir des missions</p>
    <form method="POST" class="mt-3 d-inline-block">
      <button type="submit" name="toggle_dispo" class="btn-sd btn-primary-sd"><i class="bi bi-toggle-on"></i>Me mettre disponible</button>
    </form>
  </div>
  <?php else: foreach($actives as $m):?>
  <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
    <div class="d-flex align-items-start justify-content-between gap-3">
      <div style="flex:1;">
        <div class="d-flex align-items-center gap-2 mb-2">
          <span style="font-family:var(--fd);font-weight:700;color:var(--sd-orange);"><?=e($m['reference'])?></span>
          <span class="badge-sd <?=$m['statut']==='en_cours'?'b-orange':'b-blue'?>"><?=$m['statut']==='en_cours'?'En cours':'Acceptée'?></span>
        </div>
        <div class="d-flex gap-2 mb-1">
          <i class="bi bi-circle-fill text-orange" style="font-size:8px;margin-top:5px;"></i>
          <div>
            <div style="font-size:13px;font-weight:600;"><?=e($m['lieu_enlevement'])?></div>
            <?php if($m['repere_enlevement']):?><div style="font-size:11px;color:var(--sd-muted);"><?=e($m['repere_enlevement'])?></div><?php endif;?>
          </div>
        </div>
        <div class="d-flex gap-2">
          <i class="bi bi-geo-alt-fill text-orange" style="font-size:10px;margin-top:3px;"></i>
          <div>
            <div style="font-size:13px;font-weight:600;"><?=e($m['lieu_livraison'])?></div>
            <?php if($m['repere_livraison']):?><div style="font-size:11px;color:var(--sd-muted);"><?=e($m['repere_livraison'])?></div><?php endif;?>
          </div>
        </div>
        <div style="font-size:12px;color:var(--sd-muted);margin-top:6px;"><i class="bi bi-telephone me-1"></i><?=e($m['tel_destinataire'])?></div>
      </div>
      <div class="text-end">
        <div class="price-pill mb-2"><?=number_format($m['montant']*0.80,0,',',' ')?> F</div>
        <?php if($m['heure_nuit']??0): ?>
        <div style="font-size:10px;text-align:center;background:#1a1a2e;color:#F45B1A;border-radius:6px;padding:2px 6px;margin-bottom:4px;">🌙 Nuit</div>
        <?php endif; ?>
        <div class="d-flex flex-column gap-1">
          <?php if($m['statut']==='en_cours'):?>
          <a href="valider_livraison.php?id=<?=$m['id']?>" class="btn-sd btn-success-sd btn-sm-sd"><i class="bi bi-check2"></i>Valider</a>
          <?php else:?>
          <a href="accepter_mission.php?id=<?=$m['id']?>&action=start" class="btn-sd btn-primary-sd btn-sm-sd mb-1"><i class="bi bi-play-fill"></i>Démarrer</a>
          <form method="POST" onsubmit="return confirm('Confirmer le désistement ? La commande sera remise en attente et le client sera notifié.')">
            <input type="hidden" name="mission_id" value="<?=$m['id']?>">
            <button type="submit" name="desister" class="btn-sd btn-sm-sd d-block w-100"
              style="background:#fff5f5;color:var(--sd-red);border:1px solid var(--sd-red);font-size:11px;">
              <i class="bi bi-x-circle"></i>Je ne peux pas livrer
            </button>
          </form>
          <?php endif;?>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach;endif;?>
</div>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php';?>
<script>
// ══════════════════════════════════════════════
// GPS automatique — envoi toutes les 10s
// S'active uniquement si le livreur est disponible
// ══════════════════════════════════════════════
const DISPO = <?=$disponible?'true':'false'?>;
const GPS_URL = '../api/gps.php';

const gpsBar = document.getElementById('gps-bar');
const gpsTxt = document.getElementById('gps-txt');

function setGpsUI(state, txt){
  if(!gpsBar || !gpsTxt) return;
  gpsBar.className = 'gps-bar gps-' + state;
  gpsTxt.textContent = txt;
}

let watchId = null;

function startGPS(){
  if(!navigator.geolocation){
    setGpsUI('err', 'GPS non disponible sur cet appareil');
    return;
  }
  setGpsUI('wait', 'Demande d\'autorisation GPS…');
  watchId = navigator.geolocation.watchPosition(
    pos => sendPosition(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy),
    err => {
      const msgs = {1:'Permission GPS refusée',2:'GPS indisponible',3:'Délai GPS expiré'};
      setGpsUI('err', msgs[err.code] || 'Erreur GPS');
    },
    { enableHighAccuracy: true, maximumAge: 8000, timeout: 12000 }
  );
}

function stopGPS(){
  if(watchId !== null){ navigator.geolocation.clearWatch(watchId); watchId=null; }
  setGpsUI('off', 'GPS désactivé — passez en ligne pour le partager');
}

async function sendPosition(lat, lng, accuracy){
  setGpsUI('live', `📍 Position partagée · Précision ±${Math.round(accuracy||0)}m`);
  try {
    await fetch(GPS_URL, {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({lat, lng})
    });
  } catch(e){ setGpsUI('err', 'Erreur envoi GPS — vérifiez votre connexion'); }
}

// Démarrer ou arrêter selon la disponibilité
if(DISPO){ startGPS(); } else { stopGPS(); }
</script>