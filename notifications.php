<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();
$title="التنبيهات";
$stmt=$pdo->prepare("SELECT * FROM products WHERE user_id=? AND status='active' AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY) ORDER BY expiry_date");
$stmt->execute([$_SESSION["user_id"]]); $items=$stmt->fetchAll();
include "includes/header.php";
?>
<div class="section-head"><div><h1>التنبيهات</h1><p>تابعي المنتجات التي اقتربت صلاحيتها من الانتهاء.</p></div></div>
<div class="notice-list">
<?php foreach($items as $p): 
$days=(int)((strtotime($p["expiry_date"])-strtotime(date("Y-m-d")))/86400);
?>
<div class="notice <?= $days<=1 ? "notice-danger" : "" ?>"><span>⏰</span><div><strong><?= htmlspecialchars($p["name"]) ?></strong><p><?= $days<0 ? "انتهت الصلاحية" : ($days===0 ? "ينتهي اليوم" : "متبقي $days يوم") ?></p></div></div>
<?php endforeach; ?>
</div>
<?php if(!$items): ?><div class="empty">لا توجد تنبيهات حاليًا 🎉</div><?php endif; ?>
<?php include "includes/footer.php"; ?>