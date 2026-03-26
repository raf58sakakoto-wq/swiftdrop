<?php
$bp='../'; $active_page='nouvelle_demande';
require_once '../includes/db.php'; guard();
require_once '../includes/horaires.php';
$page_title='Nouvelle demande — SwiftDrop';
$u=me();
$errors=[];
$old=$_POST;

if($_SERVER['REQUEST_METHOD']==='POST'){

    $lieu_enl   = trim($_POST['lieu_enlevement']   ?? '');
    $rep_enl    = trim($_POST['repere_enlevement']  ?? '');
    $tel_enl    = preg_replace('/\s+/','',trim($_POST['tel_enlevement'] ?? ''));
    $lieu_liv   = trim($_POST['lieu_livraison']     ?? '');
    $rep_liv    = trim($_POST['repere_livraison']   ?? '');
    $tel_dest   = preg_replace('/\s+/','',trim($_POST['tel_destinataire'] ?? ''));
    $desc_colis = trim($_POST['description_colis']  ?? '');
    $nb_art     = max(1,(int)($_POST['nb_articles'] ?? 1));
    $type_svc   = in_array($_POST['type_service']??'',['classique','transporteur'])
                    ? $_POST['type_service'] : 'classique';
    $montant    = (float)($_POST['montant'] ?? 0);
    $nom_trans  = trim($_POST['nom_transporteur'] ?? '');
    $gare_dep   = trim($_POST['gare_depot']       ?? '');

    // Validations
    if(!$lieu_enl)
        $errors['lieu_enl'] = 'Le lieu d\'enlèvement est obligatoire.';
    if(!$lieu_liv)
        $errors['lieu_liv'] = 'Le lieu de livraison est obligatoire.';
    if(!$tel_dest)
        $errors['tel_dest'] = 'Le téléphone du destinataire est obligatoire.';
    elseif(!preg_match('/^01\d{8}$/',$tel_dest))
        $errors['tel_dest'] = 'Numéro invalide — 10 chiffres commençant par 01. Exemple : 0197123456.';
    if($tel_enl && !preg_match('/^01\d{8}$/',$tel_enl))
        $errors['tel_enl'] = 'Numéro invalide — 10 chiffres commençant par 01.';
    if($montant < 500)
        $errors['montant'] = 'Le montant minimum est de 500 F CFA.';
    if(!$desc_colis)
        $errors['desc_colis'] = 'Décrivez brièvement le contenu du colis.';

    if(empty($errors)){
        $photo_colis = uploadFile('photo_colis','../assets/img/colis/','colis',['jpg','jpeg','png','webp'],4000000);
        $ref         = 'PAK-'.date('Y').'-'.str_pad(rand(1,9999),4,'0',STR_PAD_LEFT);
        $code_val    = str_pad(rand(1000,9999),4,'0',STR_PAD_LEFT);
        // Calcul avec supplément nuit
        $calc        = calculerMontant($montant);
        $commission  = $calc['commission'];
        $montant_tot = $calc['total'];
        $heure_nuit  = $calc['heure_nuit'];
        $suppl_nuit  = $calc['supplement_nuit'];
        $db          = getDB();

        $s = $db->prepare(
            "INSERT INTO commandes
             (reference,client_id,lieu_enlevement,repere_enlevement,tel_enlevement,
              lieu_livraison,repere_livraison,tel_destinataire,
              description_colis,nb_articles,photo_colis,
              type_service,montant,commission,heure_nuit,supplement_nuit,code_validation)
             VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        if(!$s){
            $errors['global'] = 'Erreur technique : '.$db->error;
        } else {
            $s->bind_param(
                'sisssssssiisddids',
                $ref,$u['id'],
                $lieu_enl,$rep_enl,$tel_enl,
                $lieu_liv,$rep_liv,$tel_dest,
                $desc_colis,$nb_art,$photo_colis,
                $type_svc,$montant_tot,$commission,
                $heure_nuit,$suppl_nuit,$code_val
            );
            if($s->execute()){
                $cmd_id = $db->insert_id;
                $s->close();
                header("Location: paiement.php?id=$cmd_id"); exit;
            }
            $errors['global'] = 'Erreur lors de l\'enregistrement : '.$s->error;
            $s->close();
        }
    }
}

require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<!-- En-tête -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <a href="dashboard.php" style="font-size:13px;color:var(--sd-muted);text-decoration:none;">
      <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
    <h1 style="font-size:24px;margin:6px 0 2px;">Nouvelle demande</h1>
    <p style="font-size:13px;color:var(--sd-muted);margin:0;">Renseignez les informations de votre livraison</p>
  </div>
</div>

<?php if(!empty($errors['global'])): ?>
<div class="sd-alert al-error mb-4">
  <i class="bi bi-exclamation-triangle-fill"></i>
  <span><?=e($errors['global'])?></span>
</div>
<?php endif; ?>

<?php if(count($errors)>1 || (count($errors)===1 && !isset($errors['global']))): ?>
<div class="sd-alert al-error mb-4">
  <i class="bi bi-exclamation-circle-fill"></i>
  <span><?=count($errors)?> erreur<?=count($errors)>1?'s':''?> à corriger avant de continuer.</span>
</div>
<?php endif; ?>

<!-- Bannière horaire nuit -->
<?php
require_once '../includes/horaires.php';
$nuit = estNuit();
?>
<?php if($nuit): ?>
<div class="sd-alert mb-4" style="background:#1a1a2e;border:1.5px solid #F45B1A;color:#fff;display:flex;align-items:flex-start;gap:12px;">
  <span style="font-size:22px;flex-shrink:0;">🌙</span>
  <div>
    <div style="font-weight:700;font-size:14px;margin-bottom:4px;">Service de nuit actif</div>
    <div style="font-size:13px;opacity:.85;">
      Un supplément de <strong>+<?=number_format(SUPPLEMENT_NUIT,0,',',' ')?> F CFA</strong> est appliqué entre 22h00 et 6h00 pour les livraisons de nuit.
      Ce montant est ajouté automatiquement à votre commande.
    </div>
  </div>
</div>
<?php else: ?>
<div class="sd-alert al-success mb-4" style="font-size:13px;">
  <i class="bi bi-sun me-2"></i>
  <span><?=infoHoraires()?></span>
</div>
<?php endif; ?>

<!-- Type de service -->
<div class="sd-card mb-4">
  <div class="sd-card-body" style="padding:16px;">
    <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);margin-bottom:10px;letter-spacing:.05em;">Type de service</div>
    <div class="d-flex gap-2" id="svc-tabs">
      <button type="button" class="btn-sd btn-primary-sd" id="tab-classic"
              onclick="setTab('classique')" style="flex:1;">
        <i class="bi bi-box-seam"></i>Livraison classique
      </button>
      <button type="button" class="btn-sd btn-outline-sd" id="tab-transport"
              onclick="setTab('transporteur')" style="flex:1;">
        <i class="bi bi-truck"></i>Récupération transporteur
      </button>
    </div>
  </div>
