<?php
$bp='../'; $active_page='utilisateurs';
require_once '../includes/db.php'; guard();
if(role()!=='admin'){header('Location:../index.php');exit;}
$page_title='Utilisateurs — SwiftDrop';
$u=me(); $db=getDB();

// Filtres
$filtre  = e($_GET['filtre']  ?? 'tous');
$role_f  = e($_GET['role']    ?? 'tous');
$search  = e($_GET['search']  ?? '');
$page_n  = max(1,(int)($_GET['page'] ?? 1));
$perpage = 15;
$offset  = ($page_n - 1) * $perpage;

// WHERE
$where = "u.id != {$u['id']}"; // exclure admin connecté
if($filtre === 'actif')           $where .= " AND u.statut='actif'";
elseif($filtre === 'suspendu')    $where .= " AND u.statut='suspendu'";
elseif($filtre === 'otp')         $where .= " AND u.statut='en_attente_otp'";
if($role_f !== 'tous')            $where .= " AND u.role='$role_f'";
if($search)                       $where .= " AND (u.nom LIKE '%$search%' OR u.telephone LIKE '%$search%' OR u.email LIKE '%$search%')";

// Total
$total = $db->query("SELECT COUNT(*) nb FROM users u WHERE $where")->fetch_assoc()['nb'];
$total_pages = max(1, ceil($total / $perpage));

// Liste
$users = $db->query(
    "SELECT u.*, l.validation lv_valid, l.type_vehicule, l.note_moyenne,
            (SELECT COUNT(*) FROM commandes WHERE client_id=u.id) nb_cmd_client,
            (SELECT COUNT(*) FROM commandes WHERE livreur_id=u.id AND statut='livree') nb_cmd_livreur
     FROM users u
     LEFT JOIN livreurs l ON l.user_id=u.id
     WHERE $where
     ORDER BY u.created_at DESC
     LIMIT $perpage OFFSET $offset"
)->fetch_all(MYSQLI_ASSOC);

// Stats
$stats = [
    'total'    => $db->query("SELECT COUNT(*) c FROM users WHERE role!='admin'")->fetch_assoc()['c'],
    'clients'  => $db->query("SELECT COUNT(*) c FROM users WHERE role='client'")->fetch_assoc()['c'],
    'livreurs' => $db->query("SELECT COUNT(*) c FROM users WHERE role='livreur'")->fetch_assoc()['c'],
    'suspendus'=> $db->query("SELECT COUNT(*) c FROM users WHERE statut='suspendu'")->fetch_assoc()['c'],
    'otp'      => $db->query("SELECT COUNT(*) c FROM users WHERE statut='en_attente_otp'")->fetch_assoc()['c'],
];

// Actions POST
$msg_ok = ''; $msg_err = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $uid_action = (int)($_POST['uid'] ?? 0);
    $action     = e($_POST['action'] ?? '');

    if($uid_action && $uid_action !== (int)$u['id']){
        if($action === 'suspendre'){
            $db->query("UPDATE users SET statut='suspendu' WHERE id=$uid_action");
            $msg_ok = 'Compte suspendu.';
        } elseif($action === 'activer'){
            $db->query("UPDATE users SET statut='actif' WHERE id=$uid_action");
            $msg_ok = 'Compte réactivé.';
        } elseif($action === 'supprimer'){
            $db->query("DELETE FROM users WHERE id=$uid_action");
            $msg_ok = 'Compte supprimé définitivement.';
        } elseif($action === 'reset_otp'){
            $otp    = str_pad(rand(1000,9999),4,'0',STR_PAD_LEFT);
            $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            $db->query("UPDATE users SET otp_code='$otp', otp_expires_at='$expiry', statut='en_attente_otp' WHERE id=$uid_action");
            $msg_ok = "Nouveau code OTP généré : $otp (valable 10 min)";
        }
    }
    header("Location: utilisateurs.php?filtre=$filtre&role=$role_f&search=".urlencode($search)."&page=$page_n&ok=".urlencode($msg_ok));
    exit;
}

if(isset($_GET['ok'])) $msg_ok = e($_GET['ok']);

// AJAX notif count
if(isset($_GET['action'])&&$_GET['action']==='notif_count'){
    header('Content-Type:application/json'); echo json_encode(['count'=>0]); exit;
}

$statutLabel = ['actif'=>'Actif','inactif'=>'Inactif','suspendu'=>'Suspendu','en_attente_otp'=>'OTP en attente'];
$statutBadge = ['actif'=>'b-green','inactif'=>'b-gray','suspendu'=>'b-red','en_attente_otp'=>'b-orange'];

