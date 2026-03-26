<?php
$bp='../'; $active_page='chat';
require_once '../includes/db.php'; guard();
$u=me(); $page_title='Messagerie — SwiftDrop';
$id=(int)($_GET['id']??0);
$db=getDB();

// Récupérer la commande (doit appartenir au client)
$cmd=null;
if($id){
    $cmd=$db->query("SELECT c.*,u.nom AS lnom,u.photo AS lphoto FROM commandes c LEFT JOIN users u ON u.id=c.livreur_id WHERE c.id=$id AND c.client_id={$u['id']} LIMIT 1")->fetch_assoc();
}

// Si pas d'id ou commande invalide → lister les commandes avec messages
if(!$cmd){
    // Prendre la commande active la plus récente
    $active=$db->query("SELECT c.id FROM commandes c WHERE c.client_id={$u['id']} AND c.livreur_id IS NOT NULL ORDER BY c.created_at DESC LIMIT 1")->fetch_assoc();
    if($active){
        header("Location: chat.php?id=".$active['id']); exit;
    }
}

// Envoi d'un message
if($_SERVER['REQUEST_METHOD']==='POST' && $cmd){
    $msg=trim($_POST['message']??'');
    if($msg && mb_strlen($msg)<=1000){
        $s=$db->prepare("INSERT INTO messages(commande_id,expediteur_id,contenu)VALUES(?,?,?)");
        $s->bind_param('iis',$id,$u['id'],$msg);
        $s->execute();
        $s->close();
    }
    header("Location: chat.php?id=$id"); exit;
}

// Messages de la commande
$messages=[];
if($cmd){
    $messages=$db->query("SELECT m.*,u.nom FROM messages m JOIN users u ON u.id=m.expediteur_id WHERE m.commande_id=$id ORDER BY m.created_at ASC")->fetch_all(MYSQLI_ASSOC);
    // Marquer comme lus
    $db->query("UPDATE messages SET lu=1 WHERE commande_id=$id AND expediteur_id!={$u['id']}");
}

// Toutes les commandes avec livreur pour le sélecteur
$conv_list=$db->query("SELECT c.id,c.reference,u.nom lnom,(SELECT COUNT(*) FROM messages m WHERE m.commande_id=c.id AND m.lu=0 AND m.expediteur_id!=c.client_id) unread FROM commandes c LEFT JOIN users u ON u.id=c.livreur_id WHERE c.client_id={$u['id']} AND c.livreur_id IS NOT NULL ORDER BY c.created_at DESC")->fetch_all(MYSQLI_ASSOC);

require_once '../includes/header.php';
require_once '../includes/layout_open.php';
?>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 style="font-size:24px;margin-bottom:2px;">Messagerie</h1>
    <p class="text-muted" style="font-size:14px;">Communication avec votre livreur</p>
  </div>
  <?php if($cmd): ?>
  <a href="suivi.php?id=<?=$id?>" class="btn-sd btn-ghost-sd btn-sm-sd">
    <i class="bi bi-geo-alt"></i>Voir le suivi
  </a>
  <?php endif; ?>
</div>

<?php if(!$cmd && empty($conv_list)): ?>
<!-- Aucune conversation -->
<div class="sd-card sd-card-body text-center py-5">
  <div style="font-size:48px;margin-bottom:16px;">💬</div>
  <h3 style="font-size:18px;margin-bottom:8px;">Aucune conversation</h3>
  <p class="text-muted" style="font-size:14px;">Vos échanges avec les livreurs apparaîtront ici une fois une commande acceptée.</p>
  <a href="nouvelle_demande.php" class="btn-sd btn-primary-sd mt-3 d-inline-flex">
    <i class="bi bi-plus-circle"></i>Créer une demande
  </a>
</div>

<?php else: ?>

