<?php
$bp='../'; $active_page='parametres';
require_once '../includes/db.php'; guard();
$page_title='Paramètres — SwiftDrop';
$u=me(); $db=getDB();

$success=''; $errors=[];

// ── Traitement POST ───────────────────────────────────────
if($_SERVER['REQUEST_METHOD']==='POST'){
    $action = $_POST['action'] ?? '';

    // ── 1. Modifier infos personnelles ──────────────────
    if($action==='infos'){
        $nom   = trim($_POST['nom']   ?? '');
        $email = trim($_POST['email'] ?? '');

        if(!$nom || strlen($nom)<3)
            $errors['nom'] = 'Le nom doit contenir au moins 3 caractères.';
        if($email && !filter_var($email,FILTER_VALIDATE_EMAIL))
            $errors['email'] = 'Email invalide.';

        // Vérifier doublon email
        if($email && empty($errors['email'])){
            $c=$db->prepare("SELECT id FROM users WHERE email=? AND id!=? LIMIT 1");
            $c->bind_param('si',$email,$u['id']); $c->execute();
            if($c->get_result()->num_rows>0) $errors['email']='Email déjà utilisé.';
            $c->close();
        }

        if(empty($errors)){
            $s=$db->prepare("UPDATE users SET nom=?, email=? WHERE id=?");
            $s->bind_param('ssi',$nom,$email,$u['id']); $s->execute(); $s->close();
            // Rafraîchir la session
            $_SESSION['user']['nom']   = $nom;
            $_SESSION['user']['email'] = $email;
            $success = 'Informations mises à jour.';
        }
    }

    // ── 2. Changer mot de passe ─────────────────────────
    if($action==='password'){
        $ancien = $_POST['ancien']   ?? '';
        $new_pw = $_POST['new_pw']   ?? '';
        $conf   = $_POST['confirm']  ?? '';

        $row=$db->query("SELECT mot_de_passe FROM users WHERE id={$u['id']} LIMIT 1")->fetch_assoc();
        if(!password_verify($ancien,$row['mot_de_passe']))
            $errors['ancien'] = 'Mot de passe actuel incorrect.';
        elseif(strlen($new_pw)<8)
            $errors['new_pw'] = 'Nouveau mot de passe : 8 caractères minimum.';
        elseif(!preg_match('/[A-Za-z]/',$new_pw)||!preg_match('/[0-9]/',$new_pw))
            $errors['new_pw'] = 'Le mot de passe doit contenir lettres et chiffres.';
        elseif($new_pw!==$conf)
            $errors['confirm'] = 'Les mots de passe ne correspondent pas.';

        if(empty($errors)){
            $hash=password_hash($new_pw,PASSWORD_BCRYPT);
            $db->query("UPDATE users SET mot_de_passe='$hash' WHERE id={$u['id']}");
            $success = 'Mot de passe modifié avec succès.';
        }
    }

    // ── 3. Changer Mobile Money ─────────────────────────
    if($action==='momo'){
        $momo=trim($_POST['numero_momo']??'');
        $momo_clean=preg_replace('/\s+/','',$momo);
        if(!preg_match('/^\d{8}$/',$momo_clean))
            $errors['momo']='Numéro invalide — 8 chiffres requis.';

        if(empty($errors)){
            $s=$db->prepare("UPDATE users SET numero_momo=? WHERE id=?");
            $s->bind_param('si',$momo,$u['id']); $s->execute(); $s->close();
            $_SESSION['user']['numero_momo']=$momo;
            $success='Numéro Mobile Money mis à jour.';
        }
    }

    // ── 4. Changer photo de profil ──────────────────────
    if($action==='photo'){
        if(!empty($_FILES['photo']['tmp_name'])){
            $photo=uploadFile('photo','../assets/img/users/','user',['jpg','jpeg','png','webp'],3000000);
            if($photo){
                $db->query("UPDATE users SET photo='$photo' WHERE id={$u['id']}");
                $_SESSION['user']['photo']=$photo;
                $success='Photo de profil mise à jour.';
            } else {
                $errors['photo']='Erreur upload. Format JPG/PNG/WEBP, max 3 Mo.';
            }
        }
    }

    // Recharger les données utilisateur
    $u=getDB()->query("SELECT * FROM users WHERE id={$u['id']} LIMIT 1")->fetch_assoc();
    $_SESSION['user']=$u;
}

