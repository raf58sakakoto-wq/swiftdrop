<?php
$bp='../'; $active_page='suivi';
require_once '../includes/db.php'; guard();
$u=me(); $page_title='Suivi livraison — SwiftDrop';
$id=(int)($_GET['id']??0);
$db=getDB();

// Si pas d'id, prendre la dernière commande active
if(!$id){
    $last=$db->query("SELECT id FROM commandes WHERE client_id={$u['id']} AND statut IN('en_attente','acceptee','en_cours') ORDER BY created_at DESC LIMIT 1")->fetch_assoc();
    if($last) $id=$last['id'];
}

$cmd=null;
if($id){
    $cmd=$db->query(
        "SELECT c.*, u.nom AS livreur_nom, u.telephone AS livreur_tel,
                u.photo AS livreur_photo, l.note_moyenne, l.type_vehicule,
                l.gps_lat, l.gps_lng, l.gps_updated_at
         FROM commandes c
         LEFT JOIN users u ON u.id=c.livreur_id
         LEFT JOIN livreurs l ON l.user_id=c.livreur_id
         WHERE c.id=$id AND c.client_id={$u['id']} LIMIT 1"
    )->fetch_assoc();
}

// Toutes les commandes du client (sélecteur)
$all_cmds=$db->query(
    "SELECT id,reference,statut FROM commandes
     WHERE client_id={$u['id']}
     ORDER BY created_at DESC LIMIT 20"
)->fetch_all(MYSQLI_ASSOC);

$steps=[
    ['en_attente','bi-clock',         'En attente',  'Demande publiée, recherche d\'un livreur'],
    ['acceptee',  'bi-person-check',  'Acceptée',    'Un livreur a accepté votre commande'],
    ['en_cours',  'bi-bicycle',       'En cours',    'Votre livreur est en route'],
    ['livree',    'bi-check-circle-fill','Livrée',   'Colis remis au destinataire'],
];
$current_idx = $cmd ? (array_search($cmd['statut'], array_column($steps,0)) ?: 0) : 0;

// Centre par défaut : Parakou, Bénin
$default_lat = 9.3370;
$default_lng = 2.6280;
$has_gps     = $cmd && !empty($cmd['gps_lat']) && !empty($cmd['gps_lng']);

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?=htmlspecialchars($page_title)?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,700;0,900&family=Cabinet+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="<?=$bp?>assets/css/swiftdrop.css" rel="stylesheet">
<link href="<?=$bp?>assets/css/layout.css" rel="stylesheet">
<!-- Leaflet.js -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css">
<style>
#map {
  height: 320px;
  width: 100%;
  border-radius: 16px;
  z-index: 1;
  background: #e8f4e8;
}
.gps-status {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  padding: 8px 14px;
  border-radius: 20px;
  font-weight: 600;
}
.gps-status.live  { background: #e8f8ee; color: #1DB954; }
.gps-status.wait  { background: #fff8e1; color: #e65100; }
.gps-status.off   { background: var(--sd-bg); color: var(--sd-muted); }
.gps-dot { width:8px;height:8px;border-radius:50%;background:currentColor;display:inline-block; }
.gps-dot.pulse { animation: pulse 1.5s ease-in-out infinite; }
@keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.3)} }
</style>
</head>
<body>

<?php
require_once '../includes/sidebar.php';
echo '<script>document.body.classList.add("has-sidebar");</script>';
?>

<div class="sd-layout-wrap">
<?php require_once '../includes/topbar.php'; ?>
<div class="sd-layout-body">
<main class="sd-main-content">

<?php if(isset($_GET['new'])): ?>
<div class="sd-alert al-success mb-4">
  <i class="bi bi-check-circle"></i>
  <span>Paiement confirmé ! Votre livreur a été notifié.</span>
</div>
<?php endif; ?>