require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<!-- Entête -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 style="font-size:24px;margin-bottom:2px;">Gestion des utilisateurs</h1>
    <p class="text-muted" style="font-size:14px;"><?= $total ?> utilisateur<?= $total>1?'s':'' ?> trouvé<?= $total>1?'s':'' ?></p>
  </div>
</div>

<!-- Alertes -->
<?php if($msg_ok): ?>
<div class="sd-alert al-success mb-4"><i class="bi bi-check-circle-fill"></i><span><?= e($msg_ok) ?></span></div>
<?php endif; ?>
<?php if($msg_err): ?>
<div class="sd-alert al-error mb-4"><i class="bi bi-exclamation-circle-fill"></i><span><?= e($msg_err) ?></span></div>
<?php endif; ?>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md"><div class="sd-stat"><div class="val"><?= $stats['total'] ?></div><div class="lbl">Total</div></div></div>
  <div class="col-6 col-md"><div class="sd-stat blue"><div class="val"><?= $stats['clients'] ?></div><div class="lbl">Clients</div></div></div>
  <div class="col-6 col-md"><div class="sd-stat green"><div class="val"><?= $stats['livreurs'] ?></div><div class="lbl">Livreurs</div></div></div>
  <div class="col-6 col-md"><div class="sd-stat" style="<?= $stats['suspendus']>0?'background:var(--sd-rl);':'' ?>">
    <div class="val" style="<?= $stats['suspendus']>0?'color:var(--sd-red);':'' ?>"><?= $stats['suspendus'] ?></div><div class="lbl">Suspendus</div></div></div>
  <div class="col-6 col-md"><div class="sd-stat" style="<?= $stats['otp']>0?'background:var(--sd-ol);':'' ?>">
    <div class="val" style="<?= $stats['otp']>0?'color:var(--sd-orange);':'' ?>"><?= $stats['otp'] ?></div><div class="lbl">OTP en attente</div></div></div>
</div>

<!-- Filtres -->
<div class="sd-card mb-4">
  <div class="sd-card-body">
    <div class="d-flex align-items-center gap-3 flex-wrap">

      <!-- Statut -->
      <div class="d-flex gap-2 flex-wrap">
        <?php foreach(['tous'=>'Tous','actif'=>'Actifs','suspendu'=>'Suspendus','otp'=>'OTP en attente'] as $k=>$v): ?>
        <a href="?filtre=<?=$k?>&role=<?=$role_f?>&search=<?=urlencode($search)?>"
           class="badge-sd <?=$filtre===$k?'b-orange':'b-gray'?>"
           style="text-decoration:none;cursor:pointer;padding:6px 14px;"><?=$v?></a>
        <?php endforeach; ?>
      </div>

      <!-- Rôle -->
      <div class="d-flex gap-2 flex-wrap">
        <?php foreach(['tous'=>'Tous rôles','client'=>'Clients','livreur'=>'Livreurs'] as $k=>$v): ?>
        <a href="?filtre=<?=$filtre?>&role=<?=$k?>&search=<?=urlencode($search)?>"
           class="badge-sd <?=$role_f===$k?'b-blue':'b-gray'?>"
           style="text-decoration:none;cursor:pointer;padding:6px 14px;"><?=$v?></a>
        <?php endforeach; ?>
      </div>

      <!-- Recherche -->
      <form method="GET" class="ms-auto d-flex gap-2" style="min-width:220px;">
        <input type="hidden" name="filtre" value="<?=e($filtre)?>">
        <input type="hidden" name="role"   value="<?=e($role_f)?>">
        <div style="position:relative;flex:1;">
          <i class="bi bi-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--sd-muted);font-size:14px;pointer-events:none;"></i>
          <input type="text" name="search" value="<?=e($search)?>"
                 placeholder="Nom, téléphone, email…"
                 class="sd-input" style="padding-left:36px;height:38px;font-size:13px;">
        </div>
        <button type="submit" class="btn-sd btn-primary-sd btn-sm-sd"><i class="bi bi-funnel"></i></button>
      </form>
    </div>
  </div>
</div>

