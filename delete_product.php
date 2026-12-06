<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();
$id=(int)($_GET["id"]??0);
$stmt=$pdo->prepare("DELETE FROM products WHERE id=? AND user_id=?");
$stmt->execute([$id,$_SESSION["user_id"]]);
header("Location: products.php"); exit;
?>