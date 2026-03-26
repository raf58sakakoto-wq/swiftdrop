<?php
if(session_status() === PHP_SESSION_NONE) session_start();
require_once '../includes/db.php';

// Doit avoir une session d'inscription en attente
if(empty($_SESSION['pending_user_id'])){
    header('Location: login.php');
    exit;
}

$uid     = (int)$_SESSION['pending_user_id'];
$tel     = $_SESSION['pending_telephone'] ?? '';
$role    = $_SESSION['pending_role'] ?? 'client';
$err     = '';
$success = '';

// ── Renvoi du code ─────────────────────────────────────────
if(isset($_POST['resend'])){
    $new_code    = str_pad(rand(1000,9999), 4, '0', STR_PAD_LEFT);
    $expiry      = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $db          = getDB();
    $s           = $db->prepare("UPDATE users SET otp_code=?, otp_expires_at=? WHERE id=?");
    $s->bind_param('ssi', $new_code, $expiry, $uid);
    $s->execute();
    $s->close();
    $_SESSION['demo_otp'] = $new_code; // mode démo
    $success = 'Nouveau code envoyé !';
}

// ── Vérification du code ───────────────────────────────────
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['c1'])){
    $saisi = trim(($_POST['c1']??'').($_POST['c2']??'').($_POST['c3']??'').($_POST['c4']??''));

    if(strlen($saisi) < 4){
        $err = 'Veuillez saisir les 4 chiffres du code.';
    } else {
        $db = getDB();
        $s  = $db->prepare("SELECT otp_code, otp_expires_at FROM users WHERE id=? LIMIT 1");
        $s->bind_param('i', $uid);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        $s->close();

        if(!$row){
            $err = 'Compte introuvable. Veuillez vous réinscrire.';
        } elseif($saisi !== $row['otp_code']){
            $err = 'Code incorrect. Vérifiez le SMS reçu et réessayez.';
        } elseif(strtotime($row['otp_expires_at']) < time()){
            $err = 'Ce code a expiré (valable 10 minutes). Cliquez sur "Renvoyer le code".';
        } else {
            // ✅ Code valide → activer le compte
            $db->query("UPDATE users SET statut='actif', telephone_verifie=1, otp_code=NULL, otp_expires_at=NULL WHERE id=$uid");

            // Créer la session utilisateur
            $s2 = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
            $s2->bind_param('i', $uid);
            $s2->execute();
            $u = $s2->get_result()->fetch_assoc();
            $s2->close();

            $_SESSION['user_id'] = $u['id'];
            $_SESSION['user']    = $u;
            unset($_SESSION['pending_user_id'], $_SESSION['pending_telephone'],
                  $_SESSION['pending_role'], $_SESSION['demo_otp']);

            $dest = ($u['role'] === 'livreur') ? '../livreur/dashboard.php' : '../client/dashboard.php';
            header("Location: $dest?welcome=1");
            exit;
        }
    }
}

// Récupérer le code démo depuis la session
$demo_code = $_SESSION['demo_otp'] ?? null;

