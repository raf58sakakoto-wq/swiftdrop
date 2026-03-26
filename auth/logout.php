<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once '../includes/db.php';

// Récupérer le nom avant de détruire la session
$nom  = $_SESSION['user']['nom']  ?? '';
$role = $_SESSION['user']['role'] ?? 'client';

// Déconnexion effective
$_SESSION = [];
if(ini_get('session.use_cookies')){
    $p = session_get_cookie_params();
    setcookie(session_name(),'',time()-42000,
        $p['path'],$p['domain'],$p['secure'],$p['httponly']);
}
session_destroy();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Déconnexion — SwiftDrop</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,700;0,900&family=Cabinet+Grotesk:wght@400;500;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --or:#F45B1A;--ord:#D44A10;--orl:#FFF2EC;--orm:#FFD6C0;
  --dk:#0F0F0F;--tx:#1A1A1A;--mu:#6B6B6B;--bd:#E8E8E8;
  --bg:#FAFAF8;--wh:#fff;
  --fd:'Fraunces',Georgia,serif;--fb:'Cabinet Grotesk',system-ui,sans-serif;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:var(--fb);background:var(--bg);color:var(--tx);min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px 16px;}
a{color:var(--or);text-decoration:none;}
a:hover{color:var(--ord);}

.card{background:var(--wh);border-radius:24px;box-shadow:0 16px 56px rgba(0,0,0,.09);padding:48px 40px;width:100%;max-width:420px;text-align:center;}
@media(max-width:480px){.card{padding:32px 20px;}}

.icon-circle{width:72px;height:72px;border-radius:50%;background:var(--orl);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:30px;color:var(--or);}

.brand{font-family:var(--fd);font-weight:900;font-size:22px;color:var(--dk);display:block;margin-bottom:32px;text-decoration:none;}
.brand span{color:var(--or);}

h1{font-family:var(--fd);font-size:26px;font-weight:900;margin-bottom:8px;}
.sub{font-size:15px;color:var(--mu);margin-bottom:32px;line-height:1.6;}

.btn-main{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:14px;border-radius:14px;font-family:var(--fb);font-size:15px;font-weight:700;border:none;cursor:pointer;background:var(--or);color:#fff;box-shadow:0 6px 20px rgba(244,91,26,.22);transition:all .25s;text-decoration:none;margin-bottom:12px;}
.btn-main:hover{background:var(--ord);color:#fff;transform:translateY(-1px);}
.btn-ghost{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:13px;border-radius:14px;font-family:var(--fb);font-size:14px;font-weight:700;border:2px solid var(--bd);cursor:pointer;background:transparent;color:var(--mu);transition:all .25s;text-decoration:none;}
.btn-ghost:hover{border-color:var(--or);color:var(--or);background:var(--orl);}

.divider{height:1px;background:var(--bd);margin:24px 0;}

.links{display:flex;justify-content:center;gap:20px;font-size:13px;color:var(--mu);}
.links a{color:var(--mu);}
.links a:hover{color:var(--or);}

/* Barre de progression redirection */
.progress-bar-wrap{width:100%;height:3px;background:var(--bd);border-radius:2px;margin-top:20px;overflow:hidden;}
.progress-bar-fill{height:100%;width:0%;background:var(--or);border-radius:2px;transition:width linear;}

.role-badge{display:inline-flex;align-items:center;gap:6px;background:var(--orl);color:var(--or);border-radius:20px;padding:4px 12px;font-size:12px;font-weight:700;margin-bottom:16px;}
</style>
</head>
<body>

<a href="../index.php" class="brand">Swift<span>Drop</span></a>

<div class="card">

  <div class="icon-circle">
    <i class="bi bi-box-arrow-left"></i>
  </div>

  <?php if($nom): ?>
  <div class="role-badge">
    <i class="bi bi-person-check-fill"></i>
    <?= htmlspecialchars(explode(' ', $nom)[0]) ?> · <?= ucfirst($role) ?>
  </div>
  <?php endif; ?>

  <h1>À bientôt !</h1>
  <p class="sub">
    Vous avez été déconnecté<?= $nom ? ' avec succès' : '' ?>.<br>
    Vos données sont en sécurité.
  </p>

  <a href="login.php" class="btn-main">
    <i class="bi bi-box-arrow-in-right"></i>Se reconnecter
  </a>

  <a href="../index.php" class="btn-ghost">
    <i class="bi bi-house"></i>Retour à l'accueil
  </a>

  <div class="divider"></div>

  <div class="links">
    <a href="register_client.php">Créer un compte</a>
    <a href="register_livreur.php">Devenir livreur</a>
    <a href="../pages/contact.php">Aide</a>
  </div>

  <!-- Barre de redirection automatique -->
  <div class="progress-bar-wrap">
    <div class="progress-bar-fill" id="pb"></div>
  </div>
  <div style="font-size:11px;color:var(--mu);margin-top:8px;" id="redirect-msg">
    Redirection vers l'accueil dans <span id="countdown">5</span>s…
  </div>

</div>

<script>
let sec = 5;
const pb  = document.getElementById('pb');
const cd  = document.getElementById('countdown');
const msg = document.getElementById('redirect-msg');

// Lancer la barre immédiatement
pb.style.transition = 'width ' + sec + 's linear';
setTimeout(() => pb.style.width = '100%', 50);

const timer = setInterval(() => {
  sec--;
  if(sec <= 0){
    clearInterval(timer);
    window.location.href = '../index.php';
  } else {
    cd.textContent = sec;
  }
}, 1000);

// Annuler la redirection si on clique sur un lien
document.querySelectorAll('a').forEach(a => {
  a.addEventListener('click', () => clearInterval(timer));
});
</script>
</body>
</html>