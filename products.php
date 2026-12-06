<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();
$title = "منتجاتي";

$stmt = $pdo->prepare("SELECT * FROM products WHERE user_id=? ORDER BY expiry_date ASC");
$stmt->execute([$_SESSION["user_id"]]);
$products = $stmt->fetchAll();

include "includes/header.php";
?>
<div class="section-head"><div><h1>منتجاتي</h1><p>كل المنتجات المسجلة عندك.</p></div><a class="btn primary" href="add_product.php">+ إضافة منتج</a></div>
<?php if(isset($_GET["added"])): ?><div class="alert success">تمت إضافة المنتج بنجاح.</div><?php endif; ?>
<div class="product-grid">
<?php foreach($products as $p):
    $days = (int)((strtotime($p["expiry_date"]) - strtotime(date("Y-m-d"))) / 86400);
    $class = $days < 0 ? "expired" : ($days <= 3 ? "danger-border" : "");
?>
<div class="product-card <?= $class ?>">
    <div class="product-top"><span class="product-icon">🍱</span><span class="badge"><?= htmlspecialchars($p["category"]) ?></span></div>
    <h3><?= htmlspecialchars($p["name"]) ?></h3>
    <p>الكمية: <?= htmlspecialchars($p["quantity"]." ".$p["unit"]) ?></p>
    <p>السعر: <?= number_format($p["price"],2) ?> ريال</p>
    <p>الانتهاء: <?= htmlspecialchars($p["expiry_date"]) ?></p>
    <div class="card-actions">
        <a class="btn small" href="edit_product.php?id=<?= $p["id"] ?>">تعديل</a>
        <a class="btn small danger-btn" onclick="return confirm('حذف المنتج؟')" href="delete_product.php?id=<?= $p["id"] ?>">حذف</a>
        <?php if($p["status"]==="active"): ?><a class="btn small save-btn" href="save_product.php?id=<?= $p["id"] ?>">أنقذته</a><?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php if(!$products): ?><div class="empty">ما أضفتي أي منتجات حتى الآن.</div><?php endif; ?>
<?php include "includes/footer.php"; ?>