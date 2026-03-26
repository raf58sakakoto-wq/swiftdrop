<?php
$bp='../'; require_once '../includes/db.php';
$page_title='Inscription — SwiftDrop'; $err='';
$old = $_POST;
if($_SERVER['REQUEST_METHOD']==='POST'){
  $nom=e($_POST['nom']??'');$tel=e($_POST['telephone']??'');$email=e($_POST['email']??'');
  $pw=$_POST['pw']??'';$pw2=$_POST['pw2']??'';$type=e($_POST['type_client']??'Particulier');
  $types_valides=['Particulier','Commerçant','Artisan','Pharmaceutique','Restaurateur','Autre'];
  if(!in_array($type,$types_valides)) $type='Autre';
  $momo=e($_POST['numero_momo']??'');
  $tel_clean=preg_replace('/\s+/','',$tel);
  if(!$nom||!$tel||!$pw){$err='Champs obligatoires manquants.';}
  elseif(!preg_match('/^01\d{8}$/',$tel_clean)){$err='Numéro de téléphone invalide — doit commencer par 01 et contenir 10 chiffres. Exemple : 0197123456.';}
  elseif(strlen($pw)<8){$err='Mot de passe : minimum 8 caractères.';}
  elseif($pw!==$pw2){$err='Les mots de passe ne correspondent pas.';}
  elseif(empty($_POST['cgu'])){$err='Acceptez les conditions d\'utilisation.';}
  else{
    $db=getDB();$c=$db->prepare("SELECT id FROM users WHERE telephone=? LIMIT 1");
    $c->bind_param('s',$tel);$c->execute();
    if($c->get_result()->fetch_assoc()){$err='Ce numéro est déjà utilisé.';}
    else{
      $hash=password_hash($pw,PASSWORD_BCRYPT);
      $photo=uploadFile('photo','../assets/img/users/','user') ?? 'default.png';
      $s=$db->prepare("INSERT INTO users(nom,email,telephone,mot_de_passe,role,type_client,numero_momo,photo)VALUES(?,?,?,?,'client',?,?,?)");
      $s->bind_param('sssssss',$nom,$email,$tel_clean,$hash,$type,$momo,$photo);
      if($s->execute()){
        $uid = $db->insert_id;
        // Générer OTP 4 chiffres
        $otp    = str_pad(rand(1000,9999),4,'0',STR_PAD_LEFT);
        $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        $db->query("UPDATE users SET otp_code='$otp', otp_expires_at='$expiry' WHERE id=$uid");
        // Stocker en session pour la page OTP
        $_SESSION['pending_user_id']   = $uid;
        $_SESSION['pending_telephone'] = $tel_clean;
        $_SESSION['pending_role']      = 'client';
        $_SESSION['demo_otp']          = $otp; // MODE DEMO — affichage à l'écran
        header('Location: verify_otp.php');
        exit;
      }
      else{$err='Erreur serveur. Réessayez.';}
    }
    $c->close();
  }
}
require_once '../includes/header.php';
?>
<div class="auth-layout">
<div class="auth-topbar">
  <a href="../index.php" class="sd-brand">Swift<span>Drop</span></a>
  <a href="login.php" style="font-size:13px;font-weight:600;color:var(--sd-muted);">Déjà inscrit ? <span class="text-orange">Se connecter</span></a>
