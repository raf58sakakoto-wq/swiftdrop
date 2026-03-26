<?php $bp='../'; $active_page='profil';
require_once '../includes/db.php'; guard();
if(role()!=='livreur'){header('Location: ../client/dashboard.php');exit;}
$u=me(); $page_title='Mon profil livreur — SwiftDrop'; $ok=''; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $nom=e($_POST['nom']??'');$email=e($_POST['email']??'');$momo=e($_POST['numero_momo']??'');
  $photo=uploadFile('photo','../assets/img/users/','livreur')??$u['photo'];
  $db=getDB();$s=$db->prepare("UPDATE users SET nom=?,email=?,numero_momo=?,photo=? WHERE id=?");
  $s->bind_param('ssssi',$nom,$email,$momo,$photo,$u['id']);
  if($s->execute()){$_SESSION['user']=array_merge($u,['nom'=>$nom,'email'=>$email,'numero_momo'=>$momo,'photo'=>$photo]);$ok='Profil mis à jour.';}
  $s->close();$u=me();
}
require_once '../includes/header.php'; require_once '../includes/layout_open.php';
?>
<div class="page-wrap"><div class="page-main"><div class="container py-4" style="max-width:600px;">
  <h1 style="font-size:24px;margin-bottom:20px;">Mon profil</h1>
  <?php if($ok):?><div class="sd-alert al-success"><i class="bi bi-check-circle"></i><?=e($ok)?></div><?php endif;?>
  <form method="POST" enctype="multipart/form-data">
    <div class="sd-card sd-card-body mb-4">
      <div class="upzone mb-4" data-upzone="photo_in" data-preview="#ava"><div class="avatar-up" id="ava"><?php if(!empty($u['photo'])&&$u['photo']!=='default.png'):?><img src="../assets/img/users/<?=e($u['photo'])?>" alt=""><?php else:?><i class="bi bi-person"></i><?php endif;?></div><strong>Changer la photo</strong><input type="file" id="photo_in" name="photo" accept="image/*" class="d-none"></div>
      <div class="row g-3">
        <div class="col-12"><label class="sd-label req">Nom</label><div class="iw"><i class="bi bi-person-fill iico"></i><input type="text" name="nom" class="sd-input" value="<?=e($u['nom'])?>" required></div></div>
        <div class="col-md-6"><label class="sd-label">Email</label><div class="iw"><i class="bi bi-envelope-fill iico"></i><input type="email" name="email" class="sd-input" value="<?=e($u['email']??'')?>"></div></div>
        <div class="col-md-6"><label class="sd-label">Mobile Money</label><div class="iw"><i class="bi bi-phone-fill iico"></i><input type="tel" name="numero_momo" class="sd-input" data-tel value="<?=e($u['numero_momo']??'')?>"></div></div>
      </div>
    </div>
    <button type="submit" class="btn-sd btn-primary-sd btn-block"><i class="bi bi-floppy2"></i>Enregistrer</button>
  </form>
</div></div>
<?php require_once '../includes/layout_close.php';
require_once '../includes/footer.php';?>
</div>
