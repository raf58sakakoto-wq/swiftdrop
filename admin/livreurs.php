<?php
$bp='../'; $active_page='livreurs';
require_once '../includes/db.php'; guard();
if(role()!=='admin'){header('Location: ../index.php');exit;}
$u=me(); $page_title='Gestion livreurs — SwiftDrop';
$filtre=e($_GET['filtre']??'en_attente');
$db=getDB();
$where="l.validation='$filtre'";
$livreurs=$db->query("SELECT u.*,l.* FROM users u JOIN livreurs l ON l.user_id=u.id WHERE $where ORDER BY l.created_at DESC")->fetch_all(MYSQLI_ASSOC);

if(isset($_POST['action'])){
  $lid=(int)$_POST['livreur_id']; $action=e($_POST['action']);
  if($action==='valider') $db->query("UPDATE livreurs SET validation='valide' WHERE user_id=$lid");
  elseif($action==='refuser') $db->query("UPDATE livreurs SET validation='refuse' WHERE user_id=$lid");
  header('Location: livreurs.php?filtre='.$filtre);exit;
}
require_once '../includes/header.php'; require_once '../includes/layout_open.php';
?>
<div class="page-wrap"><div class="page-main">

  <h1 style="font-size:24px;margin-bottom:20px;">Gestion des livreurs</h1>
  <!-- Filtres -->
  <div class="d-flex gap-2 mb-4 flex-wrap">
    <?php foreach(['en_attente'=>'En attente','valide'=>'Validés','refuse'=>'Refusés'] as $k=>$v):?>
    <a href="?filtre=<?=$k?>" class="badge-sd <?=$filtre===$k?'b-orange':'b-gray'?>" style="text-decoration:none;cursor:pointer;padding:8px 16px;"><?=$v?></a>
    <?php endforeach;?>
  </div>

  <?php if(!$livreurs):?>
  <div class="sd-card sd-card-body text-center py-5">
    <div style="font-size:40px;margin-bottom:12px;">✅</div>
    <h3>Aucun dossier "<?=$filtre?>"</h3>
  </div>
  <?php else: foreach($livreurs as $lv):?>
  <div class="sd-card mb-4">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <div class="d-flex align-items-center gap-3">
        <div class="lav" style="width:52px;height:52px;">
          <?php if(!empty($lv['photo'])&&$lv['photo']!=='default.png'):?><img src="../assets/img/users/<?=e($lv['photo'])?>" alt=""><?php else:?><?=strtoupper(substr($lv['nom'],0,1))?><?php endif;?>
        </div>
        <div style="flex:1;">
          <div style="font-weight:700;font-size:16px;"><?=e($lv['nom'])?></div>
          <div style="font-size:13px;color:var(--sd-muted);"><i class="bi bi-telephone me-1"></i><?=e($lv['telephone'])?><?php if($lv['email']):?> · <?=e($lv['email'])?><?php endif;?></div>
          <div style="font-size:12px;color:var(--sd-muted);margin-top:2px;">Inscrit le <?=date('d/m/Y',strtotime($lv['created_at']))?></div>
        </div>
        <span class="badge-sd <?=$lv['validation']==='valide'?'b-green':($lv['validation']==='refuse'?'b-red':'b-gray')?>"><?=$lv['validation']?></span>
      </div>
    </div>
    <div class="sd-card-body">
      <div class="row g-3 mb-3">
        <!-- NPI -->
        <div class="col-md-4">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">NPI</div>
          <div style="font-family:var(--fd);font-size:16px;font-weight:700;"><?=e($lv['npi']??'—')?></div>
        </div>
        <!-- Plaque -->
        <div class="col-md-4">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">N° Plaque</div>
          <div style="font-family:var(--fd);font-size:16px;font-weight:700;"><?=e($lv['numero_plaque']??'—')?></div>
        </div>
        <!-- Type véhicule -->
        <div class="col-md-4">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">Type de véhicule</div>
          <?php $vehIco=['Moto'=>'🏍️','Tricycle'=>'🛺','Voiture'=>'🚗'];$tv=$lv['type_vehicule']??'—';?>
          <div style="font-size:20px;"><?=$vehIco[$tv]??''?> <span style="font-size:14px;font-weight:700;"><?=e($tv)?></span></div>
        </div>
        <!-- MoMo -->
        <div class="col-md-4">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">Mobile Money</div>
          <div style="font-size:14px;font-weight:600;"><?=e($lv['numero_momo']??'—')?></div>
        </div>
        <!-- Quartier -->
        <div class="col-md-4">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">Quartier</div>
          <div style="font-size:14px;font-weight:600;"><?=e($lv['quartier']??'—')?></div>
        </div>
        <!-- Expiration CIP -->
        <div class="col-md-4">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">Expiration CIP</div>
          <?php $exp=$lv['cip_expiration']??null; $expire=($exp&&strtotime($exp)<strtotime('today')); ?>
          <div style="font-size:14px;font-weight:700;color:<?=$expire?'var(--sd-red)':'var(--sd-green)'?>;">
            <?=$exp?date('d/m/Y',strtotime($exp)):'—'?>
            <?php if($exp):?><span style="font-size:11px;"> <?=$expire?'⚠️ EXPIRÉE':'✓ Valide'?></span><?php endif;?>
          </div>
        </div>
      </div>

      <!-- Documents -->
      <div class="row g-3 mb-4">
        <!-- CIP -->
        <div class="col-md-4">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">CIP (carte d'identité)</div>
          <?php if(!empty($lv['cip_photo'])):?>
          <a href="../assets/img/cip/<?=e($lv['cip_photo'])?>" target="_blank">
            <div style="background:var(--sd-ol);border:2px solid var(--sd-om);border-radius:12px;padding:14px;text-align:center;cursor:pointer;transition:all .2s;" onmouseover="this.style.borderColor='var(--sd-orange)'" onmouseout="this.style.borderColor='var(--sd-om)'">
              <div style="font-size:28px;">🪪</div>
              <div style="font-size:12px;color:var(--sd-orange);font-weight:600;margin-top:4px;">Voir le document</div>
            </div>
          </a>
          <?php else:?><div class="infobox" style="padding:10px;"><i class="bi bi-x-circle text-muted me-1"></i>Non fourni</div><?php endif;?>
        </div>

        <!-- Permis -->
        <div class="col-md-4">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">Permis de conduire</div>
          <?php if(!empty($lv['permis_photo'])):?>
          <a href="../assets/img/permis/<?=e($lv['permis_photo'])?>" target="_blank">
            <div style="background:var(--sd-gl);border:2px solid #a5d6a7;border-radius:12px;padding:14px;text-align:center;cursor:pointer;transition:all .2s;" onmouseover="this.style.borderColor='var(--sd-green)'" onmouseout="this.style.borderColor='#a5d6a7'">
              <div style="font-size:28px;">🚗</div>
              <div style="font-size:12px;color:var(--sd-green);font-weight:600;margin-top:4px;">Voir le document</div>
            </div>
          </a>
          <?php else:?><div class="sd-alert al-error" style="padding:10px;margin:0;"><i class="bi bi-x-circle me-1"></i>Non fourni</div><?php endif;?>
        </div>

        <!-- Vérification -->
        <div class="col-md-4">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:6px;">Checklist</div>
          <div style="font-size:13px;">
            <div class="mb-1"><?=!empty($lv['npi'])?'<i class="bi bi-check-circle-fill text-success me-1"></i>':'<i class="bi bi-x-circle text-danger me-1"></i>'?>NPI saisi</div>
            <div class="mb-1"><?=!empty($lv['numero_plaque'])?'<i class="bi bi-check-circle-fill text-success me-1"></i>':'<i class="bi bi-x-circle text-danger me-1"></i>'?>Numéro de plaque</div>
            <div class="mb-1"><?=!empty($lv['type_vehicule'])?' <i class="bi bi-check-circle-fill text-success me-1"></i>':'<i class="bi bi-x-circle text-danger me-1"></i>'?>Type de véhicule</div>
            <div class="mb-1"><?=!empty($lv['cip_photo'])?'<i class="bi bi-check-circle-fill text-success me-1"></i>':'<i class="bi bi-x-circle text-danger me-1"></i>'?>CIP fournie</div>
            <?php $exp2=$lv['cip_expiration']??null;$ok_exp=($exp2&&strtotime($exp2)>=strtotime('today'));?>
            <div class="mb-1"><?=$ok_exp?'<i class="bi bi-check-circle-fill text-success me-1"></i>':'<i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>'?>Date expiration CIP</div>
            <div class="mb-1"><?=!empty($lv['quartier'])?'<i class="bi bi-check-circle-fill text-success me-1"></i>':'<i class="bi bi-x-circle text-danger me-1"></i>'?>Quartier renseigné</div>
            <div class="mb-1"><?=!empty($lv['permis_photo'])?'<i class="bi bi-check-circle-fill text-success me-1"></i>':'<i class="bi bi-x-circle text-danger me-1"></i>'?>Permis fourni</div>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <?php if($lv['validation']==='en_attente'):?>
      <form method="POST" class="d-flex gap-2">
        <input type="hidden" name="livreur_id" value="<?=$lv['user_id']?>">
        <button type="submit" name="action" value="valider" class="btn-sd btn-success-sd" style="flex:1;"><i class="bi bi-check2-circle"></i>Valider le dossier</button>
        <button type="submit" name="action" value="refuser" class="btn-sd btn-danger-sd" style="flex:1;" onclick="return confirm('Refuser ce livreur ?')"><i class="bi bi-x-circle"></i>Refuser</button>
      </form>
      <?php elseif($lv['validation']==='valide'):?>
      <form method="POST">
        <input type="hidden" name="livreur_id" value="<?=$lv['user_id']?>">
        <button type="submit" name="action" value="refuser" class="btn-sd btn-danger-sd btn-sm-sd" onclick="return confirm('Suspendre ce livreur ?')"><i class="bi bi-pause-circle"></i>Suspendre</button>
      </form>
      <?php endif;?>
    </div>
  </div>
  <?php endforeach;endif;?>
</main>
</div>
</div>
<?php require_once '../includes/layout_close.php';
require_once '../includes/footer.php';?>
</div>
