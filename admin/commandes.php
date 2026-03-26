<?php
$bp='../'; $active_page='commandes';
require_once '../includes/db.php'; guard();
if(role()!=='admin'){header('Location:../index.php');exit;}
$page_title='Commandes — SwiftDrop';
$u=me(); $db=getDB();

// ── Paramètres filtres ─────────────────────────────────────
$filtre  = e($_GET['filtre']  ?? 'toutes');
$search  = e($_GET['search']  ?? '');
$page_n  = max(1,(int)($_GET['page'] ?? 1));
$perpage = 15;
$offset  = ($page_n - 1) * $perpage;

// ── AJAX : assigner un livreur ─────────────────────────────
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='assigner_livreur'){
    header('Content-Type:application/json');
    $cmd_id = (int)($_POST['cmd_id']  ?? 0);
    $liv_id = (int)($_POST['livreur_id'] ?? 0);
    if(!$cmd_id || !$liv_id){ echo json_encode(['ok'=>false,'error'=>'Paramètres manquants']); exit; }
    $chk=$db->query("SELECT id FROM commandes WHERE id=$cmd_id AND livreur_id IS NULL AND statut='en_attente' LIMIT 1")->fetch_assoc();
    if(!$chk){ echo json_encode(['ok'=>false,'error'=>'Commande non disponible']); exit; }
    $lv=$db->query("SELECT u.nom FROM livreurs l JOIN users u ON u.id=l.user_id WHERE l.user_id=$liv_id AND l.validation='valide' AND u.statut='actif' LIMIT 1")->fetch_assoc();
    if(!$lv){ echo json_encode(['ok'=>false,'error'=>'Livreur invalide']); exit; }
    $db->query("UPDATE commandes SET livreur_id=$liv_id, statut='acceptee' WHERE id=$cmd_id");
    $ref=$db->query("SELECT reference,lieu_enlevement,lieu_livraison FROM commandes WHERE id=$cmd_id LIMIT 1")->fetch_assoc();
    $msg="Mission assignée par admin : ".addslashes($ref['reference'])." — ".addslashes($ref['lieu_enlevement'])." → ".addslashes($ref['lieu_livraison']);
    $db->query("INSERT INTO notifications(user_id,titre,message,type)VALUES($liv_id,'Mission assignée','$msg','info')");
    echo json_encode(['ok'=>true,'livreur_nom'=>$lv['nom']]);
    exit;
}

// ── AJAX : liste livreurs disponibles ─────────────────────
if(isset($_GET['action']) && $_GET['action']==='livreurs_dispo'){
    header('Content-Type:application/json');
    $livreurs=$db->query("SELECT u.id,u.nom,l.type_vehicule,l.note_moyenne,l.nb_courses,l.disponible FROM livreurs l JOIN users u ON u.id=l.user_id WHERE l.validation='valide' AND u.statut='actif' ORDER BY l.disponible DESC,l.note_moyenne DESC LIMIT 30")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['ok'=>true,'livreurs'=>$livreurs]);
    exit;
}

// ── AJAX : notif count ─────────────────────────────────────
if(isset($_GET['action'])&&$_GET['action']==='notif_count'){
    header('Content-Type:application/json'); echo json_encode(['count'=>0]); exit;
}

// ── WHERE ──────────────────────────────────────────────────
$where='1=1';
if($filtre!=='toutes') $where.=" AND c.statut='$filtre'";
if($search) $where.=" AND (c.reference LIKE '%$search%' OR uc.nom LIKE '%$search%' OR ul.nom LIKE '%$search%')";

$total=$db->query("SELECT COUNT(*) nb FROM commandes c JOIN users uc ON uc.id=c.client_id LEFT JOIN users ul ON ul.id=c.livreur_id WHERE $where")->fetch_assoc()['nb'];
$total_pages=max(1,ceil($total/$perpage));

$commandes=$db->query(
    "SELECT c.*, uc.nom cnom, uc.telephone ctel, ul.nom lnom,
            l.gps_lat, l.gps_lng, l.gps_updated_at, l.type_vehicule
     FROM commandes c
     JOIN users uc ON uc.id=c.client_id
     LEFT JOIN users ul ON ul.id=c.livreur_id
     LEFT JOIN livreurs l ON l.user_id=c.livreur_id
     WHERE $where ORDER BY c.created_at DESC
     LIMIT $perpage OFFSET $offset"
)->fetch_all(MYSQLI_ASSOC);

