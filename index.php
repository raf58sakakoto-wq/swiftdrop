<?php
$bp=''; require_once 'includes/db.php';
$page_title='BenitDrop — Livraison rapide à Parakou';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>
<div class="page-wrap">
<div class="page-main">

<!-- HERO -->
<section class="sd-hero">
  <div class="container position-relative" style="z-index:1;">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="badge-sd b-orange mb-4"><i class="bi bi-geo-alt-fill me-1"></i>Pilote actif à Parakou</span>
        <h1 class="hero-title">La livraison<br>rapide, <span>à votre porte</span></h1>
        <p class="hero-sub">Commandez, suivez, recevez. SwiftDrop connecte expéditeurs et livreurs vérifiés à Parakou en moins de 45 minutes.</p>
        <div class="d-flex flex-wrap gap-3">
          <a href="auth/register_client.php" class="btn-sd btn-primary-sd btn-lg-sd">
            <i class="bi bi-box-seam"></i>Je veux envoyer un colis
          </a>
          <a href="auth/register_livreur.php" class="btn-sd btn-lg-sd" style="background:rgba(255,255,255,.1);color:#fff;border:1.5px solid rgba(255,255,255,.25);">
            <i class="bi bi-bicycle"></i>Devenir livreur
          </a>
        </div>
        <div class="d-flex gap-4 mt-4" style="color:rgba(255,255,255,.5);font-size:13px;">
          <span><i class="bi bi-check-circle-fill text-orange me-1"></i>Inscription gratuite</span>
          <span><i class="bi bi-shield-check-fill text-orange me-1"></i>Paiement sécurisé</span>
          <span><i class="bi bi-star-fill text-warning me-1"></i>4.8/5</span>
        </div>
      </div>
      <div class="col-lg-6 d-none d-lg-block">
        <?php include 'carrousel.php'; ?>
          </div>
          <div class="row g-2">
            <div class="col-4"><div style="background:rgba(255,255,255,.06);border-radius:12px;padding:14px;text-align:center;"><div style="font-family:var(--fd);font-size:22px;font-weight:900;color:var(--sd-orange);">200+</div><div style="font-size:11px;color:rgba(255,255,255,.4);">Expéditeurs</div></div></div>
            <div class="col-4"><div style="background:rgba(255,255,255,.06);border-radius:12px;padding:14px;text-align:center;"><div style="font-family:var(--fd);font-size:22px;font-weight:900;color:var(--sd-green);">18</div><div style="font-size:11px;color:rgba(255,255,255,.4);">Livreurs actifs</div></div></div>
            <div class="col-4"><div style="background:rgba(255,255,255,.06);border-radius:12px;padding:14px;text-align:center;"><div style="font-family:var(--fd);font-size:22px;font-weight:900;color:#fff;">45min</div><div style="font-size:11px;color:rgba(255,255,255,.4);">Délai moyen</div></div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- COMMENT ÇA MARCHE -->
<section style="padding:80px 0;background:var(--sd-white);">
  <div class="container">
    <div class="text-center mb-5">
      <span class="badge-sd b-outline mb-3">Simple & rapide</span>
      <h2 style="font-size:36px;">Comment ça marche ?</h2>
      <p class="text-muted">Trois étapes pour recevoir votre colis</p>
    </div>
    <div class="row g-4">
      <?php $steps=[['1','bi-phone','Créez votre demande','Indiquez lieu d\'enlèvement, destination et photo du colis. Tout se fait en 2 minutes.'],['2','bi-bicycle','Un livreur vous est assigné','Notre système choisit le livreur disponible le plus proche. Vous choisissez ou acceptez automatiquement.'],['3','bi-check-circle','Paiement à la livraison','Le destinataire saisit le code SMS reçu. Le paiement est libéré automatiquement au livreur.']];
      foreach($steps as $s): ?>
      <div class="col-md-4">
        <div class="sd-card sd-card-body text-center" style="height:100%;">
          <div style="width:60px;height:60px;border-radius:16px;background:var(--sd-ol);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:24px;color:var(--sd-orange);"><i class="bi <?=e($s[1])?>"></i></div>
          <div style="font-family:var(--fd);font-size:13px;color:var(--sd-orange);font-weight:700;margin-bottom:8px;">Étape <?=e($s[0])?></div>
          <h3 style="font-size:18px;margin-bottom:10px;"><?=e($s[2])?></h3>
          <p class="text-muted" style="font-size:14px;margin:0;"><?=e($s[3])?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- TARIFS RAPIDES -->
