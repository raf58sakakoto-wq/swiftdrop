<?php
$bp = $bp ?? '/swiftdrop/';
$page_title = $page_title ?? 'SwiftDrop — Livraison rapide à Parakou';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,700;0,900;1,400&family=Cabinet+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="<?= $bp ?>assets/css/swiftdrop.css" rel="stylesheet">
<link href="<?= $bp ?>assets/css/layout.css" rel="stylesheet">
</head>
<body>