// Stats
$stats=[
    'total'      =>$db->query("SELECT COUNT(*) c FROM commandes")->fetch_assoc()['c'],
    'en_attente' =>$db->query("SELECT COUNT(*) c FROM commandes WHERE statut='en_attente'")->fetch_assoc()['c'],
    'en_cours'   =>$db->query("SELECT COUNT(*) c FROM commandes WHERE statut='en_cours'")->fetch_assoc()['c'],
    'livrees'    =>$db->query("SELECT COUNT(*) c FROM commandes WHERE statut='livree'")->fetch_assoc()['c'],
    'litiges'    =>$db->query("SELECT COUNT(*) c FROM commandes WHERE statut='litige'")->fetch_assoc()['c'],
];

$statusLabel=['en_attente'=>'En attente','acceptee'=>'Acceptée','en_cours'=>'En cours','livree'=>'Livrée','annulee'=>'Annulée','litige'=>'Litige'];
$statusBadge=['en_attente'=>'b-gray','acceptee'=>'b-blue','en_cours'=>'b-orange','livree'=>'b-green','annulee'=>'b-red','litige'=>'b-red'];

// Données JSON pour le modal (sans doublon de clé)
$cmdJson = json_encode(array_map(fn($c) => [
    'id'               => $c['id'],
    'reference'        => $c['reference'],
    'statut'           => $c['statut'],
    'livreur_id'       => $c['livreur_id'] ?? null,
    'cnom'             => $c['cnom'],
    'ctel'             => $c['ctel'],
    'lnom'             => $c['lnom'] ?? '—',
    'lieu_enlevement'  => $c['lieu_enlevement'],
    'repere_enlevement'=> $c['repere_enlevement'] ?? '',
    'lieu_livraison'   => $c['lieu_livraison'],
    'repere_livraison' => $c['repere_livraison'] ?? '',
    'tel_destinataire' => $c['tel_destinataire'] ?? '',
    'montant'          => number_format($c['montant'],0,',',' '),
    'commission'       => number_format($c['commission']??0,0,',',' '),
    'paiement_statut'  => $c['paiement_statut'],
    'operateur'        => $c['operateur_paiement'] ?? '—',
    'type_service'     => $c['type_service'],
    'code_validation'  => $c['code_validation'] ?? '—',
    'heure_nuit'       => (int)($c['heure_nuit'] ?? 0),
    'supplement_nuit'  => (float)($c['supplement_nuit'] ?? 0),
    'gps_lat'          => $c['gps_lat'] ? (float)$c['gps_lat'] : null,
    'gps_lng'          => $c['gps_lng'] ? (float)$c['gps_lng'] : null,
    'gps_updated_at'   => $c['gps_updated_at'] ?? null,
    'created_at'       => date('d/m/Y à H:i', strtotime($c['created_at'])),
], $commandes));

require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<!-- En-tête -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 style="font-size:24px;margin-bottom:2px;">Gestion des commandes</h1>
    <p class="text-muted" style="font-size:14px;"><?=$total?> commande<?=$total>1?'s':''?> au total</p>
  </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md col-lg"><div class="sd-stat"><div class="val"><?=$stats['total']?></div><div class="lbl">Total</div></div></div>
  <div class="col-6 col-md col-lg"><div class="sd-stat"><div class="val"><?=$stats['en_attente']?></div><div class="lbl">En attente</div></div></div>
  <div class="col-6 col-md col-lg"><div class="sd-stat blue"><div class="val"><?=$stats['en_cours']?></div><div class="lbl">En cours</div></div></div>
  <div class="col-6 col-md col-lg"><div class="sd-stat green"><div class="val"><?=$stats['livrees']?></div><div class="lbl">Livrées</div></div></div>
  <div class="col-6 col-md col-lg"><div class="sd-stat" style="<?=$stats['litiges']>0?'background:var(--sd-rl);':''?>">
    <div class="val" style="<?=$stats['litiges']>0?'color:var(--sd-red);':''?>"><?=$stats['litiges']?></div>
    <div class="lbl">Litiges</div></div></div>