<div class="row g-3">

  <!-- Liste des conversations -->
  <?php if(count($conv_list)>1): ?>
  <div class="col-md-4">
    <div class="sd-card">
      <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);">
        <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:var(--sd-muted);">Conversations</div>
      </div>
      <?php foreach($conv_list as $cv): ?>
      <a href="chat.php?id=<?=$cv['id']?>"
         class="d-flex align-items-center gap-3 text-decoration-none"
         style="padding:12px 16px;border-bottom:1px solid var(--sd-border);<?=$cv['id']==$id?'background:var(--sd-ol);':''?>">
        <div class="lav" style="width:36px;height:36px;font-size:14px;flex-shrink:0;">
          <?=strtoupper(substr($cv['lnom']??'L',0,1))?>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="font-size:13px;font-weight:700;color:var(--sd-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
            <?=e($cv['lnom']??'Livreur')?>
          </div>
          <div style="font-size:11px;color:var(--sd-muted);"><?=e($cv['reference'])?></div>
        </div>
        <?php if($cv['unread']>0): ?>
        <span style="background:var(--sd-orange);color:#fff;border-radius:20px;padding:2px 7px;font-size:10px;font-weight:700;">
          <?=$cv['unread']?>
        </span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-md-8">
  <?php else: ?>
  <div class="col-12">
  <?php endif; ?>

    <?php if($cmd): ?>
    <div class="sd-card" style="display:flex;flex-direction:column;height:580px;">

      <!-- Header -->
      <div class="sd-card-body" style="border-bottom:1px solid var(--sd-border);display:flex;align-items:center;gap:12px;flex-shrink:0;">
        <div class="lav" style="width:44px;height:44px;flex-shrink:0;">
          <?php if(!empty($cmd['lphoto'])&&$cmd['lphoto']!=='default.png'): ?>
            <img src="../assets/img/users/<?=e($cmd['lphoto'])?>" alt="">
          <?php else: ?>
            <?=strtoupper(substr($cmd['lnom']??'L',0,1))?>
          <?php endif; ?>
        </div>
        <div style="flex:1;">
          <div style="font-weight:700;font-size:15px;"><?=e($cmd['lnom']??'Livreur')?></div>
          <div style="font-size:12px;color:var(--sd-muted);">
            <i class="bi bi-shield-check-fill text-success me-1" style="font-size:10px;"></i>
            Numéros masqués · Commande <?=e($cmd['reference'])?>
          </div>
        </div>
        <span class="badge-sd <?=$cmd['statut']==='livree'?'b-green':($cmd['statut']==='litige'?'b-red':'b-orange')?>" style="font-size:10px;">
          <?=ucfirst(str_replace('_',' ',$cmd['statut']))?>
        </span>
      </div>

      <!-- Messages -->
      <div id="chat-box" style="flex:1;padding:16px;overflow-y:auto;display:flex;flex-direction:column;gap:10px;">
        <?php if(!$messages): ?>
        <div style="text-align:center;color:var(--sd-muted);font-size:13px;margin:auto;">
          <div style="font-size:32px;margin-bottom:8px;">💬</div>
          Démarrez la conversation avec votre livreur
        </div>
        <?php endif; ?>
        <?php foreach($messages as $m):
          $sent=$m['expediteur_id']==$u['id'];
        ?>
        <div style="display:flex;justify-content:<?=$sent?'flex-end':'flex-start'?>;gap:8px;align-items:flex-end;">
          <?php if(!$sent): ?>
          <div style="width:28px;height:28px;border-radius:50%;background:var(--sd-orange);color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;">
            <?=strtoupper(substr($m['nom'],0,1))?>
          </div>
          <?php endif; ?>
          <div style="max-width:75%;padding:10px 14px;border-radius:<?=$sent?'18px 18px 4px 18px':'18px 18px 18px 4px'?>;font-size:14px;<?=$sent?'background:var(--sd-orange);color:#fff;':'background:var(--sd-bg);border:1px solid var(--sd-border);'?>">
            <?=e($m['contenu'])?>
            <div style="font-size:10px;opacity:.6;margin-top:4px;text-align:right;">
              <?=date('H:i',strtotime($m['created_at']))?>
              <?php if($sent && $m['lu']): ?>
              <i class="bi bi-check2-all ms-1"></i>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Zone de saisie -->
      <?php if(in_array($cmd['statut'],['acceptee','en_cours'])): ?>
      <div class="sd-card-body" style="border-top:1px solid var(--sd-border);flex-shrink:0;">
        <form method="POST" style="display:flex;gap:10px;align-items:center;">
          <input type="text" name="message"
                 class="sd-input"
                 placeholder="Votre message…"
                 autocomplete="off" required
                 maxlength="1000"
                 style="flex:1;">
          <button type="submit" class="btn-sd btn-primary-sd" style="padding:12px 16px;flex-shrink:0;">
            <i class="bi bi-send-fill"></i>
          </button>
        </form>
      </div>
      <?php else: ?>
      <div class="sd-card-body" style="border-top:1px solid var(--sd-border);text-align:center;flex-shrink:0;">
        <span style="font-size:13px;color:var(--sd-muted);">
          <i class="bi bi-lock me-1"></i>
          La messagerie est disponible uniquement pendant la livraison.
        </span>
      </div>
      <?php endif; ?>

    </div>
    <?php endif; ?>

  </div><!-- /.col -->
</div><!-- /.row -->

<?php endif; ?>

<?php require_once '../includes/layout_close.php'; require_once '../includes/footer.php'; ?>

<script>
const cb = document.getElementById('chat-box');
if(cb) cb.scrollTop = cb.scrollHeight;
</script>