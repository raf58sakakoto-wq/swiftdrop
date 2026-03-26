<?php // includes/footer.php ?>
<footer class="sd-footer">
  <div class="container">
    <div class="row g-3" style="padding:20px 0 0;">

      <!-- Branding -->
      <div class="col-lg-3 col-md-6">
        <div class="sd-footer-brand">Swift<span>Drop</span></div>
        <p class="sd-footer-desc">La plateforme de livraison à la demande conçue pour Parakou et les villes du nord Bénin.</p>
        <div style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap;">
          <div class="sd-footer-badge"><i class="bi bi-geo-alt-fill"></i>Parakou, Bénin</div>
          <div class="sd-footer-badge"><i class="bi bi-shield-check-fill"></i>Paiement sécurisé</div>
        </div>
      </div>

      <!-- Navigation -->
      <div class="col-lg-2 col-md-6 col-6">
        <div class="sd-footer-title">Navigation</div>
        <ul class="sd-footer-links">
          <li><a href="<?=$bp?>index.php">Accueil</a></li>
          <li><a href="<?=$bp?>auth/register_client.php">S'inscrire</a></li>
          <li><a href="<?=$bp?>auth/register_livreur.php">Devenir livreur</a></li>
          <li><a href="<?=$bp?>auth/login.php">Se connecter</a></li>
          <li><a href="<?=$bp?>pages/tarifs.php">Tarification</a></li>
        </ul>
      </div>

      <!-- Aide -->
      <div class="col-lg-2 col-md-6 col-6">
        <div class="sd-footer-title">Aide</div>
        <ul class="sd-footer-links">
          <li><a href="<?=$bp?>pages/faq.php">FAQ</a></li>
          <li><a href="<?=$bp?>pages/cgu.php">CGU</a></li>
          <li><a href="<?=$bp?>pages/confidentialite.php">Confidentialité</a></li>
          <li><a href="<?=$bp?>pages/contact.php">Support</a></li>
          <li><a href="<?=$bp?>pages/apropos.php">À propos</a></li>
        </ul>
      </div>

      <!-- Contact -->
      <div class="col-lg-3 col-md-6">
        <div class="sd-footer-title">Contact</div>
        <div class="sd-footer-contact"><i class="bi bi-telephone-fill"></i>+229 97 00 00 00</div>
        <div class="sd-footer-contact"><i class="bi bi-envelope-fill"></i>contact@swiftdrop.bj</div>
        <div class="sd-footer-contact"><i class="bi bi-geo-alt-fill"></i>Parakou, Bénin</div>
        <div class="sd-footer-contact"><i class="bi bi-clock-fill"></i>Lun–Sam 8h–20h</div>
        <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap;">
          <span style="background:rgba(255,255,255,.08);border-radius:6px;padding:3px 8px;font-size:10px;color:rgba(255,255,255,.55);">MTN MoMo</span>
          <span style="background:rgba(255,255,255,.08);border-radius:6px;padding:3px 8px;font-size:10px;color:rgba(255,255,255,.55);">Moov Money</span>
          <span style="background:rgba(255,255,255,.08);border-radius:6px;padding:3px 8px;font-size:10px;color:rgba(255,255,255,.55);">Celtiis Cash</span>
        </div>
      </div>

      <!-- En chiffres -->
      <div class="col-lg-2 col-md-6">
        <div class="sd-footer-title">En chiffres</div>
        <div style="display:flex;flex-direction:column;gap:6px;">
          <div><span style="font-family:var(--fd);font-size:18px;font-weight:900;color:var(--sd-orange);">200+</span> <span style="font-size:11px;color:rgba(255,255,255,.4);">Expéditeurs</span></div>
          <div><span style="font-family:var(--fd);font-size:18px;font-weight:900;color:var(--sd-orange);">18</span> <span style="font-size:11px;color:rgba(255,255,255,.4);">Livreurs actifs</span></div>
          <div><span style="font-family:var(--fd);font-size:18px;font-weight:900;color:var(--sd-orange);">4.8★</span> <span style="font-size:11px;color:rgba(255,255,255,.4);">Note moyenne</span></div>
        </div>
      </div>

    </div>

    <!-- Barre bas -->
    <div class="sd-footer-bottom" style="margin-top:12px;padding:10px 0;">
      <span>© <?=date('Y')?> SwiftDrop — Tous droits réservés</span>
      <span>Conçu avec ❤️ pour Parakou, Bénin</span>
      <span>
        <a href="<?=$bp?>pages/cgu.php">CGU</a> ·
        <a href="<?=$bp?>pages/confidentialite.php">Confidentialité</a> ·
        <a href="<?=$bp?>pages/contact.php">Contact</a>
      </span>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?=$bp?>assets/js/swiftdrop.js"></script>
<script src="<?=$bp?>assets/js/layout.js"></script>
</body></html>