</div>

<!-- Filtres + Recherche -->
<div class="sd-card mb-4">
  <div class="sd-card-body">
    <form method="GET" class="d-flex align-items-center gap-3 flex-wrap">
      <div class="d-flex gap-2 flex-wrap">
        <?php foreach(['toutes'=>'Toutes','en_attente'=>'En attente','acceptee'=>'Acceptée','en_cours'=>'En cours','livree'=>'Livrées','litige'=>'Litiges','annulee'=>'Annulées'] as $k=>$v): ?>
        <a href="?filtre=<?=$k?>&search=<?=urlencode($search)?>"
           class="badge-sd <?=$filtre===$k?'b-orange':'b-gray'?>"
           style="text-decoration:none;cursor:pointer;padding:6px 14px;">
          <?=$v?>
        </a>
        <?php endforeach; ?>
      </div>
      <div class="ms-auto" style="min-width:220px;">
        <div style="position:relative;">
          <i class="bi bi-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--sd-muted);font-size:14px;"></i>
          <input type="text" name="search" value="<?=e($search)?>"
                 placeholder="Référence, client, livreur…"
                 class="sd-input" style="padding-left:36px;height:38px;font-size:13px;">
          <input type="hidden" name="filtre" value="<?=e($filtre)?>">
        </div>
      </div>
      <button type="submit" class="btn-sd btn-primary-sd btn-sm-sd"><i class="bi bi-funnel"></i>Filtrer</button>
    </form>
  </div>
</div>

<!-- Tableau -->
<div class="sd-card">
  <?php if(!$commandes): ?>
  <div class="sd-card-body text-center py-5">
    <div style="font-size:40px;margin-bottom:12px;">📭</div>
    <h3 style="font-size:18px;">Aucune commande trouvée</h3>
  </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="sd-table">
      <thead>
        <tr><th>Référence</th><th>Client</th><th>Livreur</th><th>Trajet</th><th>Montant</th><th>Statut</th><th>Date</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach($commandes as $cmd): ?>
        <tr>
          <td>
            <span style="font-family:var(--fd);font-weight:700;color:var(--sd-orange);font-size:13px;">
              <?=e($cmd['reference'])?>
            </span>
            <?php if($cmd['heure_nuit']??0): ?>
            <span style="display:block;font-size:10px;background:#1a1a2e;color:#F45B1A;border-radius:4px;padding:1px 5px;margin-top:2px;width:fit-content;">🌙 Nuit</span>
            <?php endif; ?>
          </td>
          <td>
            <div style="font-size:13px;font-weight:600;"><?=e($cmd['cnom'])?></div>
            <div style="font-size:11px;color:var(--sd-muted);"><?=e($cmd['ctel'])?></div>
          </td>
          <td style="font-size:13px;">
            <?php if($cmd['lnom']): ?>
              <span class="badge-sd b-green" style="font-size:10px;">✓</span> <?=e($cmd['lnom'])?>
            <?php else: ?>
              <span class="text-muted" style="font-size:12px;">Non assigné</span>
            <?php endif; ?>
          </td>
          <td style="max-width:160px;">
            <div style="font-size:12px;font-weight:600;"><?=e(mb_substr($cmd['lieu_enlevement'],0,22))?></div>
            <div style="font-size:11px;color:var(--sd-muted);">→ <?=e(mb_substr($cmd['lieu_livraison'],0,22))?></div>
          </td>
          <td style="font-size:13px;font-weight:700;color:var(--sd-orange);">
            <?=number_format($cmd['montant'],0,',',' ')?> F
          </td>
          <td>
            <span class="badge-sd <?=$statusBadge[$cmd['statut']]??'b-gray'?>" style="font-size:10px;">
              <?=$statusLabel[$cmd['statut']]??$cmd['statut']?>
            </span>
          </td>
          <td style="font-size:11px;color:var(--sd-muted);white-space:nowrap;">
            <?=date('d/m/Y',strtotime($cmd['created_at']))?><br>
            <?=date('H:i',strtotime($cmd['created_at']))?>
          </td>
          <td>
            <button type="button" class="btn-sd btn-ghost-sd btn-sm-sd"
              onclick="voirCommande(<?=$cmd['id']?>)"
              style="padding:5px 10px;" title="Voir détails">
              <i class="bi bi-eye"></i>
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if($total_pages > 1): ?>
  <div class="sd-card-body" style="border-top:1px solid var(--sd-border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
    <span style="font-size:13px;color:var(--sd-muted);">
      Affichage <?=$offset+1?>–<?=min($offset+$perpage,$total)?> sur <?=$total?>
    </span>
    <div class="d-flex gap-2 flex-wrap">
      <?php if($page_n>1): ?>
      <a href="?filtre=<?=$filtre?>&search=<?=urlencode($search)?>&page=<?=$page_n-1?>" class="btn-sd btn-outline-sd btn-sm-sd">
        <i class="bi bi-chevron-left"></i> Précédent
      </a>
      <?php endif; ?>
      <?php for($p=max(1,$page_n-2);$p<=min($total_pages,$page_n+2);$p++): ?>
      <a href="?filtre=<?=$filtre?>&search=<?=urlencode($search)?>&page=<?=$p?>"
         class="btn-sd btn-sm-sd <?=$p===$page_n?'btn-primary-sd':'btn-outline-sd'?>" style="min-width:36px;">
        <?=$p?>
      </a>
      <?php endfor; ?>
      <?php if($page_n<$total_pages): ?>
      <a href="?filtre=<?=$filtre?>&search=<?=urlencode($search)?>&page=<?=$page_n+1?>" class="btn-sd btn-outline-sd btn-sm-sd">
        Suivant <i class="bi bi-chevron-right"></i>
      </a>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<!-- ═══════════════════════════════════════════════════════
     MODAL DÉTAIL COMMANDE
     — inline dans le flux, pas de position:fixed
     ═══════════════════════════════════════════════════════ -->
