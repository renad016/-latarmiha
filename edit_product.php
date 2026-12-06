<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();

$id = (int)($_GET["id"] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM products WHERE id=? AND user_id=?");
$stmt->execute([$id,$_SESSION["user_id"]]);
$product = $stmt->fetch();
if (!$product) exit("المنتج غير موجود.");

if ($_SERVER["REQUEST_METHOD"]==="POST") {
    $stmt=$pdo->prepare("UPDATE products SET name=?,category=?,quantity=?,unit=?,expiry_date=?,price=? WHERE id=? AND user_id=?");
    $stmt->execute([
        trim($_POST["name"]), trim($_POST["category"]), (float)$_POST["quantity"],
        trim($_POST["unit"]), $_POST["expiry_date"], (float)$_POST["price"], $id, $_SESSION["user_id"]
    ]);
    header("Location: products.php"); exit;
}
$title="تعديل المنتج"; include "includes/header.php";
?>
<div class="form-card"><h1>تعديل المنتج</h1>
<form method="post" class="form-grid">
<label>اسم المنتج<input name="name" value="<?= htmlspecialchars($product["name"]) ?>" required></label>
<label>التصنيف<input name="category" value="<?= htmlspecialchars($product["category"]) ?>"></label>
<label>الكمية<input type="number" step="0.01" name="quantity" value="<?= htmlspecialchars($product["quantity"]) ?>"></label>
<label>الوحدة<input name="unit" value="<?= htmlspecialchars($product["unit"]) ?>"></label>
<label>تاريخ الانتهاء<input type="date" name="expiry_date" value="<?= htmlspecialchars($product["expiry_date"]) ?>" required></label>
<label>السعر<input type="number" step="0.01" name="price" value="<?= htmlspecialchars($product["price"]) ?>"></label>
<div class="form-actions"><button class="btn primary">حفظ التعديل</button><a class="btn secondary" href="products.php">إلغاء</a></div>
</form></div>
<?php include "includes/footer.php"; ?>