</div>
<div class="auth-center" style="align-items:flex-start;padding-top:24px;">
<div class="auth-card" style="max-width:500px;">
  <div class="sd-steps mb-4">
    <div class="step-dot active">1</div><div class="step-line"></div>
    <div class="step-dot">2</div><div class="step-line"></div>
    <div class="step-dot">3</div>
  </div>
  <div class="text-center mb-4">
    <h1 style="font-size:24px;margin-bottom:4px;">Créer mon compte</h1>
    <p class="text-muted" style="font-size:13px;">Gratuit · Livrez en 3 minutes</p>
  </div>
  <?php if($err):?><div class="sd-alert al-error"><i class="bi bi-exclamation-circle"></i><?=e($err)?></div><?php endif;?>
  <form method="POST" enctype="multipart/form-data">
    <!-- Photo -->
    <div class="upzone mb-4" data-upzone="photo_inp" data-preview="#ava">
      <div class="avatar-up" id="ava"><i class="bi bi-person"></i></div>
      <strong>Ajouter une photo</strong> <span style="font-size:12px;color:var(--sd-muted);">(optionnel)</span>
      <input type="file" id="photo_inp" name="photo" accept="image/*" class="d-none">
    </div>
    <div class="row g-3">
      <div class="col-12"><label class="sd-label req">Nom complet</label><div class="iw"><i class="bi bi-person-fill iico"></i><input type="text" name="nom" class="sd-input" placeholder="Mariam Diallo" value="<?=e($_POST['nom']??'')?>" required></div></div>
      <div class="col-12"><label class="sd-label req">Téléphone</label><div class="iw"><i class="bi bi-telephone-fill iico"></i><input type="tel" name="telephone" class="sd-input" placeholder="01 97 12 34 56" data-tel value="<?=e($_POST['telephone']??'')?>" required></div></div>
      <div class="col-12"><label class="sd-label">Email <small class="text-muted fw-normal">(optionnel)</small></label><div class="iw"><i class="bi bi-envelope-fill iico"></i><input type="email" name="email" class="sd-input" placeholder="votre@email.com" value="<?=e($_POST['email']??'')?>"></div></div>
      <div class="col-md-6"><label class="sd-label req">Mot de passe</label><div class="iw"><i class="bi bi-lock-fill iico"></i><input type="password" name="pw" class="sd-input" placeholder="Min. 8 caractères" required><button type="button" class="tpw"><i class="bi bi-eye"></i></button></div></div>
      <div class="col-md-6"><label class="sd-label req">Confirmer</label><div class="iw"><i class="bi bi-lock iico"></i><input type="password" name="pw2" class="sd-input" placeholder="Répétez" required></div></div>
      <div class="col-12"><label class="sd-label">Je suis</label><div class="iw"><i class="bi bi-briefcase-fill iico"></i><select name="type_client" class="sd-input">
                              <option value="" disabled>— Sélectionnez votre profil —</option>
                              <option value="Particulier" <?=($old['type_client']??'')==='Particulier'?'selected':''?>>👤 Particulier</option>
                              <option value="Commerçant" <?=($old['type_client']??'')==='Commerçant'?'selected':''?>>🏪 Commerçant</option>
                              <option value="Artisan" <?=($old['type_client']??'')==='Artisan'?'selected':''?>>🔨 Artisan</option>
                              <option value="Pharmaceutique" <?=($old['type_client']??'')==='Pharmaceutique'?'selected':''?>>💊 Pharmaceutique (pharmacie)</option>
                              <option value="Restaurateur" <?=($old['type_client']??'')==='Restaurateur'?'selected':''?>>🍽️ Restaurateur</option>
                              <option value="Autre" <?=($old['type_client']??'')==='Autre'?'selected':''?>>📦 Autre</option>
                            </select></div></div>
      <div class="col-12"><label class="sd-label">Numéro Mobile Money <small class="text-muted fw-normal">(pour remboursements)</small></label><div class="iw"><i class="bi bi-phone-fill iico"></i><input type="tel" name="numero_momo" class="sd-input" placeholder="01 97 12 34 56" data-tel value="<?=e($_POST['numero_momo']??'')?>"></div></div>
    </div>
    <div class="infobox mt-3"><i class="bi bi-shield-check text-orange me-2"></i><strong>Escrow :</strong> votre argent est bloqué jusqu'à livraison confirmée.</div>
    <label class="d-flex align-items-start gap-2 mt-3 mb-3" style="font-size:13px;color:var(--sd-muted);cursor:pointer;"><input type="checkbox" name="cgu" value="1" style="accent-color:var(--sd-orange);width:16px;height:16px;margin-top:2px;" required><span>J'accepte les <a href="../pages/cgu.php" target="_blank">CGU</a> et la <a href="../pages/confidentialite.php" target="_blank">politique de confidentialité</a></span></label>
    <button type="submit" class="btn-sd btn-primary-sd btn-block"><i class="bi bi-rocket-takeoff"></i>S'inscrire gratuitement</button>
  </form>
  <div class="text-center mt-3" style="font-size:13px;color:var(--sd-muted);">Déjà un compte ? <a href="login.php" style="font-weight:700;">Se connecter</a></div>
  <div class="text-center mt-3" style="font-size:13px;color:var(--sd-muted);">Devenir livreur ? <a href="register_livreur.php" style="font-weight:700;">Postuler</a></div>
</div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/swiftdrop.js"></script>
</body></html>