<div id="modal-overlay" style="display:none;margin-top:24px;">
  <div style="background:rgba(0,0,0,.45);border-radius:16px;padding:20px;display:flex;justify-content:center;">
    <div style="background:var(--sd-white);border-radius:16px;width:100%;max-width:580px;border:1px solid var(--sd-border);">

      <!-- Header modal -->
      <div style="padding:18px 22px;border-bottom:1px solid var(--sd-border);display:flex;justify-content:space-between;align-items:center;">
        <h3 id="modal-ref" style="font-size:17px;margin:0;font-weight:700;color:var(--sd-orange);font-family:var(--fd);"></h3>
        <button onclick="fermerModal()"
                style="background:var(--sd-bg);border:1px solid var(--sd-border);cursor:pointer;width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--sd-muted);font-size:16px;flex-shrink:0;">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <!-- Corps modal -->
      <div id="modal-body" style="padding:22px;max-height:70vh;overflow-y:auto;"></div>

    </div>
  </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css">
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js"></script>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php'; ?>

<script>
const cmdData = <?= $cmdJson ?>;

// ── Ouvrir le modal ────────────────────────────────────────
function voirCommande(id) {
  const c = cmdData.find(x => x.id == id);
  if(!c) return;

  const pLabels = {en_attente:'En attente',bloque:'Bloqué',libere:'Libéré',rembourse:'Remboursé'};
  const vehIco  = {Moto:'🏍️',Tricycle:'🛺',Voiture:'🚗'};

  document.getElementById('modal-ref').textContent = c.reference;
  document.getElementById('modal-body').innerHTML = `

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:18px;">
      <div>
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:5px;">Client</div>
        <div style="font-weight:700;font-size:14px;">${c.cnom}</div>
        <div style="font-size:12px;color:var(--sd-muted);">${c.ctel}</div>
      </div>
      <div>
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:5px;">Livreur</div>
        <div style="font-weight:700;font-size:14px;">${c.lnom !== '—' ? c.lnom : '<span style=\'color:var(--sd-muted);font-weight:400;\'>Non assigné</span>'}</div>
        ${c.code_validation !== '—' ? '<div style="font-size:12px;color:var(--sd-muted);">Code OTP : <strong>'+c.code_validation+'</strong></div>' : ''}
      </div>
    </div>

    <div style="background:var(--sd-bg);border-radius:12px;padding:14px;margin-bottom:14px;">
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:10px;">Trajet</div>
      <div style="display:flex;gap:10px;margin-bottom:8px;">
        <div style="width:10px;height:10px;border-radius:50%;background:var(--sd-orange);margin-top:4px;flex-shrink:0;"></div>
        <div>
          <div style="font-weight:600;font-size:13px;">${c.lieu_enlevement}</div>
          ${c.repere_enlevement ? '<div style="font-size:11px;color:var(--sd-muted);">'+c.repere_enlevement+'</div>' : ''}
        </div>
      </div>
      <div style="display:flex;gap:10px;">
        <div style="width:10px;height:10px;border-radius:50%;background:var(--sd-green);margin-top:4px;flex-shrink:0;"></div>
        <div>
          <div style="font-weight:600;font-size:13px;">${c.lieu_livraison}</div>
          ${c.repere_livraison ? '<div style="font-size:11px;color:var(--sd-muted);">'+c.repere_livraison+'</div>' : ''}
          ${c.tel_destinataire ? '<div style="font-size:11px;color:var(--sd-muted);">📞 '+c.tel_destinataire+'</div>' : ''}
        </div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px;">
      <div style="background:var(--sd-ol);border-radius:10px;padding:12px;text-align:center;">
        <div style="font-family:var(--fd);font-size:18px;font-weight:900;color:var(--sd-orange);">${c.montant} F</div>
        <div style="font-size:10px;color:var(--sd-muted);">Montant</div>
      </div>
      <div style="background:var(--sd-bg);border-radius:10px;padding:12px;text-align:center;">
        <div style="font-family:var(--fd);font-size:18px;font-weight:900;color:var(--sd-text);">${c.commission} F</div>
        <div style="font-size:10px;color:var(--sd-muted);">Commission</div>
      </div>
      <div style="background:var(--sd-bg);border-radius:10px;padding:12px;text-align:center;">
        <div style="font-size:12px;font-weight:700;color:var(--sd-text);">${c.operateur}</div>
        <div style="font-size:10px;color:var(--sd-muted);">Opérateur</div>
      </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;font-size:12px;color:var(--sd-muted);margin-bottom:14px;">
      <span>Service : <strong>${c.type_service}</strong></span>
      ${c.heure_nuit ? '<span style="background:#1a1a2e;color:#F45B1A;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;">🌙 Nuit · +'+Number(c.supplement_nuit).toLocaleString('fr-FR')+' F</span>' : ''}
      <span>Paiement : <strong>${pLabels[c.paiement_statut] || c.paiement_statut}</strong></span>
      <span style="margin-left:auto;">Créée le ${c.created_at}</span>
    </div>

    ${(c.statut === 'en_attente' && !c.livreur_id) ? `
    <div id="assign-zone" style="margin-bottom:14px;padding:16px;background:var(--sd-ol);border-radius:12px;border:1.5px solid var(--sd-om);">
      <div style="font-size:13px;font-weight:700;color:var(--sd-orange);margin-bottom:4px;">
        Assigner un livreur manuellement
      </div>
      <div style="font-size:12px;color:var(--sd-muted);margin-bottom:12px;">Sélectionnez un livreur ci-dessous — les disponibles apparaissent en premier.</div>

      <div id="livreurs-loading" style="font-size:12px;color:var(--sd-muted);padding:12px 0;text-align:center;">
        <i class="bi bi-hourglass-split me-1"></i>Chargement des livreurs…
      </div>
      <div id="livreurs-list" style="display:flex;flex-direction:column;gap:8px;max-height:280px;overflow-y:auto;"></div>
      <input type="hidden" id="sel-livreur-id" value="">

      <div style="margin-top:12px;display:flex;gap:8px;align-items:center;">
        <button onclick="assignerLivreur(${c.id})" class="btn-sd btn-primary-sd btn-sm-sd" style="font-size:12px;" id="btn-assign" disabled style="opacity:.5;">
          <i class="bi bi-check2-circle"></i>Confirmer l'assignation
        </button>
        <span id="sel-livreur-nom" style="font-size:12px;color:var(--sd-muted);"></span>
      </div>
      <div id="assign-msg" style="display:none;margin-top:8px;font-size:13px;font-weight:600;"></div>
    </div>` : ''}

    ${c.gps_lat ? `
    <div>
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:8px;">Position GPS livreur</div>
      <div id="admin-map-${c.id}" style="height:180px;border-radius:10px;overflow:hidden;"></div>
      <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">Mis à jour : ${c.gps_updated_at || '—'}</div>
    </div>` : `
    <div style="background:var(--sd-bg);border-radius:10px;padding:10px;text-align:center;font-size:13px;color:var(--sd-muted);">
      Position GPS non disponible
    </div>`}
  `;

  // Afficher le modal et scroller vers lui
  const overlay = document.getElementById('modal-overlay');
  overlay.style.display = 'block';
  overlay.scrollIntoView({ behavior:'smooth', block:'start' });

  // Init carte GPS si dispo
  if(c.gps_lat && c.gps_lng) initAdminMap(c.gps_lat, c.gps_lng, c.id);

  // Charger livreurs si commande en attente
  if(c.statut === 'en_attente' && !c.livreur_id) chargerLivreurs();
}