// Masquer partiellement le numéro : 97 ●● ●● 54
$tel_masked = '';
if($tel){
    $clean = preg_replace('/\s+/', '', $tel);
    if(strlen($clean) >= 4)
        $tel_masked = substr($clean, 0, 2) . ' ●● ●● ' . substr($clean, -2);
    else
        $tel_masked = $tel;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Vérification SMS — SwiftDrop</title>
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
body{font-family:var(--fb);background:var(--bg);color:var(--tx);min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px 16px;}
a{color:var(--or);text-decoration:none;}a:hover{color:var(--ord);}

.card{background:var(--wh);border-radius:22px;box-shadow:0 16px 56px rgba(0,0,0,.09);padding:44px 40px;width:100%;max-width:420px;}
@media(max-width:480px){.card{padding:28px 18px;}}

.brand{font-family:var(--fd);font-weight:900;font-size:22px;color:var(--dk);text-align:center;display:block;margin-bottom:28px;text-decoration:none;}
.brand span{color:var(--or);}

.otp-icon{width:64px;height:64px;border-radius:20px;background:var(--orl);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:28px;}

h1{font-family:var(--fd);font-size:24px;font-weight:900;text-align:center;margin-bottom:8px;}
.sub{font-size:14px;color:var(--mu);text-align:center;line-height:1.6;margin-bottom:28px;}
.sub strong{color:var(--tx);}

/* Boîtes OTP */
.otp-row{display:flex;gap:12px;justify-content:center;margin-bottom:24px;}
.otp-box{width:62px;height:68px;border:2px solid var(--bd);border-radius:14px;text-align:center;font-size:30px;font-weight:900;font-family:var(--fd);background:var(--wh);color:var(--tx);outline:none;transition:all .2s;-moz-appearance:textfield;}
.otp-box::-webkit-inner-spin-button,.otp-box::-webkit-outer-spin-button{-webkit-appearance:none;}
.otp-box:focus{border-color:var(--or);box-shadow:0 0 0 3px rgba(244,91,26,.12);}
.otp-box.filled{background:var(--orl);border-color:var(--or);color:var(--or);}
.otp-box.ef{border-color:var(--rd)!important;background:#fff5f5!important;box-shadow:0 0 0 3px rgba(229,57,53,.09)!important;}

/* Boutons */
.btn-main{width:100%;display:flex;align-items:center;justify-content:center;gap:9px;padding:14px;border-radius:14px;font-family:var(--fb);font-size:15px;font-weight:700;border:none;cursor:pointer;background:var(--or);color:#fff;box-shadow:0 6px 20px rgba(244,91,26,.22);transition:all .25s;}
.btn-main:hover{background:var(--ord);transform:translateY(-1px);}
.btn-resend{background:none;border:none;color:var(--or);font-size:13px;font-weight:700;cursor:pointer;padding:0;font-family:var(--fb);}
.btn-resend:hover{color:var(--ord);}
.btn-resend:disabled{color:var(--mu);cursor:not-allowed;}

/* Alertes */
.alr{padding:12px 15px;border-radius:12px;font-size:13px;font-weight:500;display:flex;align-items:flex-start;gap:9px;margin-bottom:20px;}
.alr i{font-size:16px;flex-shrink:0;margin-top:1px;}
.alr-err{background:#ffebee;color:#c62828;border:1px solid #ef9a9a;}
.alr-ok{background:#e8f5e9;color:#1b5e20;border:1px solid #a5d6a7;}

/* Bandeau démo */
.demo-banner{background:var(--dk);color:#fff;border-radius:14px;padding:14px 18px;margin-bottom:24px;text-align:center;}
.demo-banner-lbl{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:rgba(255,255,255,.5);margin-bottom:6px;}
.demo-code{font-family:var(--fd);font-size:36px;font-weight:900;color:var(--or);letter-spacing:10px;}
.demo-banner-sub{font-size:11px;color:rgba(255,255,255,.4);margin-top:4px;}

/* Chrono */
.timer{font-size:12px;color:var(--mu);text-align:center;margin-top:14px;}
.timer span{font-weight:700;color:var(--or);}
</style>
</head>
<body>

<a href="../index.php" class="brand">Swift<span>Drop</span></a>

<div class="card">

  <div class="otp-icon">📱</div>
  <h1>Vérification SMS</h1>
  <p class="sub">
    Un code à 4 chiffres a été envoyé au<br>
    <strong><?= htmlspecialchars($tel_masked) ?></strong>
  </p>

  <!-- ── BANDEAU MODE DÉMO ─────────────────────────────── -->
  <?php if($demo_code): ?>
  <div class="demo-banner">
    <div class="demo-banner-lbl">🧪 Mode développement — Code SMS simulé</div>
    <div class="demo-code"><?= htmlspecialchars($demo_code) ?></div>
    <div class="demo-banner-sub">En production, ce code sera envoyé par SMS</div>
  </div>
  <?php endif; ?>

  <!-- Alertes -->
  <?php if($err): ?>
  <div class="alr alr-err"><i class="bi bi-exclamation-circle-fill"></i><span><?= htmlspecialchars($err) ?></span></div>
  <?php endif; ?>
  <?php if($success): ?>
  <div class="alr alr-ok"><i class="bi bi-check-circle-fill"></i><span><?= htmlspecialchars($success) ?></span></div>
  <?php endif; ?>

  <!-- Formulaire OTP -->
  <form method="POST" id="otp-form">
    <div class="otp-row">
      <input type="number" name="c1" class="otp-box <?= $err ? 'ef':'' ?>" id="c1" min="0" max="9" maxlength="1" autofocus placeholder="·">
      <input type="number" name="c2" class="otp-box <?= $err ? 'ef':'' ?>" id="c2" min="0" max="9" maxlength="1" placeholder="·">
      <input type="number" name="c3" class="otp-box <?= $err ? 'ef':'' ?>" id="c3" min="0" max="9" maxlength="1" placeholder="·">
      <input type="number" name="c4" class="otp-box <?= $err ? 'ef':'' ?>" id="c4" min="0" max="9" maxlength="1" placeholder="·">
    </div>

    <button type="submit" class="btn-main" id="btn-verify">
      <i class="bi bi-shield-check"></i>Vérifier et continuer
    </button>
  </form>

  <!-- Renvoi du code -->
  <div class="timer" id="timer-wrap">
    Code expiré dans <span id="countdown">10:00</span>
  </div>

  <div style="text-align:center;margin-top:14px;">
    <form method="POST" style="display:inline;">
      <input type="hidden" name="resend" value="1">
      <span style="font-size:13px;color:var(--mu);">Pas reçu le code ? </span>
      <button type="submit" class="btn-resend" id="btn-resend" disabled>
        Renvoyer le code
      </button>
    </form>
  </div>

  <div style="text-align:center;margin-top:18px;font-size:13px;color:var(--mu);">
    <a href="../auth/login.php">← Retour à la connexion</a>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Navigation entre les 4 cases ─────────────────────────────
const boxes = [
  document.getElementById('c1'),
  document.getElementById('c2'),
  document.getElementById('c3'),
  document.getElementById('c4'),
];

boxes.forEach((box, i) => {
  // Forcer un seul chiffre
  box.addEventListener('input', () => {
    let v = box.value.replace(/\D/g, '');
    box.value = v ? v.slice(-1) : '';
    if(box.value){
      box.classList.add('filled');
      box.classList.remove('ef');
      if(i < 3) boxes[i+1].focus();
      // Auto-soumettre si 4e case remplie
      if(i === 3 && boxes.every(b => b.value)){
        document.getElementById('otp-form').submit();
      }
    } else {
      box.classList.remove('filled');
    }
  });

  box.addEventListener('keydown', e => {
    if(e.key === 'Backspace' && !box.value && i > 0){
      boxes[i-1].focus();
      boxes[i-1].value = '';
      boxes[i-1].classList.remove('filled');
    }
    // Bloquer tout sauf chiffres et touches de navigation
    if(!/^\d$/.test(e.key) && !['Backspace','Tab','ArrowLeft','ArrowRight','Delete'].includes(e.key))
      e.preventDefault();
  });

  // Coller un code entier (ex: depuis le SMS sur Android)
  box.addEventListener('paste', e => {
    e.preventDefault();
    const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g,'');
    if(pasted.length >= 4){
      boxes.forEach((b,j) => {
        b.value = pasted[j] || '';
        b.classList.toggle('filled', !!b.value);
      });
      boxes[3].focus();
      document.getElementById('otp-form').submit();
    }
  });
});

// ── Compte à rebours 10 minutes ──────────────────────────────
let seconds = 10 * 60;
const countdownEl = document.getElementById('countdown');
const resendBtn   = document.getElementById('btn-resend');

function updateTimer(){
  const m = Math.floor(seconds / 60).toString().padStart(2,'0');
  const s = (seconds % 60).toString().padStart(2,'0');
  countdownEl.textContent = m + ':' + s;
  if(seconds <= 0){
    countdownEl.textContent = 'expiré';
    countdownEl.style.color = 'var(--rd)';
    resendBtn.disabled = false;
    clearInterval(timer);
  }
  seconds--;
}
updateTimer();
const timer = setInterval(updateTimer, 1000);

// Activer le bouton renvoyer après 60s
setTimeout(() => { resendBtn.disabled = false; }, 60000);
</script>
</body>
</html>