<!-- En-tête -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 style="font-size:24px;margin-bottom:4px;">Suivi livraison</h1>
    <?php if($cmd): ?>
    <?php if($cmd['heure_nuit']??0): ?>
    <span class="badge-sd b-gray" style="background:#1a1a2e;color:#F45B1A;border:1px solid #F45B1A;">
      🌙 Livraison de nuit
    </span>
    <?php endif; ?>
    <span class="badge-sd <?=$cmd['statut']==='livree'?'b-green':($cmd['statut']==='litige'?'b-red':'b-orange')?>">
      <?=ucfirst(str_replace('_',' ',$cmd['statut']))?>
    </span>
    <?php endif; ?>
  </div>
  <?php if(count($all_cmds)>1): ?>
  <div style="min-width:220px;">
    <div class="iw">
      <i class="bi bi-box-seam iico"></i>
      <select class="sd-input" onchange="window.location='suivi.php?id='+this.value" style="height:42px;font-size:13px;">
        <?php foreach($all_cmds as $c): ?>
        <option value="<?=$c['id']?>" <?=$c['id']==$id?'selected':''?>>
          <?=e($c['reference'])?> — <?=ucfirst(str_replace('_',' ',$c['statut']))?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if(!$cmd): ?>
<div class="sd-card sd-card-body text-center py-5">
  <div style="font-size:48px;margin-bottom:16px;">📦</div>
  <h3 style="font-size:18px;margin-bottom:8px;">Aucune livraison en cours</h3>
  <p class="text-muted" style="font-size:14px;">Vous n'avez pas de commande active à suivre.</p>
  <a href="nouvelle_demande.php" class="btn-sd btn-primary-sd mt-3 d-inline-flex">
    <i class="bi bi-plus-circle"></i>Créer une demande
  </a>
</div>

<?php else: ?>

<!-- ── CARTE GPS ──────────────────────────────────────── -->
<div class="sd-card mb-4">
  <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
    <div style="font-size:14px;font-weight:700;">
      <i class="bi bi-map me-2" style="color:var(--sd-orange);"></i>Carte GPS — Parakou
    </div>
    <div class="gps-status off" id="gps-status">
      <span class="gps-dot" id="gps-dot"></span>
      <span id="gps-status-text">En attente de position…</span>
    </div>
  </div>
  <div style="padding:12px;">
    <div id="map"></div>
    <div style="font-size:11px;color:var(--sd-muted);margin-top:8px;text-align:center;" id="gps-last-update">
      Position mise à jour toutes les 10 secondes
    </div>
  </div>
</div>

<div class="row g-3 mb-3">

  <!-- Étapes tracking -->
  <div class="col-md-7">
    <div class="sd-card sd-card-body">
      <h3 style="font-size:15px;margin-bottom:20px;font-weight:700;">Progression</h3>
      <?php foreach($steps as $si=>[$skey,$sico,$slbl,$sdesc]):
        $cls = $si < $current_idx ? 'done' : ($si === $current_idx ? 'active' : '');
      ?>
      <div class="track-step <?=$cls?>">
        <div class="track-icon"><i class="bi <?=$sico?>"></i></div>
        <div>
          <div style="font-weight:700;font-size:14px;"><?=e($slbl)?></div>
          <div style="font-size:12px;color:var(--sd-muted);"><?=e($sdesc)?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Info livreur + code OTP -->
  <div class="col-md-5 d-flex flex-column gap-3">
    <div class="sd-card sd-card-body">
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:12px;">Livreur assigné</div>
      <?php if($cmd['livreur_nom']): ?>
      <div class="d-flex align-items-center gap-3 mb-3">
        <div class="lav" style="width:48px;height:48px;flex-shrink:0;">
          <?php if(!empty($cmd['livreur_photo'])&&$cmd['livreur_photo']!=='default.png'): ?>
            <img src="../assets/img/users/<?=e($cmd['livreur_photo'])?>" alt="">
          <?php else: ?>
            <?=strtoupper(substr($cmd['livreur_nom'],0,1))?>
          <?php endif; ?>
        </div>
        <div>
          <div style="font-weight:700;font-size:15px;">
            <?=e($cmd['livreur_nom'])?>
            <span class="badge-sd b-green" style="font-size:9px;">✓</span>
          </div>
          <div style="font-size:12px;color:var(--sd-muted);">
            <i class="bi bi-star-fill text-warning me-1"></i>
            <?=number_format($cmd['note_moyenne']??5,1)?>/5
            <?php if($cmd['type_vehicule']): ?>
             · <?=['Moto'=>'🏍️','Tricycle'=>'🛺','Voiture'=>'🚗'][$cmd['type_vehicule']]??''?> <?=e($cmd['type_vehicule'])?>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <a href="chat.php?id=<?=$id?>" class="btn-sd btn-outline-sd btn-block btn-sm-sd mb-2">
        <i class="bi bi-chat-dots"></i>Envoyer un message
      </a>
      <?php if(in_array($cmd['statut'],['acceptee','en_cours','livree'])):
        $delai_ok = (time()-strtotime($cmd['created_at'])) <= 3600;
      ?>
      <?php if($delai_ok): ?>
      <a href="litige.php?id=<?=$id?>"
         class="btn-sd btn-sm-sd btn-block"
         style="background:#fff5f5;color:var(--sd-red);border:1.5px solid var(--sd-red);">
        <i class="bi bi-exclamation-triangle"></i>Déclarer un litige
      </a>
      <?php else: ?>
      <div style="font-size:11px;color:var(--sd-muted);padding:8px 10px;background:var(--sd-bg);border-radius:8px;text-align:center;border:1px solid var(--sd-border);">
        <i class="bi bi-clock me-1"></i>Délai litige expiré (1h)
      </div>
      <?php endif; ?>
      <?php endif; ?>
      <?php else: ?>
      <div class="text-center py-3">
        <div style="font-size:32px;margin-bottom:8px;">⏳</div>
        <p class="text-muted" style="font-size:13px;margin:0;">Recherche d'un livreur disponible…</p>
      </div>
      <?php endif; ?>
    </div>

    <?php if($cmd['statut']==='en_cours' && $cmd['code_validation']): ?>
    <div class="sd-card sd-card-body" style="border:2px solid var(--sd-orange);">
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:10px;">Code SMS destinataire</div>
      <div style="text-align:center;font-family:var(--fd);font-size:36px;font-weight:900;color:var(--sd-orange);letter-spacing:10px;margin-bottom:8px;">
        <?=e($cmd['code_validation'])?>
      </div>
      <p style="font-size:11px;color:var(--sd-muted);margin:0;line-height:1.5;">
        Envoyé par SMS au <strong><?=e($cmd['tel_destinataire']??'—')?></strong>. Le livreur doit le saisir pour confirmer la livraison.
      </p>
    </div>
    <?php endif; ?>
  </div>