// ── Fermer le modal ────────────────────────────────────────
function fermerModal() {
  document.getElementById('modal-overlay').style.display = 'none';
  if(adminMap){ adminMap.remove(); adminMap = null; }
}

// ── Carte Leaflet ──────────────────────────────────────────
let adminMap = null;
function initAdminMap(lat, lng, cmdId) {
  const el = document.getElementById('admin-map-' + cmdId);
  if(!el) return;
  setTimeout(() => {
    if(adminMap){ adminMap.remove(); adminMap = null; }
    adminMap = L.map('admin-map-' + cmdId).setView([lat, lng], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution:'© OpenStreetMap contributors', maxZoom:19
    }).addTo(adminMap);
    const icon = L.divIcon({
      html:'<div style="width:34px;height:34px;border-radius:50%;background:#F45B1A;border:3px solid #fff;display:flex;align-items:center;justify-content:center;font-size:16px;box-shadow:0 2px 8px rgba(244,91,26,.4);">🏍️</div>',
      iconSize:[34,34], iconAnchor:[17,17], className:''
    });
    L.marker([lat,lng],{icon}).addTo(adminMap).bindPopup('Position du livreur').openPopup();
    adminMap.invalidateSize();
  }, 200);
}

// ── Charger la liste des livreurs ─────────────────────────
async function chargerLivreurs() {
  const list    = document.getElementById('livreurs-list');
  const loading = document.getElementById('livreurs-loading');
  if(!list) return;

  try {
    const res  = await fetch('?action=livreurs_dispo');
    const data = await res.json();
    if(loading) loading.style.display = 'none';

    if(!data.ok || !data.livreurs.length){
      list.innerHTML = '<div style="font-size:13px;color:var(--sd-muted);padding:12px;text-align:center;">Aucun livreur disponible</div>';
      return;
    }

    const vehIco = {Moto:'🏍️', Tricycle:'🛺', Voiture:'🚗'};

    // Trier : disponibles d'abord, puis par note
    const sorted = [...data.livreurs].sort((a,b) => {
      if(b.disponible !== a.disponible) return b.disponible - a.disponible;
      return b.note_moyenne - a.note_moyenne;
    });

    // Séparer disponibles et hors ligne
    const dispo = sorted.filter(l => l.disponible == 1);
    const hors  = sorted.filter(l => l.disponible == 0);

    let html = '';

    if(dispo.length){
      html += '<div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#1DB954;margin-bottom:6px;">En ligne · disponibles ('+dispo.length+')</div>';
      dispo.forEach(l => { html += cartelivreur(l, vehIco); });
    }

    if(hors.length){
      html += '<div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--sd-muted);margin:'+(dispo.length?'14px':'0')+'px 0 6px;">Hors ligne ('+hors.length+')</div>';
      hors.forEach(l => { html += cartelivreur(l, vehIco); });
    }

    list.innerHTML = html;

    // Clic sur une carte
    list.querySelectorAll('.lv-card').forEach(card => {
      card.addEventListener('click', () => {
        list.querySelectorAll('.lv-card').forEach(c => {
          c.style.borderColor = 'var(--sd-border)';
          c.style.background  = 'var(--sd-white)';
        });
        card.style.borderColor = 'var(--sd-orange)';
        card.style.background  = 'var(--sd-ol)';
        document.getElementById('sel-livreur-id').value = card.dataset.id;
        document.getElementById('sel-livreur-nom').textContent = '→ ' + card.dataset.nom;
        const btn = document.getElementById('btn-assign');
        btn.disabled = false;
        btn.style.opacity = '1';
      });
    });

  } catch(e) {
    if(loading) loading.style.display = 'none';
    list.innerHTML = '<div style="font-size:13px;color:var(--sd-red);padding:12px;">Erreur de chargement</div>';
  }
}

