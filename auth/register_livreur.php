<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once '../includes/db.php';

$page_title = 'Devenir livreur — SwiftDrop';
$errors     = [];
$old        = $_POST;

if($_SERVER['REQUEST_METHOD']==='POST'){

    $nom       = trim($_POST['nom']            ?? '');
    $telephone = trim($_POST['telephone']      ?? '');
    $email     = trim($_POST['email']          ?? '');
    $pw        = $_POST['pw']                  ?? '';
    $pw2       = $_POST['pw2']                 ?? '';
    $npi       = trim($_POST['npi']            ?? '');
    $quartier  = trim($_POST['quartier']       ?? '');
    $plaque    = strtoupper(trim($_POST['numero_plaque']  ?? ''));
    $type_veh  = trim($_POST['type_vehicule']  ?? '');
    $cip_exp   = trim($_POST['cip_expiration'] ?? '');
    $momo      = trim($_POST['numero_momo']    ?? '');

    // ── Validation champ par champ ────────────────────────

    // Nom
    if(!$nom)
        $errors['nom'] = 'Le nom complet est obligatoire.';
    elseif(strlen($nom) < 3)
        $errors['nom'] = 'Le nom doit contenir au moins 3 caractères.';

    // Téléphone
    $tel_clean = preg_replace('/\s+/', '', $telephone);
    if(!$telephone)
        $errors['telephone'] = 'Le numéro de téléphone est obligatoire.';
    elseif(!preg_match('/^01\d{8}$/', $tel_clean))
        $errors['telephone'] = 'Numéro invalide — doit commencer par 01 et contenir 10 chiffres. Exemple : 01 97 12 34 56.';

    // Email (optionnel)
    if($email && !filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors['email'] = 'Adresse email invalide. Exemple : koffi@email.com.';

    // Mot de passe
    if(!$pw)
        $errors['pw'] = 'Le mot de passe est obligatoire.';
    elseif(strlen($pw) < 8)
        $errors['pw'] = 'Mot de passe trop court — minimum 8 caractères requis.';
    elseif(!preg_match('/[A-Za-z]/', $pw))
        $errors['pw'] = 'Le mot de passe doit contenir au moins une lettre.';
    elseif(!preg_match('/[0-9]/', $pw))
        $errors['pw'] = 'Le mot de passe doit contenir au moins un chiffre.';

    // Confirmation
    if(!$pw2)
        $errors['pw2'] = 'Veuillez confirmer votre mot de passe.';
    elseif(!isset($errors['pw']) && $pw !== $pw2)
        $errors['pw2'] = 'Les mots de passe ne correspondent pas — vérifiez la saisie.';

    // Mobile Money
    $momo_clean = preg_replace('/\s+/', '', $momo);
    if(!$momo)
        $errors['momo'] = 'Le numéro Mobile Money est obligatoire pour recevoir vos paiements.';
    elseif(!preg_match('/^01\d{8}$/', $momo_clean))
        $errors['momo'] = 'Numéro Mobile Money invalide — doit commencer par 01 et contenir 10 chiffres. Exemple : 01 97 12 34 56.';

    // Quartier
    if(!$quartier)
        $errors['quartier'] = 'Le quartier de résidence est obligatoire.';
    elseif(strlen($quartier) < 3)
        $errors['quartier'] = 'Veuillez saisir un quartier valide (au moins 3 caractères).';

    // NPI
    if(!$npi)
        $errors['npi'] = 'Le numéro NPI est obligatoire.';
    elseif(strlen($npi) < 5)
        $errors['npi'] = 'NPI invalide. Exemple attendu : 2025-123456-7.';

    // CIP photo — obligatoire
    if(empty($_FILES['cip_photo']['tmp_name']))
        $errors['cip'] = 'La photo de la CIP (carte d\'identité) est obligatoire.';

    // Date expiration CIP — obligatoire
    if(!$cip_exp)
        $errors['cip_exp'] = 'La date d\'expiration de la CIP est obligatoire.';
    elseif(strtotime($cip_exp) === false)
        $errors['cip_exp'] = 'Date d\'expiration invalide. Format attendu : JJ/MM/AAAA.';
    elseif(strtotime($cip_exp) < strtotime('today'))
        $errors['cip_exp'] = 'Votre CIP est expirée. Utilisez une carte d\'identité valide.';

    // Type véhicule
    if(!$type_veh)
        $errors['type_veh'] = 'Sélectionnez votre type de véhicule dans la liste.';
    elseif(!in_array($type_veh, ['Moto','Tricycle','Voiture']))
        $errors['type_veh'] = 'Type de véhicule invalide. Choisissez Moto, Tricycle ou Voiture.';

    // Plaque
    if(!$plaque)
        $errors['plaque'] = 'Le numéro de plaque est obligatoire.';
    elseif(strlen($plaque) < 4)
        $errors['plaque'] = 'Numéro de plaque invalide. Exemple : BJ-1234-AB.';

    // Permis — obligatoire si Voiture, recommandé sinon
    if(empty($_FILES['permis_photo']['tmp_name'])){
        if($type_veh === 'Voiture')
            $errors['permis'] = 'Le permis de conduire est obligatoire pour les livreurs en voiture.';
        // Pour moto/tricycle : non bloquant mais recommandé
    }

    // CGU
    if(empty($_POST['cgu']))
        $errors['cgu'] = 'Vous devez accepter les conditions d\'utilisation pour continuer.';

    // ── Vérifier doublons DB uniquement si pas d'erreurs ──
    if(empty($errors)){
        $db = getDB();

        $c = $db->prepare("SELECT id FROM users WHERE telephone=? LIMIT 1");
        $c->bind_param('s', $telephone);
        $c->execute();
        if($c->get_result()->num_rows > 0)
            $errors['telephone'] = 'Ce numéro est déjà utilisé. Connectez-vous ou utilisez un autre numéro.';
        $c->close();

        if($email && empty($errors['telephone'])){
            $ce = $db->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
            $ce->bind_param('s', $email);
            $ce->execute();
            if($ce->get_result()->num_rows > 0)
                $errors['email'] = 'Cette adresse email est déjà associée à un compte existant.';
            $ce->close();
        }
    }

    // ── Enregistrement si tout est bon ───────────────────
    if(empty($errors)){
        $db   = getDB();
        $hash = password_hash($pw, PASSWORD_BCRYPT);

        // Upload photo profil (optionnel)
        $photo = 'default.png';
        if(!empty($_FILES['photo']['tmp_name'])){
            $r = uploadFile('photo', '../assets/img/users/', 'livreur', ['jpg','jpeg','png','webp'], 3000000);
            if($r) $photo = $r;
        }

        // Upload CIP (obligatoire — déjà vérifié)
        $cip = uploadFile('cip_photo', '../assets/img/cip/', 'cip', ['jpg','jpeg','png','pdf'], 5000000);
        if(!$cip){
            $errors['cip'] = 'Erreur lors de l\'upload de la CIP. Vérifiez le format (JPG, PNG, PDF) et la taille (max 5 Mo).';
        }

        // Upload permis (obligatoire pour voiture, optionnel sinon)
        $permis = null;
        if(!empty($_FILES['permis_photo']['tmp_name'])){
            $permis = uploadFile('permis_photo', '../assets/img/permis/', 'permis', ['jpg','jpeg','png','pdf'], 5000000);
            if(!$permis)
                $errors['permis'] = 'Erreur lors de l\'upload du permis. Vérifiez le format (JPG, PNG, PDF) et la taille (max 5 Mo).';
        }

        // Convertir date expiration CIP en format MySQL
        $cip_exp_mysql = null;
        if($cip_exp){
            // Accepter JJ/MM/AAAA ou AAAA-MM-JJ
            if(preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $cip_exp, $m))
                $cip_exp_mysql = $m[3].'-'.$m[2].'-'.$m[1];
            else
                $cip_exp_mysql = $cip_exp; // format AAAA-MM-JJ (input type=date)
        }
    }

    if(empty($errors)){
        // Étape 1 — insérer dans users
        $s1 = $db->prepare(
            "INSERT INTO users (nom, email, telephone, mot_de_passe, role, numero_momo, photo)
             VALUES (?, ?, ?, ?, 'livreur', ?, ?)"
        );
        if(!$s1){
            $errors['global'] = 'Erreur technique (users) : ' . $db->error;
        } else {
            $s1->bind_param('ssssss', $nom, $email, $telephone, $hash, $momo, $photo);
            if(!$s1->execute()){
                $errors['global'] = 'Erreur lors de la création du compte : ' . $s1->error;
            }
            $uid = $db->insert_id;
            $s1->close();
        }

        // Étape 2 — insérer dans livreurs
        if(empty($errors) && !empty($uid)){
            $s2 = $db->prepare(
                "INSERT INTO livreurs (user_id, npi, cip_photo, cip_expiration, permis_photo, numero_plaque, type_vehicule, quartier)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            if(!$s2){
                $db->query("DELETE FROM users WHERE id=$uid");
                $errors['global'] = 'Erreur technique (livreurs) : ' . $db->error;
            } else {
                $s2->bind_param('isssssss', $uid, $npi, $cip, $cip_exp_mysql, $permis, $plaque, $type_veh, $quartier);
                if(!$s2->execute()){
                    $db->query("DELETE FROM users WHERE id=$uid");
                    $errors['global'] = 'Erreur lors de l\'enregistrement du dossier : ' . $s2->error;
                }
                $s2->close();
            }
        }

        if(empty($errors)){
            // Générer OTP 4 chiffres
            $otp    = str_pad(rand(1000,9999),4,'0',STR_PAD_LEFT);
            $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            $db->query("UPDATE users SET otp_code='$otp', otp_expires_at='$expiry' WHERE id=$uid");
            // Session OTP
            $_SESSION['pending_user_id']   = $uid;
            $_SESSION['pending_telephone'] = $telephone;
            $_SESSION['pending_role']      = 'livreur';
            $_SESSION['demo_otp']          = $otp; // MODE DEMO
            header('Location: verify_otp.php');
            exit;
        }
    }

    $nb_errors = count($errors);
}