</div>

<form method="POST" enctype="multipart/form-data" style="max-width:680px;">
  <input type="hidden" name="type_service" id="type_service"
         value="<?=e($old['type_service']??'classique')?>">

  <!-- ── ENLÈVEMENT ── -->
  <div class="sd-card mb-3">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <div class="d-flex align-items-center gap-2">
        <div style="width:36px;height:36px;background:var(--sd-ol);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--sd-orange);font-size:18px;">
          <i class="bi bi-circle-fill" style="font-size:10px;"></i>
        </div>
        <h3 style="font-size:15px;margin:0;font-weight:700;">Point d'enlèvement</h3>
      </div>
    </div>
    <div class="sd-card-body">
      <div class="row g-3">

        <div class="col-12">
          <label class="sd-label req">Lieu d'enlèvement</label>
          <div class="iw">
            <i class="bi bi-geo-alt iico"></i>
            <input type="text" name="lieu_enlevement"
                   class="sd-input <?=isset($errors['lieu_enl'])?'is-invalid':''?>"
                   placeholder="Ex : Grand marché de Parakou"
                   value="<?=e($old['lieu_enlevement']??'')?>" required>
          </div>
          <?php if(isset($errors['lieu_enl'])): ?>
          <div class="ferr-inline"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['lieu_enl'])?></div>
          <?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sd-label">Point de repère <small class="fw-normal text-muted">(important à Parakou)</small></label>
          <div class="iw">
            <i class="bi bi-signpost iico"></i>
            <input type="text" name="repere_enlevement" class="sd-input"
                   placeholder="Ex : Face à la pharmacie Centrale, côté nord"
                   value="<?=e($old['repere_enlevement']??'')?>">
          </div>
        </div>

        <div class="col-12">
          <label class="sd-label">Téléphone sur place</label>
          <div class="iw">
            <i class="bi bi-telephone iico"></i>
            <input type="tel" name="tel_enlevement" id="inp-tel-enl"
                   class="sd-input <?=isset($errors['tel_enl'])?'is-invalid':''?>"
                   placeholder="01XXXXXXXXXX"
                   value="<?=e($old['tel_enlevement']??'')?>"
                   maxlength="10" inputmode="numeric">
          </div>
          <?php if(isset($errors['tel_enl'])): ?>
          <div class="ferr-inline"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['tel_enl'])?></div>
          <?php else: ?>
          <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">Format : 01XXXXXXXX — optionnel</div>
          <?php endif; ?>
        </div>

      </div>
    </div>
  </div>

  <!-- ── LIVRAISON ── -->
  <div class="sd-card mb-3">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <div class="d-flex align-items-center gap-2">
        <div style="width:36px;height:36px;background:var(--sd-gl);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--sd-green);font-size:18px;">
          <i class="bi bi-geo-alt-fill"></i>
        </div>
        <h3 style="font-size:15px;margin:0;font-weight:700;">Point de livraison</h3>
      </div>
    </div>
    <div class="sd-card-body">
      <div class="row g-3">

        <div class="col-12">
          <label class="sd-label req">Lieu de livraison</label>
          <div class="iw">
            <i class="bi bi-geo-alt-fill iico"></i>
            <input type="text" name="lieu_livraison"
                   class="sd-input <?=isset($errors['lieu_liv'])?'is-invalid':''?>"
                   placeholder="Ex : Quartier Zongo, Parakou"
                   value="<?=e($old['lieu_livraison']??'')?>" required>
          </div>
          <?php if(isset($errors['lieu_liv'])): ?>
          <div class="ferr-inline"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['lieu_liv'])?></div>
          <?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sd-label">Point de repère</label>
          <div class="iw">
            <i class="bi bi-signpost-split iico"></i>
            <input type="text" name="repere_livraison" class="sd-input"
                   placeholder="Ex : Derrière la grande mosquée, maison bleue"
                   value="<?=e($old['repere_livraison']??'')?>">
          </div>
        </div>

        <div class="col-12">
          <label class="sd-label req">Téléphone du destinataire</label>
          <div class="iw">
            <i class="bi bi-telephone-fill iico"></i>
            <input type="tel" name="tel_destinataire" id="inp-tel-dest"
                   class="sd-input <?=isset($errors['tel_dest'])?'is-invalid':''?>"
                   placeholder="01XXXXXXXXXX"
                   value="<?=e($old['tel_destinataire']??'')?>"
                   maxlength="10" inputmode="numeric" required>
          </div>
          <?php if(isset($errors['tel_dest'])): ?>
          <div class="ferr-inline"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['tel_dest'])?></div>
          <?php else: ?>
          <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">Format : 01XXXXXXXX — le code OTP lui sera envoyé par SMS</div>
          <?php endif; ?>
        </div>

      </div>
    </div>
  </div>

  <!-- ── BLOC TRANSPORTEUR (masqué par défaut) ── -->
  <div class="sd-card mb-3 <?=($old['type_service']??'')==='transporteur'?'':'d-none'?>" id="bloc-transport">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <div class="d-flex align-items-center gap-2">
        <div style="width:36px;height:36px;background:#fff3e0;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#e65100;font-size:18px;">
          <i class="bi bi-truck"></i>
        </div>
        <h3 style="font-size:15px;margin:0;font-weight:700;">Infos transporteur</h3>
      </div>
    </div>
    <div class="sd-card-body">
      <div class="sd-alert al-blue mb-3" style="padding:12px;">
        <i class="bi bi-info-circle-fill"></i>
        <span style="font-size:13px;">Nous allons récupérer votre colis directement chez le transporteur ou à la gare.</span>
      </div>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="sd-label">Nom du transporteur</label>
          <div class="iw">
            <i class="bi bi-truck iico"></i>
            <input type="text" name="nom_transporteur" class="sd-input"
                   placeholder="Ex : Rapide Nord"
                   value="<?=e($old['nom_transporteur']??'')?>">
          </div>
        </div>
        <div class="col-md-6">
          <label class="sd-label">Gare / Point de dépôt</label>
          <div class="iw">
            <i class="bi bi-building iico"></i>
            <input type="text" name="gare_depot" class="sd-input"
                   placeholder="Ex : Gare routière de Djougou"
                   value="<?=e($old['gare_depot']??'')?>">
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ── COLIS ── -->
  <div class="sd-card mb-3">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <div class="d-flex align-items-center gap-2">
        <div style="width:36px;height:36px;background:var(--sd-bl);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--sd-blue);font-size:18px;">
          <i class="bi bi-box-seam"></i>
        </div>
        <h3 style="font-size:15px;margin:0;font-weight:700;">Détails du colis</h3>
      </div>
    </div>
    <div class="sd-card-body">
      <div class="row g-3">

        <!-- Description -->
        <div class="col-12">
          <label class="sd-label req">Description du contenu</label>
          <div class="iw">
            <i class="bi bi-card-text iico"></i>
            <input type="text" name="description_colis"
                   class="sd-input <?=isset($errors['desc_colis'])?'is-invalid':''?>"
                   placeholder="Ex : Médicaments, vêtements, documents administratifs…"
                   value="<?=e($old['description_colis']??'')?>">
          </div>
          <?php if(isset($errors['desc_colis'])): ?>
          <div class="ferr-inline"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['desc_colis'])?></div>
          <?php else: ?>
          <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">Indiquez le type de contenu pour faciliter la prise en charge</div>
          <?php endif; ?>
        </div>

        <!-- Nombre d'articles -->
        <div class="col-md-6">
          <label class="sd-label req">Nombre d'articles</label>
          <div class="iw">
            <i class="bi bi-layers iico"></i>
            <input type="number" name="nb_articles"
                   class="sd-input"
                   placeholder="1" min="1" max="99"
                   value="<?=e($old['nb_articles']??'1')?>">
          </div>
          <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">Nombre de colis ou d'éléments distincts</div>
        </div>

        <!-- Photo colis -->
        <div class="col-md-6">
          <label class="sd-label">Photo du colis</label>
          <div class="upzone" onclick="document.getElementById('colis_in').click()" id="zone-colis">
            <div style="font-size:28px;" id="colis_prev">📦</div>
            <strong style="font-size:13px;">Ajouter une photo</strong>
            <p style="font-size:11px;color:var(--sd-muted);margin:3px 0 0;">JPG, PNG · Max 4 Mo · Recommandé en cas de litige</p>
            <span class="fname" id="fn-colis"></span>
            <input type="file" id="colis_in" name="photo_colis" accept="image/*" class="d-none">
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- ── MONTANT ── -->
  <div class="sd-card mb-4">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
      <div class="d-flex align-items-center gap-2">
        <div style="width:36px;height:36px;background:var(--sd-gl);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--sd-green);font-size:18px;">
          <i class="bi bi-cash-coin"></i>
        </div>
        <h3 style="font-size:15px;margin:0;font-weight:700;">Tarif de livraison</h3>
      </div>
    </div>
    <div class="sd-card-body">
      <label class="sd-label req">Montant estimé (F CFA)</label>
      <div class="iw">
        <i class="bi bi-cash-coin iico"></i>
        <input type="number" name="montant" id="montant_inp"
               class="sd-input <?=isset($errors['montant'])?'is-invalid':''?>"
               placeholder="Ex : 1800" min="500" step="50"
               value="<?=e($old['montant+']??'')?>"
               oninput="calcPrix()" required>
      </div>
      <?php if(isset($errors['montant'])): ?>
      <div class="ferr-inline"><i class="bi bi-exclamation-circle-fill"></i><?=e($errors['montant'])?></div>
      <?php else: ?>
      <div style="font-size:11px;color:var(--sd-muted);margin-top:4px;">Minimum 500 F · Frais de base 500 F + 150 F/km</div>
      <?php endif; ?>

      <!-- Simulateur prix -->
      <div id="prix-detail" class="mt-3" style="display:none;background:var(--sd-ol);border-radius:12px;padding:14px;">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--sd-muted);margin-bottom:10px;">Détail du paiement</div>
        <div style="display:flex;justify-content:space-between;font-size:13px;padding:5px 0;border-bottom:1px solid var(--sd-om);">
          <span>Montant livraison</span><span id="p-base" style="font-weight:600;">—</span>
        </div>
        <div id="p-nuit-row" style="display:none;justify-content:space-between;font-size:13px;padding:5px 0;border-bottom:1px solid var(--sd-om);color:#e65100;">
          <span>🌙 Supplément nuit (22h–6h)</span><span id="p-nuit" style="font-weight:600;">—</span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:13px;padding:5px 0;border-bottom:1px solid var(--sd-om);color:var(--sd-muted);">
          <span>Commission SwiftDrop (20%)</span><span id="p-comm">—</span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:14px;padding:8px 0 4px;font-weight:700;color:var(--sd-orange);">
          <span>Vous payez</span><span id="p-total">—</span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--sd-muted);">
          <span>Le livreur reçoit</span><span id="p-livreur">—</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Info sécurité -->
  <div class="infobox mb-4">
    <i class="bi bi-shield-check text-orange me-2"></i>
    <span><strong>Paiement sécurisé :</strong> votre argent est bloqué jusqu'à confirmation de livraison par code SMS au destinataire.</span>
  </div>

  <button type="submit" class="btn-sd btn-primary-sd btn-block">
    <i class="bi bi-arrow-right-circle"></i>Continuer vers le paiement
  </button>