function cartelivreur(l, vehIco) {
  const on   = l.disponible == 1;
  const ico  = vehIco[l.type_vehicule] || '🚗';
  const note = parseFloat(l.note_moyenne||5).toFixed(1);
  const dotBg = on ? '#1DB954' : '#888780';
  const border = on ? '1.5px solid #C0DD97' : '1px solid var(--sd-border)';
  const bg     = on ? '#FAFFFE' : 'var(--sd-white)';
  return `
  <div class="lv-card" data-id="${l.id}" data-nom="${l.nom}"
    style="display:flex;align-items:center;gap:12px;padding:10px 12px;
           border-radius:10px;cursor:pointer;transition:all .15s;
           border:${border};background:${bg};">
    <div style="position:relative;flex-shrink:0;">
      <div style="width:38px;height:38px;border-radius:50%;background:${on?'#E1F5EE':'#F1EFE8'};
                  display:flex;align-items:center;justify-content:center;font-size:18px;">
        ${ico}
      </div>
      <div style="position:absolute;bottom:0;right:0;width:11px;height:11px;border-radius:50%;
                  background:${dotBg};border:2px solid #fff;"></div>
    </div>
    <div style="flex:1;min-width:0;">
      <div style="font-weight:700;font-size:13px;color:var(--sd-text);">${l.nom}</div>
      <div style="font-size:11px;color:var(--sd-muted);">
        ${ico} ${l.type_vehicule || '—'} &nbsp;·&nbsp;
        ⭐ ${note} &nbsp;·&nbsp;
        ${l.nb_courses} courses
      </div>
    </div>
    <div style="font-size:11px;font-weight:700;padding:3px 8px;border-radius:20px;
                background:${on?'#E8F8EE':'#F1EFE8'};
                color:${on?'#1DB954':'#888780'};flex-shrink:0;">
      ${on ? 'Disponible' : 'Hors ligne'}
    </div>
  </div>`;
}

