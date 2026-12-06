<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $category = trim($_POST["category"] ?? "أخرى");
    $quantity = (float)($_POST["quantity"] ?? 1);
    $unit = trim($_POST["unit"] ?? "حبة");
    $expiry = $_POST["expiry_date"] ?? "";
    $price = (float)($_POST["price"] ?? 0);

    if ($name === "" || $expiry === "") {
        $error = "اكتبي اسم المنتج وتاريخ الانتهاء.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO products (user_id,name,category,quantity,unit,expiry_date,price) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$_SESSION["user_id"],$name,$category,$quantity,$unit,$expiry,$price]);
        header("Location: products.php?added=1");
        exit;
    }
}
$title = "إضافة منتج";
include "includes/header.php";
?>
<div class="form-card">
<h1>إضافة منتج</h1><p class="muted">سجلي الطعام الموجود عندك عشان تتابعين صلاحيته.</p>
<?php if($error): ?><div class="alert danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post" class="form-grid">
<label>اسم المنتج<input name="name" required placeholder="مثال: حليب"></label>
<label>التصنيف<select name="category"><option>ألبان</option><option>خضار</option><option>فواكه</option><option>لحوم</option><option>معلبات</option><option>مخبوزات</option><option>أخرى</option></select></label>
<label>الكمية<input type="number" step="0.01" min="0" name="quantity" value="1"></label>
<label>الوحدة<select name="unit"><option>حبة</option><option>كيلو</option><option>جرام</option><option>علبة</option><option>كرتون</option><option>لتر</option></select></label>
<label>تاريخ الانتهاء<input type="date" name="expiry_date" required></label>
<label>السعر بالريال<input type="number" step="0.01" min="0" name="price" value="0"></label>
<div class="form-actions"><button class="btn primary" type="submit">حفظ المنتج</button><a class="btn secondary" href="products.php">إلغاء</a></div>
</form>
</div>
<?php include "includes/footer.php"; ?>