require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 style="font-size:24px;margin-bottom:2px;">Paramètres</h1>
    <p class="text-muted" style="font-size:14px;">Gérez votre compte et vos préférences</p>
  </div>
</div>

<?php if($success): ?>
<div class="sd-alert al-success mb-4"><i class="bi bi-check-circle-fill"></i><span><?=e($success)?></span></div>
<?php endif; ?>

<div class="row g-4">
<div class="col-lg-8">

  <!-- ── SECTION : Informations personnelles ── -->
  <div class="sd-card mb-4">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <h2 style="font-size:15px;margin:0;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-person-fill" style="color:var(--sd-orange);"></i>Informations personnelles
      </h2>
    </div>
    <div class="sd-card-body">
      <form method="POST">
        <input type="hidden" name="action" value="infos">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="sd-label req">Nom complet</label>
            <input type="text" name="nom" class="sd-input <?=isset($errors['nom'])?'is-invalid':''?>"
                   value="<?=e($u['nom'])?>" required>
            <?php if(isset($errors['nom'])): ?>
            <div class="invalid-feedback d-block" style="font-size:12px;color:var(--sd-red);margin-top:4px;"><?=e($errors['nom'])?></div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="sd-label">Email <small class="text-muted fw-normal">(optionnel)</small></label>
            <input type="email" name="email" class="sd-input <?=isset($errors['email'])?'is-invalid':''?>"
                   value="<?=e($u['email']??'')?>" placeholder="votre@email.com">
            <?php if(isset($errors['email'])): ?>
            <div class="invalid-feedback d-block" style="font-size:12px;color:var(--sd-red);margin-top:4px;"><?=e($errors['email'])?></div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="sd-label">Téléphone</label>
            <input type="text" class="sd-input" value="<?=e($u['telephone'])?>" disabled
                   style="background:var(--sd-bg);cursor:not-allowed;opacity:.7;">
            <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">
              <i class="bi bi-lock me-1"></i>Contact le support pour modifier votre numéro.
            </div>
          </div>
          <div class="col-md-6">
            <label class="sd-label">Rôle</label>
            <input type="text" class="sd-input" value="<?=ucfirst($u['role'])?>" disabled
                   style="background:var(--sd-bg);cursor:not-allowed;opacity:.7;">
          </div>
        </div>
        <div class="mt-3">
          <button type="submit" class="btn-sd btn-primary-sd btn-sm-sd">
            <i class="bi bi-check2"></i>Enregistrer
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ── SECTION : Mot de passe ── -->
  <div class="sd-card mb-4">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <h2 style="font-size:15px;margin:0;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-lock-fill" style="color:var(--sd-orange);"></i>Changer le mot de passe
      </h2>
    </div>
    <div class="sd-card-body">
      <form method="POST">
        <input type="hidden" name="action" value="password">
        <div class="row g-3">
          <div class="col-12">
            <label class="sd-label req">Mot de passe actuel</label>
            <div style="position:relative;">
              <input type="password" name="ancien" id="pw-old"
                     class="sd-input <?=isset($errors['ancien'])?'is-invalid':''?>"
                     placeholder="••••••••" autocomplete="current-password">
              <button type="button" onclick="togglePw('pw-old','ico-old')"
                      style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--sd-muted);font-size:17px;">
                <i class="bi bi-eye" id="ico-old"></i>
              </button>
            </div>
            <?php if(isset($errors['ancien'])): ?>
            <div style="font-size:12px;color:var(--sd-red);margin-top:4px;"><?=e($errors['ancien'])?></div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="sd-label req">Nouveau mot de passe</label>
            <div style="position:relative;">
              <input type="password" name="new_pw" id="pw-new"
                     class="sd-input <?=isset($errors['new_pw'])?'is-invalid':''?>"
                     placeholder="Min. 8 caractères" autocomplete="new-password">
              <button type="button" onclick="togglePw('pw-new','ico-new')"
                      style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--sd-muted);font-size:17px;">
                <i class="bi bi-eye" id="ico-new"></i>
              </button>
            </div>
            <?php if(isset($errors['new_pw'])): ?>
            <div style="font-size:12px;color:var(--sd-red);margin-top:4px;"><?=e($errors['new_pw'])?></div>
            <?php else: ?>
            <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">8 caractères min., lettres + chiffres</div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="sd-label req">Confirmer</label>
            <div style="position:relative;">
              <input type="password" name="confirm" id="pw-conf"
                     class="sd-input <?=isset($errors['confirm'])?'is-invalid':''?>"
                     placeholder="Répétez" autocomplete="new-password">
              <button type="button" onclick="togglePw('pw-conf','ico-conf')"
                      style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--sd-muted);font-size:17px;">
                <i class="bi bi-eye" id="ico-conf"></i>
              </button>
            </div>
            <?php if(isset($errors['confirm'])): ?>
            <div style="font-size:12px;color:var(--sd-red);margin-top:4px;"><?=e($errors['confirm'])?></div>
            <?php endif; ?>
          </div>
        </div>
        <div class="mt-3">
          <button type="submit" class="btn-sd btn-primary-sd btn-sm-sd">
            <i class="bi bi-shield-check"></i>Mettre à jour
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ── SECTION : Mobile Money ── -->
  <div class="sd-card mb-4">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <h2 style="font-size:15px;margin:0;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-phone-fill" style="color:var(--sd-orange);"></i>Mobile Money
      </h2>
    </div>
    <div class="sd-card-body">
      <form method="POST">
        <input type="hidden" name="action" value="momo">
        <div style="max-width:320px;">
          <label class="sd-label req">Numéro Mobile Money</label>
          <input type="tel" name="numero_momo" id="inp-momo"
                 class="sd-input <?=isset($errors['momo'])?'is-invalid':''?>"
                 value="<?=e($u['numero_momo']??'')?>"
                 placeholder="01 97 12 34 56">
          <?php if(isset($errors['momo'])): ?>
          <div style="font-size:12px;color:var(--sd-red);margin-top:4px;"><?=e($errors['momo'])?></div>
          <?php else: ?>
          <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">
            Format : 01 XX XX XX XX — MTN MoMo, Moov Money ou Celtiis Cash
          </div>
          <?php endif; ?>
        </div>
        <div class="mt-3">
          <button type="submit" class="btn-sd btn-primary-sd btn-sm-sd">
            <i class="bi bi-check2"></i>Enregistrer
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ── SECTION : Sécurité ── -->
  <div class="sd-card">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <h2 style="font-size:15px;margin:0;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-shield-fill" style="color:var(--sd-orange);"></i>Sécurité du compte
      </h2>
    </div>
    <div class="sd-card-body">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
        <div>
          <div style="font-weight:600;font-size:14px;">Vérification du numéro</div>
          <div style="font-size:12px;color:var(--sd-muted);">Votre numéro de téléphone</div>
        </div>
        <?php if($u['telephone_verifie']): ?>
        <span class="badge-sd b-green"><i class="bi bi-check-circle me-1"></i>Vérifié</span>
        <?php else: ?>
        <span class="badge-sd b-red"><i class="bi bi-x-circle me-1"></i>Non vérifié</span>
        <?php endif; ?>
      </div>
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
          <div style="font-weight:600;font-size:14px;">Déconnexion</div>
          <div style="font-size:12px;color:var(--sd-muted);">Se déconnecter de tous les appareils</div>
        </div>
        <a href="<?=$bp?>auth/logout.php" class="btn-sd btn-danger-sd btn-sm-sd"
           onclick="return confirm('Confirmer la déconnexion ?')">
          <i class="bi bi-box-arrow-left"></i>Se déconnecter
        </a>
      </div>
    </div>
  </div>