<section style="padding:80px 0;background:var(--sd-bg);">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-5">
        <span class="badge-sd b-outline mb-3">Transparent</span>
        <h2 style="font-size:36px;">Des tarifs clairs</h2>
        <p class="text-muted">Prix calculé automatiquement selon la distance. Pas de surprise.</p>
        <div class="sd-card sd-card-body mt-4" style="background:var(--sd-ol);border-color:var(--sd-om);">
          <div style="font-size:32px;font-family:var(--fd);font-weight:900;color:var(--sd-orange);">500 F + 150 F/km</div>
          <p class="text-muted mt-2 mb-0" style="font-size:13px;">Exemple: 3km → <strong>950 FCFA</strong> tout inclus</p>
        </div>
        <a href="pages/tarifs.php" class="btn-sd btn-ghost-sd mt-3">Voir la grille tarifaire complète <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="col-lg-7">
        <div class="row g-3">
          <?php $feats=[['bi-lock-fill','Paiement escrow','Votre argent est bloqué jusqu\'à la livraison confirmée par code SMS.','green'],['bi-geo-alt-fill','Suivi GPS','Suivez votre livreur en temps réel sur la carte.','blue'],['bi-chat-dots-fill','Chat intégré','Communiquez avec votre livreur, numéros masqués.','orange'],['bi-award-fill','Livreurs vérifiés','NPI, CIP, permis de conduire, plaque vérifiés par notre équipe.','green']];
          foreach($feats as $f): ?>
          <div class="col-6">
            <div class="sd-card sd-card-body" style="height:100%;">
              <div style="width:40px;height:40px;border-radius:10px;background:var(--sd-ol);display:flex;align-items:center;justify-content:center;font-size:18px;color:var(--sd-orange);margin-bottom:12px;"><i class="bi <?=e($f[0])?>"></i></div>
              <div style="font-weight:700;font-size:14px;margin-bottom:6px;"><?=e($f[1])?></div>
              <p class="text-muted mb-0" style="font-size:12px;"><?=e($f[2])?></p>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CTA FINAL -->
<section style="padding:80px 0;background:var(--sd-dark);position:relative;overflow:hidden;">
  <div style="position:absolute;inset:0;background:radial-gradient(circle at 60% 50%,rgba(244,91,26,.12) 0%,transparent 70%);pointer-events:none;"></div>
  <div class="container text-center position-relative" style="z-index:1;">
    <h2 style="font-size:42px;color:#fff;margin-bottom:12px;">Prêt à commencer ?</h2>
    <p style="color:rgba(255,255,255,.6);font-size:18px;margin-bottom:36px;">Rejoignez SwiftDrop aujourd'hui. Inscription gratuite en 2 minutes.</p>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
      <a href="auth/register_client.php" class="btn-sd btn-primary-sd btn-lg-sd"><i class="bi bi-rocket-takeoff"></i>S'inscrire maintenant</a>
      <a href="pages/faq.php" class="btn-sd btn-lg-sd" style="background:rgba(255,255,255,.08);color:#fff;border:1px solid rgba(255,255,255,.2);"><i class="bi bi-question-circle"></i>En savoir plus</a>
    </div>
  </div>
</section>

</div>
<?php require_once 'includes/footer.php'; ?>
</div>
