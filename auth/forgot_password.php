<?php
$bp='../'; require_once '../includes/db.php';
$page_title='Mot de passe oublié — SwiftDrop';
$err='';$ok='';$step=1;
if($_POST['step']??0==1){
  $tel=e($_POST['telephone']??'');
  if(!$tel){$err='Saisissez votre numéro.';}
  else{$db=getDB();$s=$db->prepare("SELECT id FROM users WHERE telephone=? LIMIT 1");$s->bind_param('s',$tel);$s->execute();$u=$s->get_result()->fetch_assoc();$s->close();
    if(!$u){$err='Aucun compte pour ce numéro.';}
    else{$code=str_pad(rand(1000,9999),4,'0',STR_PAD_LEFT);$_SESSION['rcode']=$code;$_SESSION['rphone']=$tel;$_SESSION['ruid']=$u['id'];$ok="Code envoyé (démo: <b>$code</b>)";$step=2;}}
}
if(($_POST['step']??0)==2){
  $sai=implode('',[$_POST['c1']??'',$_POST['c2']??'',$_POST['c3']??'',$_POST['c4']??'']);
  if($sai===($_SESSION['rcode']??'')){$step=3;$ok='Code correct ! Choisissez un nouveau mot de passe.';}
  else{$err='Code incorrect.';$step=2;}
}
if(($_POST['step']??0)==3){
  $p1=$_POST['np']??'';$p2=$_POST['np2']??'';
  if(strlen($p1)<8){$err='Min. 8 caractères.';$step=3;}
  elseif($p1!==$p2){$err='Mots de passe différents.';$step=3;}
  elseif(!isset($_SESSION['ruid'])){$err='Session expirée.';$step=1;}
  else{$h=password_hash($p1,PASSWORD_BCRYPT);$db=getDB();$s=$db->prepare("UPDATE users SET mot_de_passe=? WHERE id=?");$s->bind_param('si',$h,$_SESSION['ruid']);$s->execute();$s->close();unset($_SESSION['rcode'],$_SESSION['rphone'],$_SESSION['ruid']);header('Location: login.php?msg=pw_reset');exit;}
}
require_once '../includes/header.php';
?>
<div class="auth-layout">
<div class="auth-topbar"><a href="../index.php" class="sd-brand">Swift<span>Drop</span></a><a href="login.php" class="btn-sd btn-ghost-sd btn-sm-sd"><i class="bi bi-arrow-left me-1"></i>Retour</a></div>
<div class="auth-center"><div class="auth-card">
  <div class="text-center mb-4">
    <div style="font-size:44px;margin-bottom:8px;">🔐</div>
    <h1 style="font-size:24px;margin-bottom:4px;">Mot de passe oublié</h1>
    <p class="text-muted" style="font-size:13px;">Réinitialisation par SMS</p>
  </div>
  <?php if($err):?><div class="sd-alert al-error"><i class="bi bi-exclamation-circle"></i><?=$err?></div><?php endif;?>
  <?php if($ok):?><div class="sd-alert al-success"><i class="bi bi-check-circle"></i><?=$ok?></div><?php endif;?>

  <?php if($step==1):?>
  <form method="POST"><input type="hidden" name="step" value="1">
    <div class="fgroup"><label class="sd-label req">Téléphone</label><div class="iw"><i class="bi bi-telephone-fill iico"></i><input type="tel" name="telephone" class="sd-input" placeholder="97 12 34 56" data-tel required></div></div>
    <button type="submit" class="btn-sd btn-primary-sd btn-block"><i class="bi bi-send"></i>Envoyer le code SMS</button>
  </form>
  <?php elseif($step==2):?>
  <form method="POST"><input type="hidden" name="step" value="2">
    <p class="text-muted mb-1" style="font-size:13px;">Code envoyé au <b><?=e($_SESSION['rphone']??'')?></b></p>
    <div class="otp-row"><input type="text" name="c1" class="otp-d" maxlength="1" autofocus><input type="text" name="c2" class="otp-d" maxlength="1"><input type="text" name="c3" class="otp-d" maxlength="1"><input type="text" name="c4" class="otp-d" maxlength="1"></div>
    <button type="submit" class="btn-sd btn-primary-sd btn-block"><i class="bi bi-check2-circle"></i>Vérifier</button>
  </form>
  <?php elseif($step==3):?>
  <form method="POST"><input type="hidden" name="step" value="3">
    <div class="fgroup"><label class="sd-label req">Nouveau mot de passe</label><div class="iw"><i class="bi bi-lock-fill iico"></i><input type="password" name="np" class="sd-input" placeholder="Min. 8 caractères" required><button type="button" class="tpw"><i class="bi bi-eye"></i></button></div></div>
    <div class="fgroup"><label class="sd-label req">Confirmer</label><div class="iw"><i class="bi bi-lock iico"></i><input type="password" name="np2" class="sd-input" placeholder="Répétez" required></div></div>
    <button type="submit" class="btn-sd btn-success-sd btn-block"><i class="bi bi-shield-check"></i>Enregistrer</button>
  </form>
  <?php endif;?>
  <div class="text-center mt-3"><a href="login.php" style="font-size:13px;">Retour à la connexion</a></div>
</div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/swiftdrop.js"></script>
</body></html>
