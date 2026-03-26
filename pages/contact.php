<?php
$bp='../';
require_once '../includes/db.php';
$page_title='Contact — SwiftDrop';

$success='';
$errors=[];
$old=$_POST;

if($_SERVER['REQUEST_METHOD']==='POST'){
    $nom     = trim($_POST['nom']     ?? '');
    $tel     = preg_replace('/\s+/','',trim($_POST['tel'] ?? ''));
    $email   = trim($_POST['email']   ?? '');
    $sujet   = trim($_POST['sujet']   ?? '');
    $message = trim($_POST['message'] ?? '');

    if(!$nom || strlen($nom)<2)
        $errors['nom'] = 'Le nom est obligatoire.';
    if(!$tel)
        $errors['tel'] = 'Le numéro de téléphone est obligatoire.';
    elseif(!preg_match('/^01\d{8}$/',$tel))
        $errors['tel'] = 'Numéro invalide — 10 chiffres commençant par 01. Exemple : 0197123456.';
    if($email && !filter_var($email,FILTER_VALIDATE_EMAIL))
        $errors['email'] = 'Adresse email invalide.';
    if(!$sujet)
        $errors['sujet'] = 'Veuillez choisir un sujet.';
    if(!$message || strlen($message)<10)
        $errors['message'] = 'Le message doit contenir au moins 10 caractères.';

    if(empty($errors)){
        $success='Votre message a bien été envoyé ! Nous vous répondrons sous 2 heures ouvrées.';
        $old=[];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?=htmlspecialchars($page_title)?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,700;0,900;1,400&family=Cabinet+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="<?=$bp?>assets/css/swiftdrop.css" rel="stylesheet">
<style>
.pub-nav{position:sticky;top:0;z-index:100;background:#fff;border-bottom:1px solid var(--sd-border);height:64px;display:flex;align-items:center;justify-content:space-between;padding:0 32px;box-shadow:0 2px 8px rgba(0,0,0,.05);}
.pub-brand{font-family:var(--fd);font-weight:900;font-size:22px;color:var(--sd-dark);text-decoration:none;}
.pub-brand span{color:var(--sd-orange);}
.pub-brand:hover{text-decoration:none;color:var(--sd-dark);}

.hero{background:var(--sd-dark);padding:52px 0 60px;}
.hero h1{font-family:var(--fd);font-size:38px;font-weight:900;color:#fff;margin-bottom:10px;}
.hero p{color:rgba(255,255,255,.55);font-size:15px;}

.coord-row{display:flex;gap:14px;align-items:center;padding:12px 0;border-bottom:1px solid var(--sd-border);}
.coord-row:last-child{border-bottom:none;}
.coord-ico{width:42px;height:42px;background:var(--sd-ol);border-radius:12px;display:flex;align-items:center;justify-content:center;color:var(--sd-orange);font-size:18px;flex-shrink:0;}
.coord-lbl{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--sd-muted);margin-bottom:2px;}
.coord-val{font-size:14px;font-weight:700;color:var(--sd-text);}
.coord-val a{color:var(--sd-orange);text-decoration:none;}

.delay-row{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--sd-border);font-size:13px;}
.delay-row:last-child{border-bottom:none;}

.ferr{display:flex;align-items:flex-start;gap:6px;margin-top:6px;font-size:12px;color:var(--sd-red);font-weight:600;background:#fff5f5;padding:6px 10px;border-radius:8px;border-left:3px solid var(--sd-red);}

@media(max-width:576px){
  .pub-nav{padding:0 16px;}
  .hero h1{font-size:26px;}
  .hero{padding:36px 0 40px;}
  .pub-nav-links{display:none;}
}
</style>
</head>
<body style="background:var(--sd-bg);">

<!-- Topbar publique -->
<nav class="pub-nav">
  <a href="<?=$bp?>index.php" class="pub-brand">Swift<span>Drop</span></a>
  <div class="pub-nav-links d-flex align-items-center gap-2">
    <a href="<?=$bp?>pages/faq.php" class="sd-nav-link">FAQ</a>
    <a href="<?=$bp?>pages/tarifs.php" class="sd-nav-link">Tarifs</a>
    <a href="<?=$bp?>pages/apropos.php" class="sd-nav-link">À propos</a>
  </div>
  <div class="d-flex align-items-center gap-2">
    <a href="<?=$bp?>auth/login.php"
       style="display:inline-flex;align-items:center;gap:6px;padding:9px 16px;border-radius:10px;background:var(--sd-ol);color:var(--sd-orange);font-size:13px;font-weight:700;text-decoration:none;">
      <i class="bi bi-box-arrow-in-right"></i><span class="d-none d-sm-inline">Connexion</span>
    </a>
    <a href="<?=$bp?>auth/register_client.php"
       style="display:inline-flex;align-items:center;gap:6px;padding:9px 16px;border-radius:10px;background:var(--sd-orange);color:#fff;font-size:13px;font-weight:700;text-decoration:none;">
      <i class="bi bi-person-plus"></i><span class="d-none d-sm-inline">S'inscrire</span>
    </a>
  </div>
</nav>

<!-- Hero -->
<div class="hero">
  <div class="container text-center">
    <span class="badge-sd b-orange mb-3">Support client</span>
    <h1>Contactez-nous</h1>
    <p style="max-width:440px;margin:0 auto;">
      Notre équipe est disponible <strong style="color:#fff;">Lun–Sam 8h–20h</strong> à Parakou.
      Réponse garantie sous 2 heures ouvrées.
    </p>
  </div>
</div>

<!-- Contenu -->
<div class="container py-5">
<div class="row g-4">

  <!-- Colonne gauche : coordonnées + délais -->
  <div class="col-lg-4">

    <!-- Coordonnées -->
    <div class="sd-card sd-card-body mb-4">
      <h2 style="font-size:16px;font-weight:700;margin-bottom:16px;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-info-circle-fill" style="color:var(--sd-orange);"></i>Nos coordonnées
      </h2>

      <div class="coord-row">
        <div class="coord-ico"><i class="bi bi-telephone-fill"></i></div>
        <div>
          <div class="coord-lbl">Téléphone</div>
          <div class="coord-val"><a href="tel:+22901970000000">01 97 00 00 00</a></div>
        </div>
      </div>

      <div class="coord-row">
        <div class="coord-ico"><i class="bi bi-whatsapp"></i></div>
        <div>
          <div class="coord-lbl">WhatsApp</div>
          <div class="coord-val"><a href="https://wa.me/22901970000000" target="_blank">01 97 00 00 00</a></div>
        </div>
      </div>

      <div class="coord-row">
        <div class="coord-ico"><i class="bi bi-envelope-fill"></i></div>
        <div>
          <div class="coord-lbl">Email</div>
          <div class="coord-val"><a href="mailto:contact@swiftdrop.bj">contact@swiftdrop.bj</a></div>
        </div>
      </div>

      <div class="coord-row">
        <div class="coord-ico"><i class="bi bi-geo-alt-fill"></i></div>
        <div>
          <div class="coord-lbl">Adresse</div>
          <div class="coord-val">Parakou, République du Bénin</div>
        </div>
      </div>

      <div class="coord-row">
        <div class="coord-ico"><i class="bi bi-clock-fill"></i></div>
        <div>
          <div class="coord-lbl">Horaires</div>
          <div class="coord-val">Lun–Sam · 8h00 – 20h00</div>
        </div>
      </div>
    </div>

    <!-- Délais de réponse -->
    <div class="sd-card sd-card-body mb-4">
      <h2 style="font-size:16px;font-weight:700;margin-bottom:14px;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-lightning-fill" style="color:var(--sd-orange);"></i>Délais de réponse
      </h2>
      <?php foreach([
        ['bi-chat-text',   'Formulaire',   '&lt; 2 h',  'b-green'],
        ['bi-telephone',   'Par téléphone','Immédiat',  'b-green'],
        ['bi-whatsapp',    'WhatsApp',     '&lt; 1 h',  'b-green'],
        ['bi-envelope',    'Email',        '&lt; 4 h',  'b-blue'],
      ] as [$ico,$lbl,$val,$badge]): ?>
      <div class="delay-row">
        <div style="display:flex;align-items:center;gap:8px;font-weight:600;">
          <i class="bi <?=$ico?>" style="color:var(--sd-orange);font-size:15px;width:18px;"></i>
          <?=$lbl?>
        </div>
        <span class="badge-sd <?=$badge?>" style="font-size:11px;"><?=$val?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Info urgence -->
    <div class="sd-alert al-blue">
      <i class="bi bi-exclamation-circle-fill"></i>
      <span>Pour une livraison en cours avec problème urgent, appelez directement le <strong>01 97 00 00 00</strong>.</span>
    </div>

  </div>

  <!-- Colonne droite : formulaire -->
  <div class="col-lg-8">
    <div class="sd-card sd-card-body">

      <h2 style="font-size:18px;font-weight:700;margin-bottom:6px;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-send-fill" style="color:var(--sd-orange);"></i>Envoyer un message
      </h2>
      <p style="font-size:13px;color:var(--sd-muted);margin-bottom:24px;">
        Remplissez le formulaire ci-dessous, nous vous répondrons rapidement.
      </p>

      <?php if($success): ?>
      <div class="sd-alert al-success mb-4">
        <i class="bi bi-check-circle-fill"></i>
        <span><?=e($success)?></span>
      </div>
      <?php endif; ?>

      <?php if(!empty($errors)): ?>
      <div class="sd-alert al-error mb-4">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span><?=count($errors)?> erreur<?=count($errors)>1?'s':''?> à corriger.</span>
      </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <div class="row g-3">

          <!-- Nom -->
          <div class="col-md-6">
            <label class="sd-label req">Nom complet</label>
            <div class="iw">
              <i class="bi bi-person-fill iico"></i>
              <input type="text" name="nom"
                     class="sd-input <?=isset($errors['nom'])?'is-invalid':''?>"
                     placeholder="Ex : Koffi ADAM"
                     value="<?=e($old['nom']??'')?>">
            </div>
            <?php if(isset($errors['nom'])): ?>
            <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['nom'])?></div>
            <?php endif; ?>
          </div>

          <!-- Téléphone -->
          <div class="col-md-6">
            <label class="sd-label req">Téléphone</label>
            <div class="iw">
              <i class="bi bi-telephone-fill iico"></i>
              <input type="tel" name="tel" id="inp-tel"
                     class="sd-input <?=isset($errors['tel'])?'is-invalid':''?>"
                     placeholder="0197123456"
                     value="<?=e($old['tel']??'')?>"
                     maxlength="10" inputmode="numeric">
            </div>
            <?php if(isset($errors['tel'])): ?>
            <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['tel'])?></div>
            <?php else: ?>
            <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">Format : 01XXXXXXXX (10 chiffres)</div>
            <?php endif; ?>
          </div>

          <!-- Email -->
          <div class="col-12">
            <label class="sd-label">Email <small class="text-muted fw-normal">(optionnel)</small></label>
            <div class="iw">
              <i class="bi bi-envelope-fill iico"></i>
              <input type="email" name="email"
                     class="sd-input <?=isset($errors['email'])?'is-invalid':''?>"
                     placeholder="votre@email.com"
                     value="<?=e($old['email']??'')?>">
            </div>
            <?php if(isset($errors['email'])): ?>
            <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['email'])?></div>
            <?php endif; ?>
          </div>

          <!-- Sujet -->
          <div class="col-12">
            <label class="sd-label req">Sujet</label>
            <div class="iw">
              <i class="bi bi-tag-fill iico"></i>
              <select name="sujet"
                      class="sd-input <?=isset($errors['sujet'])?'is-invalid':''?>"
                      style="padding-left:46px;">
                <option value="">— Sélectionnez un sujet —</option>
                <?php foreach([
                  'Problème de commande',
                  'Question sur les tarifs',
                  'Problème de paiement',
                  'Devenir livreur',
                  'Partenariat commerce',
                  'Signalement / Litige',
                  'Autre',
                ] as $s): ?>
                <option value="<?=$s?>" <?=($old['sujet']??'')===$s?'selected':''?>><?=$s?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php if(isset($errors['sujet'])): ?>
            <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['sujet'])?></div>
            <?php endif; ?>
          </div>

          <!-- Message -->
          <div class="col-12">
            <label class="sd-label req">Message</label>
            <textarea name="message"
                      class="sd-input <?=isset($errors['message'])?'is-invalid':''?>"
                      rows="5"
                      placeholder="Décrivez votre demande en détail…"
                      style="height:auto;resize:vertical;"><?=e($old['message']??'')?></textarea>
            <?php if(isset($errors['message'])): ?>
            <div class="ferr"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['message'])?></div>
            <?php else: ?>
            <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">Minimum 10 caractères</div>
            <?php endif; ?>
          </div>

        </div>

        <div class="mt-4 d-flex align-items-center gap-3 flex-wrap">
          <button type="submit" class="btn-sd btn-primary-sd">
            <i class="bi bi-send-fill"></i>Envoyer le message
          </button>
          <span style="font-size:12px;color:var(--sd-muted);">
            <i class="bi bi-shield-check me-1" style="color:var(--sd-green);"></i>
            Vos données sont protégées et ne seront jamais partagées.
          </span>
        </div>

      </form>
    </div>
  </div>

</div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?=$bp?>assets/js/swiftdrop.js"></script>
<script>
// Téléphone — 10 chiffres, commence par 01, pas d'espaces
const tel = document.getElementById('inp-tel');
if(tel){
  tel.addEventListener('input', function(){
    this.value = this.value.replace(/\D/g,'').slice(0,10);
  });
  tel.addEventListener('keypress', function(e){
    if(!/[0-9]/.test(e.key)) e.preventDefault();
  });
}
</script>
</body>
</html>