<?php $bp='../'; require_once '../includes/db.php';
$page_title='À propos — SwiftDrop';
require_once '../includes/header.php'; require_once '../includes/navbar.php';
?>
<div class="page-wrap"><div class="page-main">
<div style="background:var(--sd-dark);padding:80px 0;"><div class="container"><div class="row align-items-center g-5"><div class="col-lg-6"><span class="badge-sd b-orange mb-3">Notre histoire</span><h1 style="font-size:48px;color:#fff;font-family:var(--fd);">La livraison<br><span style="color:var(--sd-orange);">réinventée</span><br>pour Parakou</h1></div><div class="col-lg-6"><div style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:20px;padding:28px;"><div style="font-family:var(--fd);font-size:18px;color:rgba(255,255,255,.8);line-height:1.6;font-style:italic;">"Nous avons constaté que des milliers de personnes à Parakou avaient besoin d'une livraison rapide et fiable. SwiftDrop est née de cette nécessité."</div></div></div></div></div></div>
<div class="container py-5">
  <div class="row g-4 mb-5">
    <?php foreach([['bi-bullseye','Mission','Faciliter la livraison rapide et sécurisée dans les villes du nord Bénin en connectant clients et livreurs vérifiés.'],['bi-eye','Vision','Devenir la plateforme de référence de la logistique urbaine au Bénin et en Afrique de l\'Ouest.'],['bi-heart','Valeurs','Transparence, Sécurité, Proximité. Nous croyons au potentiel des villes secondaires africaines.']] as [$ico,$t,$d]):?>
    <div class="col-md-4"><div class="sd-card sd-card-body text-center"><div style="width:56px;height:56px;background:var(--sd-ol);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:24px;color:var(--sd-orange);margin:0 auto 16px;"><i class="bi <?=$ico?>"></i></div><h3 style="font-size:18px;margin-bottom:8px;"><?=$t?></h3><p class="text-muted" style="font-size:14px;margin:0;"><?=$d?></p></div></div>
    <?php endforeach;?>
  </div>
  <div class="row g-4 text-center">
    <?php foreach([['200+','Expéditeurs satisfaits'],['18','Livreurs vérifiés'],['89%','Taux de satisfaction'],['45 min','Délai moyen']] as [$v,$l]):?>
    <div class="col-6 col-md-3"><div class="sd-stat"><div class="val"><?=$v?></div><div class="lbl"><?=$l?></div></div></div>
    <?php endforeach;?>
  </div>
</div></div>
<?php require_once '../includes/footer.php';?>
</div>