// ── Assigner un livreur ────────────────────────────────────
async function assignerLivreur(cmdId) {
  const hiddenId = document.getElementById('sel-livreur-id');
  const msg = document.getElementById('assign-msg');
  const btn = document.getElementById('btn-assign');
  if(!hiddenId || !hiddenId.value){ alert('Sélectionnez un livreur'); return; }

  btn.disabled = true;
  btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Assignation…';

  const form = new FormData();
  form.append('action', 'assigner_livreur');
  form.append('cmd_id', cmdId);
  form.append('livreur_id', hiddenId.value);

  try {
    const res  = await fetch('', {method:'POST', body:form});
    const data = await res.json();
    msg.style.display = 'block';
    if(data.ok){
      msg.innerHTML  = '<i class="bi bi-check-circle-fill me-1" style="color:var(--sd-green);"></i>Livreur ' + data.livreur_nom + ' assigné avec succès !';
      msg.style.color = 'var(--sd-green)';
      sel.disabled   = true;
      btn.style.display = 'none';
      setTimeout(() => { fermerModal(); location.reload(); }, 2000);
    } else {
      msg.innerHTML  = '<i class="bi bi-x-circle-fill me-1"></i>' + data.error;
      msg.style.color = 'var(--sd-red)';
      btn.disabled   = false;
      btn.innerHTML  = '<i class="bi bi-check2-circle"></i>Confirmer';
    }
  } catch(e) {
    msg.style.display = 'block';
    msg.innerHTML  = '<i class="bi bi-x-circle-fill me-1"></i>Erreur réseau';
    msg.style.color = 'var(--sd-red)';
    btn.disabled   = false;
    btn.innerHTML  = '<i class="bi bi-check2-circle"></i>Confirmer';
  }
}
</script>