$nb_errors  = $nb_errors ?? 0;
$type_veh   = $_POST['type_vehicule'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Devenir livreur — SwiftDrop</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,700;0,900;1,400&family=Cabinet+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --or:#F45B1A;--ord:#D44A10;--orl:#FFF2EC;--orm:#FFD6C0;
  --dk:#0F0F0F;--tx:#1A1A1A;--mu:#6B6B6B;--bd:#E8E8E8;
  --bg:#FAFAF8;--wh:#fff;--gn:#1DB954;--gnl:#E8F8EE;
  --rd:#E53935;--rdl:#FFEBEE;--bl:#1565C0;--bll:#E3F2FD;
  --fd:'Fraunces',Georgia,serif;--fb:'Cabinet Grotesk',system-ui,sans-serif;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
html{scroll-behavior:smooth;}
body{font-family:var(--fb);background:var(--bg);color:var(--tx);font-size:15px;line-height:1.6;}
a{color:var(--or);text-decoration:none;}a:hover{color:var(--ord);}

/* Topbar */
.topbar{height:64px;display:flex;align-items:center;justify-content:space-between;padding:0 32px;background:var(--wh);border-bottom:1px solid var(--bd);position:sticky;top:0;z-index:100;box-shadow:0 2px 8px rgba(0,0,0,.05);}
.brand{font-family:var(--fd);font-weight:900;font-size:24px;color:var(--dk);text-decoration:none;}
.brand span{color:var(--or);}
.brand:hover{text-decoration:none;color:var(--dk);}
.btn-ghost{display:inline-flex;align-items:center;gap:7px;padding:9px 18px;border-radius:10px;font-size:13px;font-weight:700;border:none;cursor:pointer;background:var(--orl);color:var(--or);transition:all .2s;text-decoration:none;}
.btn-ghost:hover{background:var(--orm);color:var(--ord);}

/* Layout */
.page-center{display:flex;align-items:flex-start;justify-content:center;padding:36px 16px 56px;}
.card{background:var(--wh);border-radius:22px;box-shadow:0 16px 56px rgba(0,0,0,.09);padding:44px 42px;width:100%;max-width:600px;}
@media(max-width:640px){.card{padding:26px 16px;}.topbar{padding:0 16px;}}

/* Sections */
.sec-head{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--mu);display:flex;align-items:center;gap:8px;padding-bottom:10px;border-bottom:2px solid var(--bd);margin-bottom:18px;margin-top:30px;}
.sec-head:first-of-type{margin-top:0;}
.sec-head i{font-size:15px;color:var(--or);}

