<?php
$bp='../'; require_once '../includes/db.php';
$page_title='FAQ — SwiftDrop';
require_once '../includes/header.php'; require_once '../includes/navbar.php';
$faqs=[
  ['Comment créer une demande de livraison ?','Connectez-vous, cliquez sur "Nouvelle demande", renseignez le lieu d\'enlèvement avec son point de repère, le lieu de livraison et le numéro du destinataire. Ajoutez une photo du colis, choisissez un livreur et payez via Mobile Money.'],
  ['Comment est calculé le prix ?','Le tarif est : 500 FCFA de base + 150 FCFA par kilomètre. L\'estimation s\'affiche automatiquement avant de payer.'],
  ['Comment fonctionne le paiement sécurisé ?','Votre argent est bloqué (escrow) sur la plateforme dès la confirmation. Il n\'est libéré au livreur qu\'après que le destinataire ait saisi le code SMS de validation.'],
  ['Qu\'est-ce que le code SMS de validation ?','À la création de la commande, un code à 4 chiffres est envoyé par SMS au destinataire. Le livreur doit saisir ce code pour confirmer la remise du colis et recevoir son paiement.'],
  ['Comment devenir livreur ?','Cliquez sur "Devenir livreur", remplissez le formulaire avec votre NPI, numéro de plaque, photo de CIP et permis de conduire. Notre équipe valide votre dossier sous 24–48h.'],
  ['Que se passe-t-il en cas de litige ?','Signalez le problème depuis votre espace. Notre équipe examine les preuves (photos, messages) et tranche sous 48h : remboursement client ou paiement livreur.'],
  ['Quels opérateurs Mobile Money sont acceptés ?','MTN MoMo, Moov Money et Celtiis Cash sont acceptés pour tous les paiements et remboursements.'],
  ['Puis-je suivre mon livreur en temps réel ?','Oui, la page de suivi affiche la position GPS de votre livreur mise à jour toutes les 10 secondes sur une carte OpenStreetMap.'],
];
?>
<div class="page-wrap"><div class="page-main">
<!-- Hero -->
<div style="background:var(--sd-dark);padding:60px 0 70px;position:relative;overflow:hidden;">
  <div style="position:absolute;inset:0;background:radial-gradient(circle at 70% 50%,rgba(244,91,26,.10) 0%,transparent 70%);pointer-events:none;"></div>
  <div class="container text-center position-relative" style="z-index:1;">
    <span class="badge-sd b-orange mb-3">Aide & Support</span>
    <h1 style="font-size:42px;color:#fff;margin-bottom:10px;">Foire aux questions</h1>
    <p style="color:rgba(255,255,255,.6);font-size:16px;">Trouvez rapidement une réponse à vos questions</p>
  </div>
</div>
<div class="container py-5" style="max-width:740px;">
  <div class="accordion" id="faq">
    <?php foreach($faqs as $i=>[$q,$r]):?>
    <div class="sd-card mb-2">
      <div class="accordion-item border-0">
        <h2 class="accordion-header">
          <button class="accordion-button <?=$i>0?'collapsed':''?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?=$i?>" style="font-weight:600;font-family:var(--fb);font-size:15px;background:transparent;box-shadow:none;color:var(--sd-text);">
            <?=e($q)?>
          </button>
        </h2>
        <div id="faq<?=$i?>" class="accordion-collapse collapse <?=$i===0?'show':''?>" data-bs-parent="#faq">
          <div class="accordion-body" style="font-size:14px;color:var(--sd-muted);padding-top:0;">
            <?=e($r)?>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach;?>
  </div>
  <div class="sd-card sd-card-body mt-4 text-center">
    <h3 style="font-size:18px;margin-bottom:8px;">Vous n'avez pas trouvé votre réponse ?</h3>
    <p class="text-muted" style="font-size:14px;">Notre équipe est disponible Lun–Sam 8h–20h</p>
    <div class="d-flex gap-3 justify-content-center flex-wrap mt-3">
      <a href="contact.php" class="btn-sd btn-primary-sd"><i class="bi bi-chat-dots"></i>Nous contacter</a>
      <a href="tel:+22997000000" class="btn-sd btn-outline-sd"><i class="bi bi-telephone"></i>+229 97 00 00 00</a>
    </div>
  </div>
</div>
</div>
<?php require_once '../includes/footer.php';?>
</div>