<!-- Tableau -->
<div class="sd-card">
  <?php if(!$users): ?>
  <div class="sd-card-body text-center py-5">
    <div style="font-size:40px;margin-bottom:12px;">👥</div>
    <h3 style="font-size:18px;">Aucun utilisateur trouvé</h3>
    <p class="text-muted">Essayez un autre filtre ou terme de recherche</p>
  </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="sd-table">
      <thead>
        <tr>
          <th>Utilisateur</th>
          <th>Rôle</th>
          <th>Téléphone</th>
          <th>Activité</th>
          <th>Statut</th>
          <th>Inscription</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($users as $usr):
          $initiale = strtoupper(mb_substr($usr['nom'],0,1));
        ?>
        <tr>
          <!-- Utilisateur -->
          <td>
            <div class="d-flex align-items-center gap-3">
              <div style="width:38px;height:38px;border-radius:10px;background:<?=$usr['role']==='livreur'?'var(--sd-ol)':'var(--sd-bl)'?>;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:15px;color:<?=$usr['role']==='livreur'?'var(--sd-orange)':'var(--sd-blue)'?>;flex-shrink:0;">
                <?php if(!empty($usr['photo'])&&$usr['photo']!=='default.png'): ?>
                  <img src="../assets/img/users/<?=e($usr['photo'])?>" style="width:100%;height:100%;object-fit:cover;border-radius:10px;" alt="">
                <?php else: ?><?=$initiale?><?php endif; ?>
              </div>
              <div>
                <div style="font-weight:700;font-size:13px;"><?=e($usr['nom'])?></div>
                <div style="font-size:11px;color:var(--sd-muted);"><?=e($usr['email']??'—')?></div>
                <?php if($usr['numero_momo']): ?>
                <div style="font-size:11px;color:var(--sd-muted);"><i class="bi bi-phone" style="font-size:10px;"></i> <?=e($usr['numero_momo'])?></div>
                <?php endif; ?>
              </div>
            </div>
          </td>

          <!-- Rôle -->
          <td>
            <?php if($usr['role']==='livreur'): ?>
            <span class="badge-sd b-orange" style="font-size:10px;"><i class="bi bi-bicycle me-1"></i>Livreur</span>
            <?php if($usr['type_vehicule']): ?>
            <div style="font-size:11px;color:var(--sd-muted);margin-top:3px;">
              <?= ['Moto'=>'🏍️','Tricycle'=>'🛺','Voiture'=>'🚗'][$usr['type_vehicule']]??'' ?>
              <?=e($usr['type_vehicule'])?>
            </div>
            <?php endif; ?>
            <?php if($usr['lv_valid']): ?>
            <div style="font-size:10px;margin-top:2px;">
              <span class="badge-sd <?=$usr['lv_valid']==='valide'?'b-green':($usr['lv_valid']==='refuse'?'b-red':'b-gray')?>" style="font-size:9px;"><?=$usr['lv_valid']?></span>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <span class="badge-sd b-blue" style="font-size:10px;"><i class="bi bi-person me-1"></i>Client</span>
            <?php if($usr['type_client']&&$usr['type_client']!=='Particulier'): ?>
            <div style="font-size:11px;color:var(--sd-muted);margin-top:3px;"><?=e($usr['type_client'])?></div>
            <?php endif; ?>
            <?php endif; ?>
          </td>

          <!-- Téléphone -->
          <td>
            <div style="font-size:13px;font-weight:600;"><?=e($usr['telephone'])?></div>
            <div style="font-size:11px;color:var(--sd-muted);">
              <?= $usr['telephone_verifie'] ? '<i class="bi bi-check-circle-fill text-success"></i> Vérifié' : '<i class="bi bi-x-circle text-danger"></i> Non vérifié' ?>
            </div>
          </td>

          <!-- Activité -->
          <td style="font-size:13px;">
            <?php if($usr['role']==='livreur'): ?>
            <div><i class="bi bi-check2-circle text-success me-1"></i><?=$usr['nb_cmd_livreur']?> livraisons</div>
            <?php if($usr['note_moyenne']): ?>
            <div style="font-size:11px;color:var(--sd-muted);"><i class="bi bi-star-fill text-warning me-1"></i><?=number_format($usr['note_moyenne'],1)?>/5</div>
            <?php endif; ?>
            <?php else: ?>
            <div><i class="bi bi-box-seam me-1" style="color:var(--sd-blue);"></i><?=$usr['nb_cmd_client']?> commandes</div>
            <?php endif; ?>
          </td>

          <!-- Statut -->
          <td>
            <span class="badge-sd <?=$statutBadge[$usr['statut']]??'b-gray'?>" style="font-size:10px;">
              <?=$statutLabel[$usr['statut']]??$usr['statut']?>
            </span>
          </td>

          <!-- Inscription -->
          <td style="font-size:11px;color:var(--sd-muted);white-space:nowrap;">
            <?=date('d/m/Y',strtotime($usr['created_at']))?><br>
            <?=date('H:i',strtotime($usr['created_at']))?>
          </td>

          <!-- Actions -->
          <td>
            <div class="d-flex gap-1 flex-wrap">

              <!-- Voir profil -->
              <button type="button"
                class="btn-sd btn-ghost-sd btn-sm-sd"
                onclick="voirProfil(<?=$usr['id']?>)"
                style="padding:5px 9px;" title="Voir profil">
                <i class="bi bi-eye"></i>
              </button>

              <!-- Suspendre / Réactiver -->
              <form method="POST" style="display:inline;" onsubmit="return confirm('<?=$usr['statut']==='suspendu'?'Réactiver':'Suspendre'?> ce compte ?')">
                <input type="hidden" name="uid" value="<?=$usr['id']?>">
                <input type="hidden" name="action" value="<?=$usr['statut']==='suspendu'?'activer':'suspendre'?>">
                <button type="submit"
                  class="btn-sd btn-sm-sd <?=$usr['statut']==='suspendu'?'btn-success-sd':'btn-outline-sd'?>"
                  style="padding:5px 9px;"
                  title="<?=$usr['statut']==='suspendu'?'Réactiver':'Suspendre'?>">
                  <i class="bi <?=$usr['statut']==='suspendu'?'bi-check2-circle':'bi-pause-circle'?>"></i>
                </button>
              </form>

              <?php if($usr['statut']==='en_attente_otp'): ?>
              <!-- Renvoyer OTP -->
              <form method="POST" style="display:inline;">
                <input type="hidden" name="uid" value="<?=$usr['id']?>">
                <input type="hidden" name="action" value="reset_otp">
                <button type="submit" class="btn-sd btn-ghost-sd btn-sm-sd"
                  style="padding:5px 9px;" title="Renvoyer OTP">
                  <i class="bi bi-phone"></i>
                </button>
              </form>
              <?php endif; ?>

              <!-- Supprimer -->
              <form method="POST" style="display:inline;" onsubmit="return confirm('⚠️ Supprimer définitivement ce compte ? Cette action est irréversible.')">
                <input type="hidden" name="uid" value="<?=$usr['id']?>">
                <input type="hidden" name="action" value="supprimer">
                <button type="submit" class="btn-sd btn-danger-sd btn-sm-sd"
                  style="padding:5px 9px;" title="Supprimer">
                  <i class="bi bi-trash3"></i>
                </button>
              </form>

            </div>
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
      <a href="?filtre=<?=$filtre?>&role=<?=$role_f?>&search=<?=urlencode($search)?>&page=<?=$page_n-1?>"
         class="btn-sd btn-outline-sd btn-sm-sd"><i class="bi bi-chevron-left"></i> Précédent</a>
      <?php endif; ?>
      <?php for($p=max(1,$page_n-2);$p<=min($total_pages,$page_n+2);$p++): ?>
      <a href="?filtre=<?=$filtre?>&role=<?=$role_f?>&search=<?=urlencode($search)?>&page=<?=$p?>"
         class="btn-sd btn-sm-sd <?=$p===$page_n?'btn-primary-sd':'btn-outline-sd'?>"
         style="min-width:36px;"><?=$p?></a>
      <?php endfor; ?>
      <?php if($page_n<$total_pages): ?>
      <a href="?filtre=<?=$filtre?>&role=<?=$role_f?>&search=<?=urlencode($search)?>&page=<?=$page_n+1?>"
         class="btn-sd btn-outline-sd btn-sm-sd">Suivant <i class="bi bi-chevron-right"></i></a>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<!-- Modal profil utilisateur -->
