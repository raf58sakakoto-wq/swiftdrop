<?php $bp='../'; require_once '../includes/db.php';
$page_title='Tarification — SwiftDrop';
require_once '../includes/header.php'; require_once '../includes/navbar.php';
?>
<div class="page-wrap"><div class="page-main">
<div style="background:var(--sd-dark);padding:60px 0 70px;"><div class="container text-center"><span class="badge-sd b-orange mb-3">Transparent</span><h1 style="font-size:42px;color:#fff;margin-bottom:10px;">Tarification</h1><p style="color:rgba(255,255,255,.6);">Pas de surprise, prix calculé automatiquement</p></div></div>
<div class="container py-5" style="max-width:800px;">
  <!-- Formule -->
  <div class="sd-card sd-card-body mb-4 text-center" style="border:2px solid var(--sd-orange);">
    <div style="font-size:36px;font-family:var(--fd);font-weight:900;color:var(--sd-orange);">500 FCFA + 150 FCFA × km</div>
    <p class="text-muted mt-2">Tarif de base + distance. La commission SwiftDrop (20%) est incluse dans ce prix.</p>
  </div>
  <!-- Simulateur -->
  <div class="sd-card sd-card-body mb-4">
    <h3 style="font-size:16px;margin-bottom:16px;">Simulateur de prix</h3>
    <div class="row g-3 align-items-end">
      <div class="col-md-6"><label class="sd-label">Distance (km)</label><div class="iw"><i class="bi bi-arrows-expand-vertical iico"></i><input type="number" id="sim-km" class="sd-input" min="0.5" step="0.5" value="3" oninput="simPrix()"></div></div>
      <div class="col-md-6">
        <div style="background:var(--sd-ol);border-radius:12px;padding:16px;text-align:center;">
          <div style="font-size:14px;color:var(--sd-muted);">Prix estimé</div>
          <div style="font-family:var(--fd);font-size:32px;font-weight:900;color:var(--sd-orange);" id="sim-result">950 F</div>
          <div style="font-size:12px;color:var(--sd-muted);" id="sim-detail">dont 190 F commission · livreur reçoit 760 F</div>
        </div>
      </div>
    </div>
  </div>
  <!-- Exemples -->
  <div class="sd-card">
    <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);"><h3 style="font-size:16px;margin:0;">Exemples de prix</h3></div>
    <table class="sd-table">
      <thead><tr><th>Trajet</th><th>Distance</th><th>Prix client</th><th>Livreur reçoit</th></tr></thead>
      <tbody>
        <?php $ex=[['Centre-ville → Zongo','2 km',800,640],['Grand marché → Hamdallaye','4 km',1100,880],['Banikanni → Centre','6 km',1400,1120],['Récupération transporteur','~5 km',1250,1000]];
        foreach($ex as [$t,$d,$p,$l]):?>
        <tr><td><?=$t?></td><td><?=$d?></td><td><strong class="text-orange"><?=number_format($p,0,',',' ')?> F</strong></td><td><?=number_format($l,0,',',' ')?> F</td></tr>
        <?php endforeach;?>
      </tbody>
    </table>
  </div>
</div>
</div>
<?php require_once '../includes/footer.php';?>
</div>
<script>
function simPrix(){
  const km=parseFloat(document.getElementById('sim-km').value)||0;
  const total=Math.round(500+150*km);
  const comm=Math.round(total*0.20);
  document.getElementById('sim-result').textContent=total.toLocaleString()+' F';
  document.getElementById('sim-detail').textContent='dont '+comm.toLocaleString()+' F commission · livreur reçoit '+(total-comm).toLocaleString()+' F';
}
</script>
