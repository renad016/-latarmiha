<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();
$user=$_SESSION["user_id"];
$stmt=$pdo->prepare("SELECT COUNT(*) total, COALESCE(SUM(price),0) value FROM products WHERE user_id=? AND status='saved'");
$stmt->execute([$user]); $stats=$stmt->fetch();
$stmt=$pdo->prepare("SELECT COUNT(*) c FROM products WHERE user_id=?"); $stmt->execute([$user]); $all=$stmt->fetch()["c"];
$percent=$all ? round(($stats["total"]/$all)*100) : 0;
$title="الإحصائيات"; include "includes/header.php";
?>
<div class="section-head"><div><h1>إحصائياتك</h1><p>تعرفي على أثر استخدامك للمشروع.</p></div></div>
<div class="stats-grid">
<div class="stat-card"><span>منتجات تم إنقاذها</span><strong><?= $stats["total"] ?></strong></div>
<div class="stat-card"><span>قيمة تقريبية تم توفيرها</span><strong><?= number_format($stats["value"],2) ?> ر.س</strong></div>
<div class="stat-card"><span>نسبة الإنقاذ</span><strong><?= $percent ?>%</strong></div>
</div>
<div class="progress-card"><h2>نسبة الاستفادة</h2><div class="progress"><span style="width:<?= $percent ?>%"></span></div><p><?= $percent ?>% من المنتجات المسجلة تم تعليمها كمنتجات تم إنقاذها.</p></div>
<?php include "includes/footer.php"; ?>