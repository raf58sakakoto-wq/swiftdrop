<?php
$bp='../'; $active_page='parametres';
require_once '../includes/db.php'; guard();
if(role()!=='livreur'){header('Location:../client/dashboard.php');exit;}
// Inclure la même logique que client/parametres.php
require '../client/parametres.php';