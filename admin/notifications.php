<?php require_once "../includes/db.php"; guard(); if(role()!=="admin"){header("Location: ../index.php");exit;} header("Location: dashboard.php"); exit;
