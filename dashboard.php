<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();
$userId = $_SESSION["user_id"];
$title = "الرئيسية";

$total = $pdo->prepare("SELECT COUNT(*) c FROM products WHERE user_id=? AND status='active'");
$total->execute([$userId]); $total = $total->fetch()["c"];

$saved = $pdo->prepare("SELECT COUNT(*) c FROM products WHERE user_id=? AND status='saved'");
$saved->execute([$userId]); $saved = $saved->fetch()["c"];

$wasted = $pdo->prepare("SELECT COUNT(*) c FROM products WHERE user_id=? AND status='wasted'");
$wasted->execute([$userId]); $wasted = $wasted->fetch()["c"];

$soon = $pdo->prepare("SELECT * FROM products WHERE user_id=? AND status='active' AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY) ORDER BY expiry_date");
$soon->execute([$userId]); $soonProducts = $soon->fetchAll();

include "includes/header.php";
?>
<section class="hero">
    <div>
        <span class="eyebrow">مطبخ أذكى • هدر أقل</span>
        <h1>أهلًا <?= htmlspecialchars($_SESSION["user_name"]) ?> 🌱</h1>
        <p>تابعي منتجاتك، اعرفي ما اقترب من الانتهاء، واستفيدي من الموجود قبل ما يضيع.</p>
        <a class="btn primary" href="add_product.php">+ إضافة منتج</a>
    </div>
    <div class="hero-art">♻</div>
</section>

<div class="stats-grid">
    <div class="stat-card"><span>المنتجات الحالية</span><strong><?= $total ?></strong></div>
    <div class="stat-card"><span>تم إنقاذها</span><strong><?= $saved ?></strong></div>
    <div class="stat-card"><span>تم هدرها</span><strong><?= $wasted ?></strong></div>
</div>

<section class="section-head">
    <div><h2>اقترب موعد الانتهاء</h2><p>منتجات تحتاج انتباهك خلال 3 أيام.</p></div>
    <a href="products.php">عرض الكل</a>
</section>

<div class="product-grid">
<?php if (!$soonProducts): ?>
    <div class="empty">ما عندك منتجات قريبة من الانتهاء 🎉</div>
<?php else: foreach ($soonProducts as $p): 
    $days = (int)((strtotime($p["expiry_date"]) - strtotime(date("Y-m-d"))) / 86400);
?>
    <div class="product-card <?= $days <= 1 ? "danger-border" : "" ?>">
        <div class="product-icon">🥫</div>
        <h3><?= htmlspecialchars($p["name"]) ?></h3>
        <p><?= htmlspecialchars($p["category"]) ?> • <?= htmlspecialchars($p["quantity"]." ".$p["unit"]) ?></p>
        <span class="expiry"><?= $days === 0 ? "ينتهي اليوم" : "متبقي $days يوم" ?></span>
    </div>
<?php endforeach; endif; ?>
</div>
<?php include "includes/footer.php"; ?>