</form>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php'; ?>

<style>
.ferr-inline{display:flex;align-items:center;gap:6px;margin-top:6px;font-size:12px;color:var(--sd-red);font-weight:600;background:#fff5f5;padding:6px 10px;border-radius:8px;border-left:3px solid var(--sd-red);}
.ferr-inline i{font-size:12px;flex-shrink:0;}
.upzone{border:2px dashed var(--sd-om);border-radius:14px;padding:16px 14px;text-align:center;background:var(--sd-ol);cursor:pointer;transition:all .2s;}
.upzone:hover{border-color:var(--sd-orange);background:#ffe8da;}
.upzone.ok{border-color:var(--sd-green);background:var(--sd-gl);}
</style>

<script>
// Tabs type service
function setTab(type){
  document.getElementById('type_service').value = type;
  document.getElementById('bloc-transport').classList.toggle('d-none', type==='classique');
  document.getElementById('tab-classic').className   = 'btn-sd '+(type==='classique'?'btn-primary-sd':'btn-outline-sd');
  document.getElementById('tab-transport').className = 'btn-sd '+(type==='transporteur'?'btn-primary-sd':'btn-outline-sd');
}

// Init tabs si retour erreur
(function(){
  const v = document.getElementById('type_service').value;
  if(v==='transporteur') setTab('transporteur');
})();

// Simulateur prix avec supplément nuit
const IS_NUIT    = <?=estNuit()?'true':'false'?>;
const SUPPL_NUIT = <?=SUPPLEMENT_NUIT?>;

function calcPrix(){
  const v = parseFloat(document.getElementById('montant_inp').value) || 0;
  const box = document.getElementById('prix-detail');
  if(v < 500){ box.style.display='none'; return; }

  const suppl = IS_NUIT ? SUPPL_NUIT : 0;
  const total = v +500+ suppl;
  const comm  = Math.round(total * 0.20);

  box.style.display = 'block';
  document.getElementById('p-base').textContent    = v.toLocaleString('fr-FR') + ' F';
  document.getElementById('p-comm').textContent    = comm.toLocaleString('fr-FR') + ' F';
  document.getElementById('p-total').textContent   = total.toLocaleString('fr-FR') + ' F';
  document.getElementById('p-livreur').textContent = (total - comm).toLocaleString('fr-FR') + ' F';

  // Ligne supplément nuit
  const rowNuit = document.getElementById('p-nuit-row');
  if(rowNuit) rowNuit.style.display = IS_NUIT ? 'flex' : 'none';
  const pNuit = document.getElementById('p-nuit');
  if(pNuit) pNuit.textContent = '+' + SUPPL_NUIT.toLocaleString('fr-FR') + ' F';
}
calcPrix();

// Upload photo colis avec aperçu
document.getElementById('colis_in').addEventListener('change', function(){
  const f = this.files[0]; if(!f) return;
  const zone = document.getElementById('zone-colis');
  const fn   = document.getElementById('fn-colis');
  fn.textContent = '✓ ' + f.name;
  zone.classList.add('ok');
  const r = new FileReader();
  r.onload = e => {
    const prev = document.getElementById('colis_prev');
    prev.innerHTML = `<img src="${e.target.result}" style="width:60px;height:60px;object-fit:cover;border-radius:8px;" alt="">`;
  };
  r.readAsDataURL(f);
});

// Numéros de téléphone — 10 chiffres uniquement
['inp-tel-enl','inp-tel-dest'].forEach(id => {
  const el = document.getElementById(id);
  if(!el) return;
  el.addEventListener('input', function(){
    this.value = this.value.replace(/\D/g,'').slice(0,10);
  });
  el.addEventListener('keypress', function(e){
    if(!/[0-9]/.test(e.key)) e.preventDefault();
  });
});
</script>