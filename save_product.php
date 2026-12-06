<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();
$id=(int)($_GET["id"]??0);
$stmt=$pdo->prepare("UPDATE products SET status='saved' WHERE id=? AND user_id=?");
$stmt->execute([$id,$_SESSION["user_id"]]);
$stmt=$pdo->prepare("UPDATE users SET points=points+10 WHERE id=?");
$stmt->execute([$_SESSION["user_id"]]);
header("Location: products.php"); exit;
?>