</div>

<!-- Trajet -->
<div class="sd-card sd-card-body">
  <div style="font-size:13px;font-weight:700;margin-bottom:16px;">Détail du trajet</div>
  <div class="row g-3">
    <div class="col-md-6">
      <div style="display:flex;gap:10px;align-items:flex-start;">
        <div style="width:10px;height:10px;border-radius:50%;background:var(--sd-orange);margin-top:4px;flex-shrink:0;"></div>
        <div>
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:4px;">Enlèvement</div>
          <div style="font-weight:600;"><?=e($cmd['lieu_enlevement'])?></div>
          <?php if($cmd['repere_enlevement']): ?><div style="font-size:12px;color:var(--sd-muted);"><?=e($cmd['repere_enlevement'])?></div><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div style="display:flex;gap:10px;align-items:flex-start;">
        <i class="bi bi-geo-alt-fill" style="color:var(--sd-orange);margin-top:4px;flex-shrink:0;"></i>
        <div>
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:4px;">Livraison</div>
          <div style="font-weight:600;"><?=e($cmd['lieu_livraison'])?></div>
          <?php if($cmd['repere_livraison']): ?><div style="font-size:12px;color:var(--sd-muted);"><?=e($cmd['repere_livraison'])?></div><?php endif; ?>
          <?php if($cmd['tel_destinataire']): ?><div style="font-size:12px;margin-top:4px;"><i class="bi bi-telephone me-1"></i><?=e($cmd['tel_destinataire'])?></div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php endif; ?>

</main>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js"></script>
<script src="<?=$bp?>assets/js/swiftdrop.js"></script>
<script src="<?=$bp?>assets/js/layout.js"></script>

<?php if($cmd): ?>
<script>
const CMD_ID    = <?=$id?>;
const HAS_CMD   = <?=$cmd['livreur_nom'] ? 'true' : 'false'?>;
const INIT_LAT  = <?=$has_gps ? (float)$cmd['gps_lat'] : $default_lat?>;
const INIT_LNG  = <?=$has_gps ? (float)$cmd['gps_lng'] : $default_lng?>;
const STATUT    = '<?=e($cmd['statut'])?>';

// ── Initialisation Leaflet ───────────────────────────────
const map = L.map('map').setView([INIT_LAT, INIT_LNG], 14);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '© <a href="https://openstreetmap.org">OpenStreetMap</a> contributors',
  maxZoom: 19
}).addTo(map);

