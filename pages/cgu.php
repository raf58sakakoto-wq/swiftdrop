<?php $bp='../'; require_once '../includes/db.php';
$page_title='Conditions d\'utilisation — SwiftDrop';
require_once '../includes/header.php'; require_once '../includes/navbar.php';
?>
<div class="page-wrap"><div class="page-main">
<div style="background:var(--sd-dark);padding:60px 0 70px;"><div class="container text-center"><h1 style="font-size:36px;color:#fff;">Conditions Générales d'Utilisation</h1><p style="color:rgba(255,255,255,.5);margin-top:8px;">Dernière mise à jour : <?=date('d/m/Y')?></p></div></div>
<div class="container py-5" style="max-width:760px;">
  <?php $articles=[
    ['Art. 1 — Objet','SwiftDrop est une plateforme numérique de mise en relation entre expéditeurs (clients) et livreurs indépendants à Parakou, République du Bénin. SwiftDrop agit en tant qu\'intermédiaire technique et financier et ne saurait être tenu responsable des litiges résultant directement du comportement des parties.'],
    ['Art. 2 — Inscription','L\'inscription est gratuite et ouverte à toute personne physique majeure. Les livreurs doivent fournir des documents d\'identité valides (NPI, CIP, permis de conduire, numéro de plaque). Toute fausse déclaration entraîne la résiliation immédiate du compte.'],
    ['Art. 3 — Fonctionnement','Le client crée une demande de livraison, sélectionne un livreur disponible et effectue le paiement via Mobile Money. Les fonds sont bloqués (escrow) jusqu\'à confirmation de livraison par code SMS. La commission SwiftDrop est de 20% du montant total.'],
    ['Art. 4 — Responsabilités','Le livreur est responsable du colis dès sa prise en charge. En cas de perte ou dommage, le litige est traité par SwiftDrop dans un délai de 48h. La prise de photo du colis est fortement recommandée avant enlèvement.'],
    ['Art. 5 — Paiements','Les paiements sont effectués exclusivement via MTN MoMo, Moov Money ou Celtiis Cash. Les remboursements sont traités sous 72h ouvrées. SwiftDrop ne conserve aucune donnée de paiement sur ses serveurs.'],
    ['Art. 6 — Résiliation','SwiftDrop se réserve le droit de suspendre ou supprimer tout compte en cas de violation des présentes CGU, comportement frauduleux, ou avis clients systématiquement négatifs.'],
    ['Art. 7 — Données personnelles','Les données collectées sont utilisées exclusivement pour le fonctionnement de la plateforme. Elles ne sont pas cédées à des tiers commerciaux. Consultez notre politique de confidentialité pour plus de détails.'],
    ['Art. 8 — Droit applicable','Les présentes CGU sont régies par le droit béninois. En cas de litige, les parties s\'engagent à rechercher une solution amiable avant tout recours judiciaire. La juridiction compétente est le Tribunal de Commerce de Parakou.'],
  ]; foreach($articles as [$titre,$contenu]):?>
  <div class="sd-card sd-card-body mb-3">
    <h3 style="font-size:16px;margin-bottom:10px;color:var(--sd-orange);"><?=e($titre)?></h3>
    <p style="font-size:14px;color:var(--sd-muted);line-height:1.7;margin:0;"><?=e($contenu)?></p>
  </div>
  <?php endforeach;?>
</div>
</div>
<?php require_once '../includes/footer.php';?>
</div>