<div id="modal-user" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;align-items:center;justify-content:center;padding:20px;">
  <div style="background:var(--sd-white);border-radius:20px;max-width:480px;width:100%;max-height:85vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.2);">
    <div style="padding:20px 24px;border-bottom:1px solid var(--sd-border);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="font-size:16px;margin:0;font-weight:700;">Profil utilisateur</h3>
      <button onclick="fermerModal()" style="background:none;border:none;cursor:pointer;font-size:20px;color:var(--sd-muted);"><i class="bi bi-x-lg"></i></button>
    </div>
    <div id="modal-user-body" style="padding:24px;"></div>
  </div>
</div>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php'; ?>

<script>
const usersData = <?= json_encode(array_map(fn($usr) => [
  'id'                => $usr['id'],
  'nom'               => $usr['nom'],
  'email'             => $usr['email'] ?? '—',
  'telephone'         => $usr['telephone'],
  'role'              => $usr['role'],
  'type_client'       => $usr['type_client'] ?? '',
  'type_vehicule'     => $usr['type_vehicule'] ?? '',
  'numero_momo'       => $usr['numero_momo'] ?? '—',
  'statut'            => $usr['statut'],
  'tel_verifie'       => (bool)$usr['telephone_verifie'],
  'lv_valid'          => $usr['lv_valid'] ?? '',
  'note'              => $usr['note_moyenne'] ? number_format($usr['note_moyenne'],1) : '—',
  'nb_cmd_client'     => $usr['nb_cmd_client'],
  'nb_cmd_livreur'    => $usr['nb_cmd_livreur'],
  'created_at'        => date('d/m/Y à H:i', strtotime($usr['created_at'])),
], $users)) ?>;