/* Form fields */
.fgroup{margin-bottom:18px;}
.flabel{display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--tx);margin-bottom:7px;}
.flabel.req::after{content:" *";color:var(--or);}
.iw{position:relative;}
.iw input,
.iw select{
  width:100%;padding:13px 16px 13px 46px;
  border:2px solid var(--bd);border-radius:14px;
  font-size:14px;font-family:var(--fb);
  background:var(--wh);color:var(--tx);
  outline:none;transition:all .25s;
  appearance:none;-webkit-appearance:none;
}
.iw input:focus,.iw select:focus{border-color:var(--or);box-shadow:0 0 0 3px rgba(244,91,26,.10);}
.iw input.ef,.iw select.ef{border-color:var(--rd)!important;background:#fffafa!important;}
.iw input.ok{border-color:var(--gn)!important;background:#f5fff7!important;}
.iw input::placeholder{color:#c0c0c0;}
.iico{position:absolute;left:15px;top:50%;transform:translateY(-50%);color:var(--mu);font-size:17px;pointer-events:none;z-index:1;}
.iw select{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236B6B6B' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 14px center;padding-right:40px;}
.tpw{position:absolute;right:13px;top:50%;transform:translateY(-50%);cursor:pointer;color:var(--mu);font-size:17px;background:none;border:none;padding:0;}

/* Hints & errors */
.hint{font-size:11px;color:var(--mu);margin-top:5px;display:flex;align-items:center;gap:4px;}
.hint i{font-size:12px;}
.ferr{display:flex;align-items:flex-start;gap:7px;margin-top:7px;font-size:12px;color:#c62828;font-weight:600;line-height:1.4;background:#fff5f5;padding:8px 12px;border-radius:8px;border-left:3px solid var(--rd);}
.ferr i{font-size:13px;flex-shrink:0;margin-top:1px;}

/* Summary errors */
.err-sum{background:var(--rdl);border:1.5px solid #ef9a9a;border-radius:14px;padding:16px 18px;margin-bottom:26px;}
.err-sum-title{display:flex;align-items:center;gap:8px;font-weight:700;font-size:14px;color:#c62828;margin-bottom:12px;}
.err-sum ul{list-style:none;padding:0;margin:0;}
.err-sum ul li{display:flex;align-items:flex-start;gap:8px;font-size:13px;color:#b71c1c;padding:6px 0;border-bottom:1px solid rgba(229,57,53,.12);}
.err-sum ul li:last-child{border-bottom:none;padding-bottom:0;}
.err-sum ul li i{font-size:13px;flex-shrink:0;margin-top:1px;}

/* Upload zones */
.upzone{border:2px dashed var(--orm);border-radius:14px;padding:20px 14px;text-align:center;background:var(--orl);cursor:pointer;transition:all .2s;position:relative;}
.upzone:hover{border-color:var(--or);background:#ffe8da;}
.upzone.ef{border-color:var(--rd)!important;background:var(--rdl)!important;}
.upzone.ok{border-color:var(--gn)!important;background:var(--gnl)!important;}
.upzone .uico{font-size:28px;margin-bottom:6px;display:block;}
.upzone strong{font-size:13px;color:var(--or);}
.upzone.ok strong{color:var(--gn);}
.upzone p{font-size:11px;color:var(--mu);margin:3px 0 0;}
.fname{display:block;font-size:11px;color:var(--gn);font-weight:700;margin-top:6px;word-break:break-all;}
.upzone.optional-permis{border-style:dashed;opacity:.85;}

/* Avatar */
.avatar-up{width:86px;height:86px;border-radius:50%;background:var(--or);margin:0 auto 10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:34px;overflow:hidden;border:3px solid #fff;box-shadow:0 4px 16px rgba(244,91,26,.25);}
.avatar-up img{width:100%;height:100%;object-fit:cover;}

/* Info boxes */
.info-box{display:flex;align-items:flex-start;gap:10px;background:var(--bll);border:1px solid #90caf9;border-radius:12px;padding:13px 15px;font-size:13px;color:#0d47a1;margin:16px 0;}
.info-box i{font-size:16px;flex-shrink:0;margin-top:1px;}
.warn-box{display:flex;align-items:flex-start;gap:10px;background:#fff8e1;border:1px solid #ffe082;border-radius:12px;padding:13px 15px;font-size:13px;color:#e65100;margin:10px 0;}
.warn-box i{font-size:16px;flex-shrink:0;margin-top:1px;}

/* Permis optionnel notice */
.permis-note{display:none;font-size:12px;color:var(--mu);margin-top:6px;padding:6px 10px;background:var(--bg);border-radius:8px;border-left:3px solid var(--bd);}
.permis-note.show{display:block;}

/* Buttons */
.btn-main{width:100%;display:flex;align-items:center;justify-content:center;gap:9px;padding:15px;border-radius:14px;font-family:var(--fb);font-size:15px;font-weight:700;border:none;cursor:pointer;background:var(--or);color:#fff;box-shadow:0 6px 20px rgba(244,91,26,.22);transition:all .25s;margin-top:8px;}
.btn-main:hover{background:var(--ord);transform:translateY(-1px);}

/* Checkbox */
.ck{display:flex;align-items:flex-start;gap:10px;font-size:13px;color:var(--mu);cursor:pointer;line-height:1.5;}
.ck input{width:17px;height:17px;accent-color:var(--or);cursor:pointer;flex-shrink:0;margin-top:2px;}

/* Steps */
.steps{display:flex;align-items:center;justify-content:center;margin-bottom:24px;}
.sdot{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;background:var(--bd);color:var(--mu);flex-shrink:0;}
.sdot.on{background:var(--or);color:#fff;}
.sline{flex:1;height:2px;background:var(--bd);max-width:52px;}
</style>
</head>
<body>

<div class="topbar">
  <a href="../index.php" class="brand">Swift<span>Drop</span></a>
  <a href="login.php" class="btn-ghost"><i class="bi bi-box-arrow-in-right"></i>Se connecter</a>
</div>

<div class="page-center">
<div class="card">

  <!-- Étapes -->
  <div class="steps">
    <div class="sdot on">1</div><div class="sline"></div>
    <div class="sdot">2</div><div class="sline"></div>
    <div class="sdot">3</div>
  </div>

  <!-- Titre -->
  <div style="text-align:center;margin-bottom:28px;">
    <span style="display:inline-flex;align-items:center;gap:7px;background:var(--or);color:#fff;padding:6px 16px;border-radius:30px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:14px;">
      <i class="bi bi-bicycle"></i>Devenir livreur SwiftDrop
    </span>
    <h1 style="font-family:var(--fd);font-size:26px;font-weight:900;margin-bottom:5px;">Rejoignez l'équipe</h1>
    <p style="color:var(--mu);font-size:14px;">Dossier examiné sous <strong>24–48h</strong> par notre équipe à Parakou</p>
  </div>

  <!-- ── Résumé des erreurs ─────────────────────────────── -->
  <?php if($nb_errors > 0): ?>
  <div class="err-sum" id="err-top">
    <div class="err-sum-title">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <?= $nb_errors ?> erreur<?= $nb_errors > 1 ? 's' : '' ?> à corriger avant de soumettre
    </div>
    <ul>
      <?php foreach($errors as $msg): ?>
      <li><i class="bi bi-arrow-right-circle-fill"></i><span><?= htmlspecialchars($msg) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" novalidate>

    <!-- ── PHOTO DE PROFIL ───────────────────────────────── -->
    <div class="sec-head" style="margin-top:0;">
      <i class="bi bi-camera-fill"></i>Photo de profil
      <span style="font-weight:400;text-transform:none;letter-spacing:0;font-size:10px;color:var(--mu);">(optionnelle)</span>
    </div>

    <div class="upzone" id="zone-photo" onclick="document.getElementById('inp-photo').click()" style="margin-bottom:4px;">
      <div class="avatar-up" id="ava"><i class="bi bi-person" style="font-size:32px;"></i></div>
      <strong>Cliquer pour ajouter</strong>
      <p>JPG, PNG · Max 3 Mo</p>
      <span class="fname" id="fn-photo"></span>
      <input type="file" id="inp-photo" name="photo" accept="image/*" class="d-none">
    </div>

    <!-- ── SECTION 1 : INFORMATIONS PERSONNELLES ─────────── -->
    <div class="sec-head"><i class="bi bi-person-fill"></i>Informations personnelles</div>

    <div class="row g-3">

      <!-- Nom -->
      <div class="col-12">
        <div class="fgroup">
          <label class="flabel req">Nom complet</label>
          <div class="iw">
            <i class="bi bi-person-fill iico"></i>
            <input type="text" name="nom" placeholder="Ex : Koffi ADAM"
              value="<?= htmlspecialchars($old['nom'] ?? '') ?>"
              class="<?= isset($errors['nom']) ? 'ef' : '' ?>">
          </div>
          <?php if(isset($errors['nom'])): ?>
          <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['nom']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Téléphone -->
      <div class="col-md-6">
        <div class="fgroup">
          <label class="flabel req">Téléphone</label>
          <div class="iw">
            <i class="bi bi-telephone-fill iico"></i>
            <input type="tel" name="telephone" placeholder="01 97 12 34 56"
              value="<?= htmlspecialchars($old['telephone'] ?? '') ?>"
              class="<?= isset($errors['telephone']) ? 'ef' : '' ?>" id="inp-tel">
          </div>
          <?php if(isset($errors['telephone'])): ?>
          <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['telephone']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Email -->
      <div class="col-md-6">
        <div class="fgroup">
          <label class="flabel">Email <small style="text-transform:none;letter-spacing:0;font-weight:400;color:var(--mu);">(optionnel)</small></label>
          <div class="iw">
            <i class="bi bi-envelope-fill iico"></i>
            <input type="email" name="email" placeholder="koffi@email.com"
              value="<?= htmlspecialchars($old['email'] ?? '') ?>"
              class="<?= isset($errors['email']) ? 'ef' : '' ?>">
          </div>
          <?php if(isset($errors['email'])): ?>
          <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['email']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Mot de passe -->
      <div class="col-md-6">
        <div class="fgroup">
          <label class="flabel req">Mot de passe</label>
          <div class="iw">
            <i class="bi bi-lock-fill iico"></i>
            <input type="password" name="pw" id="inp-pw" placeholder="Min. 8 caractères"
              class="<?= isset($errors['pw']) ? 'ef' : '' ?>" autocomplete="new-password">
            <button type="button" class="tpw" onclick="togglePw('inp-pw','ico-pw')">
              <i class="bi bi-eye" id="ico-pw"></i>
            </button>
          </div>
          <?php if(isset($errors['pw'])): ?>
          <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['pw']) ?></div>
          <?php else: ?>
          <div class="hint"><i class="bi bi-info-circle"></i>8 caractères min., avec lettre et chiffre</div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Confirmer mot de passe -->
      <div class="col-md-6">
        <div class="fgroup">
          <label class="flabel req">Confirmer le mot de passe</label>
          <div class="iw">
            <i class="bi bi-lock iico"></i>
            <input type="password" name="pw2" id="inp-pw2" placeholder="Répétez"
              class="<?= isset($errors['pw2']) ? 'ef' : '' ?>" autocomplete="new-password">
            <button type="button" class="tpw" onclick="togglePw('inp-pw2','ico-pw2')">
              <i class="bi bi-eye" id="ico-pw2"></i>
            </button>
          </div>
          <?php if(isset($errors['pw2'])): ?>
          <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['pw2']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Mobile Money -->
      <div class="col-md-6">
        <div class="fgroup">
          <label class="flabel req">Numéro Mobile Money</label>
          <div class="iw">
            <i class="bi bi-phone-fill iico"></i>
            <input type="tel" name="numero_momo" placeholder="01 97 12 34 56"
              value="<?= htmlspecialchars($old['numero_momo'] ?? '') ?>"
              class="<?= isset($errors['momo']) ? 'ef' : '' ?>" id="inp-momo">
          </div>
          <?php if(isset($errors['momo'])): ?>
          <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['momo']) ?></div>
          <?php else: ?>
          <div class="hint"><i class="bi bi-info-circle"></i>Format : 01 XX XX XX XX — MTN MoMo, Moov Money ou Celtiis Cash</div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Quartier -->
      <div class="col-md-6">
        <div class="fgroup">
          <label class="flabel req">Quartier de résidence</label>
          <div class="iw">
            <i class="bi bi-house-fill iico"></i>
            <input type="text" name="quartier" placeholder="Ex : Zongo, Gbari, Hamdallaye…"
              value="<?= htmlspecialchars($old['quartier'] ?? '') ?>"
              class="<?= isset($errors['quartier']) ? 'ef' : '' ?>">
          </div>
          <?php if(isset($errors['quartier'])): ?>
          <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['quartier']) ?></div>
          <?php endif; ?>
        </div>
      </div>

    </div>

    <!-- ── SECTION 2 : VÉHICULE ──────────────────────────── -->
    <div class="sec-head"><i class="bi bi-bicycle"></i>Véhicule</div>

    <div class="row g-3">

      <!-- Liste déroulante type véhicule -->
      <div class="col-md-6">
        <div class="fgroup">
          <label class="flabel req">Type de véhicule</label>
          <div class="iw">
            <i class="bi bi-car-front-fill iico"></i>
            <select name="type_vehicule" id="sel-veh"
              class="<?= isset($errors['type_veh']) ? 'ef' : '' ?>"
              onchange="onVehChange(this.value)">
              <option value="" disabled <?= !$type_veh ? 'selected' : '' ?>>— Sélectionnez —</option>
              <option value="Moto"     <?= $type_veh==='Moto'     ? 'selected':'' ?>>🏍️ Moto</option>
              <option value="Tricycle" <?= $type_veh==='Tricycle' ? 'selected':'' ?>>🛺 Tricycle (Keke)</option>
              <option value="Voiture"  <?= $type_veh==='Voiture'  ? 'selected':'' ?>>🚗 Voiture</option>
            </select>
          </div>
          <?php if(isset($errors['type_veh'])): ?>
          <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['type_veh']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Numéro de plaque -->
      <div class="col-md-6">
        <div class="fgroup">
          <label class="flabel req">Numéro de plaque</label>
          <div class="iw">
            <i class="bi bi-card-text iico"></i>
            <input type="text" name="numero_plaque" placeholder="Ex : BJ-1234-AB"
              value="<?= htmlspecialchars($old['numero_plaque'] ?? '') ?>"
              class="<?= isset($errors['plaque']) ? 'ef' : '' ?>"
              id="inp-plaque" style="text-transform:uppercase;">
          </div>
          <?php if(isset($errors['plaque'])): ?>
          <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['plaque']) ?></div>
          <?php endif; ?>
        </div>
      </div>

    </div>

    <!-- ── SECTION 3 : DOCUMENTS OFFICIELS ──────────────── -->
    <div class="sec-head"><i class="bi bi-card-text"></i>Documents officiels</div>

    <!-- NPI -->
    <div class="fgroup">
      <label class="flabel req">Numéro NPI</label>
      <div class="iw">
        <i class="bi bi-credit-card iico"></i>
        <input type="text" name="npi" placeholder="Ex : 2025-123456-7"
          value="<?= htmlspecialchars($old['npi'] ?? '') ?>"
          class="<?= isset($errors['npi']) ? 'ef' : '' ?>">
      </div>
      <?php if(isset($errors['npi'])): ?>
      <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['npi']) ?></div>
      <?php endif; ?>
    </div>

    <div class="row g-3">

      <!-- CIP photo — obligatoire -->
      <div class="col-md-6">
        <label class="flabel req">Photo de la CIP</label>
        <div class="upzone <?= isset($errors['cip']) ? 'ef' : '' ?>" id="zone-cip"
             onclick="document.getElementById('inp-cip').click()">
          <span class="uico">🪪</span>
          <strong>Ajouter la CIP</strong>
          <p>JPG, PNG, PDF · Max 5 Mo</p>
          <span class="fname" id="fn-cip"></span>
          <input type="file" id="inp-cip" name="cip_photo" accept="image/*,.pdf" class="d-none">
        </div>
        <?php if(isset($errors['cip'])): ?>
        <div class="ferr mt-2"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['cip']) ?></div>
        <?php endif; ?>
      </div>

      <!-- Date expiration CIP — obligatoire -->
      <div class="col-md-6">
        <div class="fgroup">
          <label class="flabel req">Date d'expiration de la CIP</label>
          <div class="iw">
            <i class="bi bi-calendar3 iico"></i>
            <input type="date" name="cip_expiration"
              value="<?= htmlspecialchars($old['cip_expiration'] ?? '') ?>"
              min="<?= date('Y-m-d') ?>"
              class="<?= isset($errors['cip_exp']) ? 'ef' : '' ?>">
          </div>
          <?php if(isset($errors['cip_exp'])): ?>
          <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['cip_exp']) ?></div>
          <?php else: ?>
          <div class="hint"><i class="bi bi-info-circle"></i>La CIP doit être en cours de validité</div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Permis de conduire -->
      <div class="col-12">
        <label class="flabel req" id="lbl-permis">Permis de conduire
          <span id="permis-opt-lbl" style="font-weight:400;text-transform:none;letter-spacing:0;color:var(--mu);font-size:10px;display:none;">(recommandé)</span>
        </label>
        <div class="upzone <?= isset($errors['permis']) ? 'ef' : '' ?>" id="zone-permis"
             onclick="document.getElementById('inp-permis').click()">
          <span class="uico">🚗</span>
          <strong id="permis-lbl-up">Photo du permis</strong>
          <p id="permis-desc-up">JPG, PNG, PDF · Max 5 Mo</p>
          <span class="fname" id="fn-permis"></span>
          <input type="file" id="inp-permis" name="permis_photo" accept="image/*,.pdf" class="d-none">
        </div>
        <div class="permis-note" id="permis-note">
          <i class="bi bi-info-circle me-1"></i>Pour Moto et Tricycle, le permis n'est pas obligatoire mais fortement recommandé pour votre protection.
        </div>
        <?php if(isset($errors['permis'])): ?>
        <div class="ferr mt-2"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['permis']) ?></div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Info délai -->
    <div class="info-box mt-2">
      <i class="bi bi-clock-fill"></i>
      <span>Votre dossier sera examiné sous <strong>24–48h</strong>. Vous recevrez un SMS de confirmation dès validation.</span>
    </div>

    <!-- CGU -->
    <div class="fgroup mt-3">
      <label class="ck">
        <input type="checkbox" name="cgu" value="1" <?= !empty($old['cgu']) ? 'checked' : '' ?>>
        <span>
          J'accepte les <a href="../pages/cgu.php" target="_blank">conditions d'utilisation</a>
          et certifie que mes documents sont authentiques et valides.
        </span>
      </label>
      <?php if(isset($errors['cgu'])): ?>
      <div class="ferr mt-1"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($errors['cgu']) ?></div>
      <?php endif; ?>
    </div>

    <button type="submit" class="btn-main">
      <i class="bi bi-send-check-fill"></i>Soumettre ma candidature
    </button>

  </form>

  <div style="text-align:center;margin-top:20px;font-size:13px;color:var(--mu);">
    Déjà inscrit ? <a href="login.php" style="font-weight:700;color:var(--or);">Se connecter</a>
      </br> 
    Déjà inscrit ? <a href="register_client.php" style="font-weight:700;color:var(--or);">Je veux envoyer un colis</a>
  </div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Toggle mot de passe ───────────────────────────────────
function togglePw(id, icoId){
  const inp = document.getElementById(id);
  const ico = document.getElementById(icoId);
  const isHidden = inp.type === 'password';
  inp.type = isHidden ? 'text' : 'password';
  ico.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
}

// ── Changement type de véhicule ───────────────────────────
function onVehChange(val){
  const lblPermis     = document.getElementById('lbl-permis');
  const optLbl        = document.getElementById('permis-opt-lbl');
  const note          = document.getElementById('permis-note');
  const lblUp         = document.getElementById('permis-lbl-up');
  const descUp        = document.getElementById('permis-desc-up');
  const zone          = document.getElementById('zone-permis');

  if(val === 'Voiture'){
    // Permis obligatoire
    lblPermis.classList.add('req');
    optLbl.style.display = 'none';
    note.classList.remove('show');
    zone.classList.remove('optional-permis');
    lblUp.textContent = 'Photo du permis (obligatoire)';
  } else if(val === 'Moto' || val === 'Tricycle'){
    // Permis recommandé mais pas bloquant
    lblPermis.classList.remove('req');
    optLbl.style.display = 'inline';
    note.classList.add('show');
    zone.classList.add('optional-permis');
    lblUp.textContent = 'Photo du permis (recommandé)';
  } else {
    // Rien sélectionné
    lblPermis.classList.add('req');
    optLbl.style.display = 'none';
    note.classList.remove('show');
  }
}

// Appliquer au chargement si une valeur est déjà sélectionnée (après erreur)
(function(){
  const sel = document.getElementById('sel-veh');
  if(sel && sel.value) onVehChange(sel.value);
})();

// ── Upload avec preview nom de fichier ────────────────────
function setupUp(inpId, zoneId, fnId, isAvatar){
  const inp  = document.getElementById(inpId);
  if(!inp) return;
  inp.addEventListener('change', function(){
    const f = this.files[0];
    if(!f) return;
    const zone = document.getElementById(zoneId);
    const fn   = document.getElementById(fnId);
    if(fn) fn.textContent = '✓ ' + f.name;
    if(zone){ zone.classList.add('ok'); zone.classList.remove('ef'); }
    if(isAvatar){
      const r = new FileReader();
      r.onload = e => {
        const av = document.getElementById('ava');
        av.innerHTML = '';
        const img = document.createElement('img');
        img.src = e.target.result;
        img.style.cssText = 'width:100%;height:100%;object-fit:cover;';
        av.appendChild(img);
      };
      r.readAsDataURL(f);
    }
  });
}
setupUp('inp-photo',  'zone-photo',  'fn-photo',  true);
setupUp('inp-cip',    'zone-cip',    'fn-cip',    false);
setupUp('inp-permis', 'zone-permis', 'fn-permis', false);

// ── Format téléphone béninois ─────────────────────────────
function fmtTel(el){
  if(!el) return;
  el.addEventListener('keypress', function(e){
    if(!/[0-9]/.test(e.key) && !['Backspace','Delete','Tab','ArrowLeft','ArrowRight'].includes(e.key))
      e.preventDefault();
  });
  el.addEventListener('input', function(){
    let v = this.value.replace(/\D/g, '').slice(0, 10);
    this.value = v;
  });
}
fmtTel(document.getElementById('inp-tel'));
fmtTel(document.getElementById('inp-momo'));

// ── Majuscules numéro de plaque ───────────────────────────
const plaque = document.getElementById('inp-plaque');
if(plaque){
  plaque.addEventListener('input', function(){
    const p = this.selectionStart;
    this.value = this.value.toUpperCase();
    this.setSelectionRange(p, p);
  });
}

// ── Confirmation mot de passe en temps réel ───────────────
const pw  = document.getElementById('inp-pw');
const pw2 = document.getElementById('inp-pw2');
if(pw && pw2){
  pw2.addEventListener('input', function(){
    if(!pw.value || !this.value) return;
    const match = this.value === pw.value;
    this.classList.toggle('ok', match);
    this.classList.toggle('ef', !match);
  });
}

// ── Scroll automatique vers les erreurs ───────────────────
<?php if($nb_errors > 0): ?>
window.addEventListener('load', () => {
  const top = document.getElementById('err-top');
  if(top) top.scrollIntoView({ behavior: 'smooth', block: 'start' });
});
<?php endif; ?>
</script>
</body>
</html>