// Icône livreur personnalisée
const livreurIcon = L.divIcon({
  html: `<div style="
    width:40px;height:40px;border-radius:50%;
    background:#F45B1A;border:3px solid #fff;
    display:flex;align-items:center;justify-content:center;
    font-size:20px;box-shadow:0 3px 12px rgba(244,91,26,.4);">
    🏍️
  </div>`,
  iconSize: [40,40],
  iconAnchor: [20,20],
  className: ''
});

// Icône destination
const destIcon = L.divIcon({
  html: `<div style="
    width:36px;height:36px;border-radius:50%;
    background:#1DB954;border:3px solid #fff;
    display:flex;align-items:center;justify-content:center;
    font-size:18px;box-shadow:0 3px 12px rgba(29,185,84,.4);">
    📍
  </div>`,
  iconSize: [36,36],
  iconAnchor: [18,18],
  className: ''
});

let livreurMarker = null;
let positionCircle = null;

// Marqueur destination fixe (centre de Parakou si pas de coordonnées réelles)
const destMarker = L.marker([<?=$default_lat?>, <?=$default_lng?>], { icon: destIcon })
  .addTo(map)
  .bindPopup('<strong>Destination</strong><br><?=e(addslashes($cmd['lieu_livraison']))?>');

// ── Fonctions UI ─────────────────────────────────────────
function setGpsStatus(state, text) {
  const el  = document.getElementById('gps-status');
  const dot = document.getElementById('gps-dot');
  const txt = document.getElementById('gps-status-text');
  el.className  = 'gps-status ' + state;
  dot.className = 'gps-dot' + (state==='live' ? ' pulse' : '');
  txt.textContent = text;
}

function updateLastUpdate(secAgo) {
  const el = document.getElementById('gps-last-update');
  if(secAgo === null || secAgo === undefined){
    el.textContent = 'Position mise à jour toutes les 10 secondes';
    return;
  }
  if(secAgo < 15) el.textContent = 'Position mise à jour à l\'instant';
  else if(secAgo < 60) el.textContent = `Position mise à jour il y a ${secAgo}s`;
  else el.textContent = `Position mise à jour il y a ${Math.round(secAgo/60)} min`;
}

// ── Lecture GPS depuis l'API ──────────────────────────────
async function fetchGPS() {
  if(STATUT === 'livree' || STATUT === 'annulee') return;
  if(!HAS_CMD){ setGpsStatus('off', 'Aucun livreur assigné'); return; }

  try {
    const res  = await fetch(`<?=$bp?>api/gps.php?cmd_id=${CMD_ID}`);
    const data = await res.json();

    if(!data.ok){ setGpsStatus('off', 'Erreur de connexion'); return; }

    if(!data.gps){
      setGpsStatus('wait', 'Livreur hors ligne');
      updateLastUpdate(null);
      return;
    }

    // Mettre à jour le marqueur livreur
    const latlng = [data.lat, data.lng];
    if(!livreurMarker){
      livreurMarker = L.marker(latlng, { icon: livreurIcon })
        .addTo(map)
        .bindPopup(`<strong>${data.livreur_nom}</strong><br>Position en temps réel`);
    } else {
      livreurMarker.setLatLng(latlng);
    }

    // Cercle de précision
    if(positionCircle){ positionCircle.remove(); }
    positionCircle = L.circle(latlng, {
      radius: 50,
      color: '#F45B1A',
      fillColor: '#F45B1A',
      fillOpacity: 0.12,
      weight: 1
    }).addTo(map);

    // Centrer la carte sur le livreur
    map.panTo(latlng, { animate: true, duration: 0.8 });

    // Statut
    const fresh = data.sec_ago !== null && data.sec_ago < 30;
    setGpsStatus(fresh ? 'live' : 'wait',
      fresh ? `En direct · ${data.livreur_nom}` : `Dernière position · ${data.livreur_nom}`
    );
    updateLastUpdate(data.sec_ago);

  } catch(e) {
    setGpsStatus('off', 'Connexion perdue');
  }
}

// Lancer immédiatement puis toutes les 10s
fetchGPS();
if(STATUT !== 'livree' && STATUT !== 'annulee'){
  setInterval(fetchGPS, 10000);
}
</script>
<?php endif; ?>

</body>
</html>