function voirProfil(id){
  const u = usersData.find(x => x.id == id);
  if(!u) return;
  const verifBadge = u.tel_verifie
    ? '<span style="color:#1DB954;font-size:11px;"><i class="bi bi-check-circle-fill"></i> Vérifié</span>'
    : '<span style="color:#E53935;font-size:11px;"><i class="bi bi-x-circle"></i> Non vérifié</span>';
  document.getElementById('modal-user-body').innerHTML = `
    <div style="text-align:center;margin-bottom:20px;">
      <div style="width:60px;height:60px;border-radius:16px;background:${u.role==='livreur'?'var(--sd-ol)':'var(--sd-bl)'};display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:700;color:${u.role==='livreur'?'var(--sd-orange)':'var(--sd-blue)'};margin:0 auto 10px;">${u.nom.charAt(0).toUpperCase()}</div>
      <div style="font-size:18px;font-weight:700;">${u.nom}</div>
      <div style="font-size:12px;color:var(--sd-muted);">${u.role.charAt(0).toUpperCase()+u.role.slice(1)} · Inscrit le ${u.created_at}</div>
    </div>
    <div style="background:var(--sd-bg);border-radius:12px;padding:16px;display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
      <div><div style="font-size:10px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:3px;">Téléphone</div><div style="font-size:13px;font-weight:600;">${u.telephone}</div><div>${verifBadge}</div></div>
      <div><div style="font-size:10px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:3px;">Email</div><div style="font-size:13px;">${u.email}</div></div>
      <div><div style="font-size:10px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:3px;">Mobile Money</div><div style="font-size:13px;">${u.numero_momo}</div></div>
      <div><div style="font-size:10px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:3px;">Statut</div><div style="font-size:13px;font-weight:600;">${u.statut}</div></div>
    </div>
    ${u.role==='livreur' ? `
    <div style="background:var(--sd-ol);border-radius:12px;padding:14px;display:grid;grid-template-columns:1fr 1fr;gap:10px;">
      <div><div style="font-size:10px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:3px;">Véhicule</div><div style="font-size:13px;font-weight:600;">${u.type_vehicule||'—'}</div></div>
      <div><div style="font-size:10px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:3px;">Dossier</div><div style="font-size:13px;font-weight:600;">${u.lv_valid||'—'}</div></div>
      <div><div style="font-size:10px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:3px;">Livraisons</div><div style="font-size:18px;font-weight:900;color:var(--sd-orange);">${u.nb_cmd_livreur}</div></div>
      <div><div style="font-size:10px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:3px;">Note</div><div style="font-size:18px;font-weight:900;color:var(--sd-orange);">${u.note}★</div></div>
    </div>` : `
    <div style="background:var(--sd-bl);border-radius:12px;padding:14px;display:flex;align-items:center;gap:16px;">
      <div><div style="font-size:10px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:3px;">Profil</div><div style="font-size:13px;font-weight:600;">${u.type_client||'Particulier'}</div></div>
      <div><div style="font-size:10px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:3px;">Commandes</div><div style="font-size:18px;font-weight:900;color:var(--sd-blue);">${u.nb_cmd_client}</div></div>
    </div>`}
  `;
  document.getElementById('modal-user').style.display='flex';
}

function fermerModal(){
  document.getElementById('modal-user').style.display='none';
}

document.getElementById('modal-user').addEventListener('click',function(e){
  if(e.target===this) fermerModal();
});
document.addEventListener('keydown',e=>{if(e.key==='Escape')fermerModal();});
</script>