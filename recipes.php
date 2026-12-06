<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();
$title="الوصفات";
$recipes=$pdo->query("SELECT * FROM recipes ORDER BY id DESC")->fetchAll();
include "includes/header.php";
?>
<div class="section-head"><div><h1>وصفات تساعدك تستفيدين من الموجود</h1><p>أفكار بسيطة لتقليل الهدر.</p></div></div>
<div class="recipe-grid">
<?php foreach($recipes as $r): ?>
<article class="recipe-card">
<div class="recipe-image">🍳</div>
<div class="recipe-content"><h2><?= htmlspecialchars($r["name"]) ?></h2>
<p><?= htmlspecialchars($r["description"]) ?></p>
<h4>المكونات</h4><p><?= htmlspecialchars($r["ingredients"]) ?></p>
<h4>الطريقة</h4><p><?= htmlspecialchars($r["instructions"]) ?></p></div>
</article>
<?php endforeach; ?>
</div>
<?php include "includes/footer.php"; ?>