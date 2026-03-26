<?php $bp='../'; require_once '../includes/db.php'; guard();
if(role()!=='livreur'){header('Location: ../client/dashboard.php');exit;}
$u=me();
$id=(int)($_GET['id']??0);$action=e($_GET['action']??'');
$db=getDB();
if($id&&$action==='start'){
  $db->query("UPDATE commandes SET statut='en_cours' WHERE id=$id AND livreur_id={$u['id']}");
}
header('Location: dashboard.php');exit;
