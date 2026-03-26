<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once '../includes/db.php';

$err       = '';
$err_field = ''; // 'id' | 'pw' | 'both'
$success   = '';

if(isset($_GET['msg'])){
    if($_GET['msg']==='deconnecte')  $success = 'Vous avez été déconnecté avec succès.';
    if($_GET['msg']==='livreur_ok')  $success = 'Candidature soumise ! Connectez-vous une fois votre dossier validé.';
    if($_GET['msg']==='pw_reset')    $success = 'Mot de passe modifié avec succès. Connectez-vous.';
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    $identifiant = trim($_POST['identifiant'] ?? '');
    $password    = $_POST['password'] ?? '';

    if(!$identifiant && !$password){
        $err       = 'Les deux champs sont vides. Renseignez votre téléphone/email et votre mot de passe.';
        $err_field = 'both';
    } elseif(!$identifiant){
        $err       = 'Le champ "Téléphone ou email" est vide. Veuillez le renseigner.';
        $err_field = 'id';
    } elseif(!$password){
        $err       = 'Le champ "Mot de passe" est vide. Veuillez le renseigner.';
        $err_field = 'pw';
    } else {
        $db = getDB();
        $s  = $db->prepare("SELECT * FROM users WHERE telephone=? OR email=? LIMIT 1");
        $s->bind_param('ss', $identifiant, $identifiant);
        $s->execute();
        $u  = $s->get_result()->fetch_assoc();
        $s->close();

        if(!$u){
            $err       = 'Aucun compte trouvé avec ce numéro ou cet email. Vérifiez votre saisie ou créez un compte.';
            $err_field = 'id';
        } elseif(!password_verify($password, $u['mot_de_passe'])){
            $err       = 'Mot de passe incorrect. Vérifiez votre saisie et réessayez.';
            $err_field = 'pw';
        } elseif($u['statut'] !== 'actif'){
            $err = 'Votre compte est suspendu. Contactez notre support : +229 97 00 00 00.';
        } else {
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['user']    = $u;
            $dest = match($u['role']){
                'admin'   => '../admin/dashboard.php',
                'livreur' => '../livreur/dashboard.php',
                default   => '../client/dashboard.php',
            };
            header("Location: $dest");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Connexion — SwiftDrop</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,700;0,900;1,400&family=Cabinet+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --or:#F45B1A;--ord:#D44A10;--orl:#FFF2EC;--orm:#FFD6C0;
  --dk:#0F0F0F;--tx:#1A1A1A;--mu:#6B6B6B;--bd:#E8E8E8;
  --bg:#FAFAF8;--wh:#fff;--gn:#1DB954;--rd:#E53935;
  --fd:'Fraunces',Georgia,serif;--fb:'Cabinet Grotesk',system-ui,sans-serif;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:var(--fb);background:var(--bg);color:var(--tx);min-height:100vh;display:flex;}
a{color:var(--or);text-decoration:none;}a:hover{color:var(--ord);}

/* Split */
.split-l{width:440px;flex-shrink:0;background:var(--dk);display:flex;flex-direction:column;justify-content:center;align-items:center;padding:48px 40px;position:relative;overflow:hidden;}
.split-l::before{content:'';position:absolute;width:500px;height:500px;border-radius:50%;background:radial-gradient(circle,rgba(244,91,26,.18) 0%,transparent 70%);top:-120px;right:-120px;pointer-events:none;}
.split-l::after{content:'';position:absolute;width:380px;height:380px;border-radius:50%;background:radial-gradient(circle,rgba(244,91,26,.10) 0%,transparent 70%);bottom:-80px;left:-80px;pointer-events:none;}
.split-r{flex:1;display:flex;flex-direction:column;}
@media(max-width:900px){.split-l{display:none;}.split-r{width:100%;}}

/* Topbar */
.topbar{height:64px;display:flex;align-items:center;justify-content:space-between;padding:0 32px;background:var(--wh);border-bottom:1px solid var(--bd);flex-shrink:0;}
.brand{font-family:var(--fd);font-weight:900;font-size:24px;color:var(--dk);text-decoration:none;}
.brand span{color:var(--or);}
.brand:hover{text-decoration:none;color:var(--dk);}

/* Center */
.center{flex:1;display:flex;align-items:center;justify-content:center;padding:32px 16px;}
.card{background:var(--wh);border-radius:22px;box-shadow:0 20px 60px rgba(0,0,0,.09);padding:44px 40px;width:100%;max-width:420px;}
@media(max-width:500px){.card{padding:28px 18px;}}

/* Buttons */
.btn-main{width:100%;display:flex;align-items:center;justify-content:center;gap:9px;padding:14px;border-radius:14px;font-family:var(--fb);font-size:15px;font-weight:700;border:none;cursor:pointer;background:var(--or);color:#fff;box-shadow:0 6px 20px rgba(244,91,26,.22);transition:all .25s;}
.btn-main:hover{background:var(--ord);transform:translateY(-1px);}
.btn-ghost{display:inline-flex;align-items:center;gap:7px;padding:9px 18px;border-radius:10px;font-size:13px;font-weight:700;border:none;cursor:pointer;background:var(--orl);color:var(--or);transition:all .2s;text-decoration:none;}
.btn-ghost:hover{background:var(--orm);}

/* Form */
.flabel{display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--tx);margin-bottom:7px;}
.flabel.req::after{content:" *";color:var(--or);}
.fgroup{margin-bottom:20px;}
.iw{position:relative;}
.iw input{width:100%;padding:13px 46px;border:2px solid var(--bd);border-radius:14px;font-size:14px;font-family:var(--fb);background:var(--wh);color:var(--tx);outline:none;transition:all .25s;}
.iw input:focus{border-color:var(--or);box-shadow:0 0 0 3px rgba(244,91,26,.10);}
.iw input.ef{border-color:var(--rd)!important;box-shadow:0 0 0 3px rgba(229,57,53,.09)!important;}
.iw input::placeholder{color:#c0c0c0;}
.iico{position:absolute;left:15px;top:50%;transform:translateY(-50%);color:var(--mu);font-size:17px;pointer-events:none;}
.tpw{position:absolute;right:13px;top:50%;transform:translateY(-50%);cursor:pointer;color:var(--mu);font-size:17px;background:none;border:none;padding:0;line-height:1;}
.ferr{display:flex;align-items:center;gap:6px;margin-top:6px;font-size:12px;color:var(--rd);font-weight:500;}
.ferr i{font-size:13px;}

/* Alerts */
.alr{padding:13px 15px;border-radius:12px;font-size:13px;font-weight:500;display:flex;align-items:flex-start;gap:9px;margin-bottom:22px;}
.alr i{font-size:16px;flex-shrink:0;margin-top:1px;}
.alr-err{background:#ffebee;color:#c62828;border:1px solid #ef9a9a;}
.alr-ok{background:#e8f5e9;color:#1b5e20;border:1px solid #a5d6a7;}

/* Divider */
.dvd{text-align:center;color:var(--mu);font-size:13px;margin:22px 0;position:relative;}
.dvd::before,.dvd::after{content:'';position:absolute;top:50%;width:42%;height:1px;background:var(--bd);}
.dvd::before{left:0;}.dvd::after{right:0;}

/* Checkbox */
.ck{display:flex;align-items:center;gap:9px;font-size:13px;color:var(--mu);cursor:pointer;margin-bottom:22px;}
.ck input{width:17px;height:17px;accent-color:var(--or);cursor:pointer;flex-shrink:0;}

/* Foot */
.foot{text-align:center;padding:18px;font-size:12px;color:var(--mu);flex-shrink:0;}
.foot a{color:var(--mu);}

/* Gauche */
.stat-box{background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);border-radius:14px;padding:16px;text-align:center;}
.lv-row{display:flex;align-items:center;gap:10px;margin-bottom:10px;}
.lv-av{width:34px;height:34px;border-radius:50%;background:var(--or);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0;}
.dot-on{width:9px;height:9px;border-radius:50%;background:var(--gn);border:2px solid rgba(255,255,255,.2);flex-shrink:0;}
.dot-so{width:9px;height:9px;border-radius:50%;background:#ff9800;border:2px solid rgba(255,255,255,.2);flex-shrink:0;}
</style>
</head>
<body>

<div class="split-r">
  <div class="topbar">
    <a href="../index.php" class="brand">Swift<span>Drop</span></a>
    <a href="register_client.php" class="btn-ghost"><i class="bi bi-person-plus"></i>Créer un compte</a>
  </div>

  <div class="center">
    <div class="card">

      <div style="text-align:center;margin-bottom:28px;">
        <div style="width:58px;height:58px;background:var(--orl);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:26px;margin:0 auto 14px;">🔑</div>
        <h1 style="font-family:var(--fd);font-size:26px;font-weight:900;margin-bottom:5px;">Connexion</h1>
        <p style="color:var(--mu);font-size:14px;">Entrez vos identifiants pour accéder à votre espace</p>
      </div>

      <?php if($err): ?>
      <div class="alr alr-err">
        <i class="bi bi-exclamation-circle-fill"></i>
        <span><?= htmlspecialchars($err) ?></span>
      </div>
      <?php endif; ?>

      <?php if($success): ?>
      <div class="alr alr-ok">
        <i class="bi bi-check-circle-fill"></i>
        <span><?= htmlspecialchars($success) ?></span>
      </div>
      <?php endif; ?>

      <form method="POST" novalidate>

        <div class="fgroup">
          <label class="flabel req">Téléphone ou email</label>
          <div class="iw">
            <i class="bi bi-person iico"></i>
            <input type="text" name="identifiant" id="f-id"
              placeholder="01 97 12 34 56 ou votre@email.com"
              value="<?= htmlspecialchars($_POST['identifiant'] ?? '') ?>"
              autocomplete="username"
              class="<?= in_array($err_field,['id','both']) ? 'ef' : '' ?>">
          </div>
          <?php if(in_array($err_field,['id','both'])): ?>
          <div class="ferr"><i class="bi bi-arrow-up-circle-fill"></i>Corrigez ce champ</div>
          <?php endif; ?>
        </div>

        <div class="fgroup" style="margin-bottom:10px;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:7px;">
            <label class="flabel req" style="margin-bottom:0;">Mot de passe</label>
            
            </a>
          </div>
          <div class="iw">
            <i class="bi bi-lock iico"></i>
            <input type="password" name="password" id="f-pw"
              placeholder="••••••••"
              autocomplete="current-password"
              class="<?= in_array($err_field,['pw','both']) ? 'ef' : '' ?>">
            <button type="button" class="tpw" id="tpw-btn">
              <i class="bi bi-eye" id="tpw-ico"></i>
            </button>
          </div>
          <?php if(in_array($err_field,['pw','both'])): ?>
          <div class="ferr"><i class="bi bi-arrow-up-circle-fill"></i>Corrigez ce champ</div>
          <?php endif; ?>
        </div>

        <label class="ck">
          <input type="checkbox" name="remember">
          Se souvenir de moi sur cet appareil
          <a href="forgot_password.php" style="font-size:12px;color:var(--or);font-weight:600;">
              <i class="bi bi-key me-1"></i>Mot de passe oublié ?
        </label>

        <button type="submit" class="btn-main">
          <i class="bi bi-box-arrow-in-right"></i>Se connecter
        </button>

      </form>

      <div class="dvd">ou</div>

      <div style="text-align:center;font-size:14px;margin-bottom:8px;">
        Pas encore de compte ? <a href="register_client.php" style="font-weight:700;">S'inscrire gratuitement</a>
      </div>
      <div style="text-align:center;font-size:13px;color:var(--mu);">
        Vous êtes livreur ? <a href="register_livreur.php" style="font-weight:700;">Postuler ici</a>
      </div>

    </div>
  </div>

  <div class="foot">
    © <?= date('Y') ?> SwiftDrop &nbsp;·&nbsp;
    <a href="../pages/cgu.php">CGU</a> &nbsp;·&nbsp;
    <a href="../pages/confidentialite.php">Confidentialité</a> &nbsp;·&nbsp;
    <a href="../pages/contact.php">Contact</a>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('tpw-btn').addEventListener('click',function(){
  const inp=document.getElementById('f-pw');
  const ico=document.getElementById('tpw-ico');
  const h=inp.type==='password';
  inp.type=h?'text':'password';
  ico.className=h?'bi bi-eye-slash':'bi bi-eye';
});
<?php if($err_field==='id'||$err_field==='both'): ?>
window.addEventListener('load',()=>document.getElementById('f-id').focus());
<?php elseif($err_field==='pw'): ?>
window.addEventListener('load',()=>document.getElementById('f-pw').focus());
<?php endif; ?>
</script>
</body>
</html>