</div>

<!-- ── Colonne droite : Photo + Infos compte ── -->
<div class="col-lg-4">

  <!-- Photo de profil -->
  <div class="sd-card mb-4">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <h2 style="font-size:15px;margin:0;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-camera-fill" style="color:var(--sd-orange);"></i>Photo de profil
      </h2>
    </div>
    <div class="sd-card-body text-center">
      <!-- Avatar actuel -->
      <div style="width:90px;height:90px;border-radius:50%;background:var(--sd-orange);color:#fff;font-size:36px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;overflow:hidden;border:3px solid var(--sd-ol);" id="avatar-preview">
        <?php if(!empty($u['photo'])&&$u['photo']!=='default.png'): ?>
          <img src="<?=$bp?>assets/img/users/<?=e($u['photo'])?>" style="width:100%;height:100%;object-fit:cover;" alt="" id="ava-img">
        <?php else: ?>
          <span id="ava-letter"><?=strtoupper(substr($u['nom'],0,1))?></span>
        <?php endif; ?>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="photo">
        <input type="file" id="inp-photo" name="photo" accept="image/*" class="d-none"
               onchange="previewPhoto(this)">
        <button type="button" class="btn-sd btn-ghost-sd btn-sm-sd w-100 mb-2"
                onclick="document.getElementById('inp-photo').click()">
          <i class="bi bi-upload"></i>Choisir une photo
        </button>
        <button type="submit" class="btn-sd btn-primary-sd btn-sm-sd w-100" id="btn-upload" style="display:none;">
          <i class="bi bi-check2"></i>Enregistrer
        </button>
        <?php if(isset($errors['photo'])): ?>
        <div style="font-size:12px;color:var(--sd-red);margin-top:4px;"><?=e($errors['photo'])?></div>
        <?php endif; ?>
      </form>
      <p style="font-size:11px;color:var(--sd-muted);margin-top:8px;">JPG, PNG · Max 3 Mo</p>
    </div>
  </div>

  <!-- Récapitulatif compte -->
  <div class="sd-card">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <h2 style="font-size:15px;margin:0;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-info-circle-fill" style="color:var(--sd-orange);"></i>Mon compte
      </h2>
    </div>
    <div class="sd-card-body">
      <?php
      $rows=[
        ['Identifiant',  '#'.$u['id']],
        ['Rôle',         ucfirst($u['role'])],
        ['Inscription',  date('d/m/Y',strtotime($u['created_at']))],
        ['Statut',       ucfirst(str_replace('_',' ',$u['statut']))],
        ['Téléphone',    $u['telephone']],
        ['Mobile Money', $u['numero_momo']??'—'],
      ];
      foreach($rows as [$lbl,$val]):?>
      <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--sd-border);font-size:13px;">
        <span style="color:var(--sd-muted);"><?=e($lbl)?></span>
        <span style="font-weight:600;"><?=e($val)?></span>
      </div>
      <?php endforeach;?>

      <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;font-size:13px;">
        <span style="color:var(--sd-muted);">Numéro vérifié</span>
        <?php if($u['telephone_verifie']): ?>
        <span class="badge-sd b-green" style="font-size:10px;"><i class="bi bi-check-circle me-1"></i>Oui</span>
        <?php else: ?>
        <span class="badge-sd b-red" style="font-size:10px;"><i class="bi bi-x-circle me-1"></i>Non</span>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>
</div>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php'; ?>

<script>
function togglePw(id, ico){
  const inp=document.getElementById(id), i=document.getElementById(ico);
  const h=inp.type==='password';
  inp.type=h?'text':'password';
  i.className=h?'bi bi-eye-slash':'bi bi-eye';
}

function previewPhoto(input){
  const f=input.files[0]; if(!f) return;
  const r=new FileReader();
  r.onload=e=>{
    const av=document.getElementById('avatar-preview');
    av.innerHTML=`<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;" alt="">`;
  };
  r.readAsDataURL(f);
  document.getElementById('btn-upload').style.display='block';
}

// Format téléphone MoMo
const momoInp=document.getElementById('inp-momo');
if(momoInp){
  momoInp.addEventListener('input',function(){
    let v=this.value.replace(/\D/g,'').slice(0,10);
    this.value=v;
  });
}
</script>