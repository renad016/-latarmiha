<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();
$user=$_SESSION["user_id"];
if($_SERVER["REQUEST_METHOD"]==="POST"){
    if(isset($_POST["add"])){
        $name=trim($_POST["item_name"]); $qty=trim($_POST["quantity"]??"1");
        if($name!==""){ $s=$pdo->prepare("INSERT INTO shopping_list(user_id,item_name,quantity) VALUES(?,?,?)"); $s->execute([$user,$name,$qty]); }
    } elseif(isset($_POST["toggle"])){
        $id=(int)$_POST["id"]; $s=$pdo->prepare("UPDATE shopping_list SET is_done=1-is_done WHERE id=? AND user_id=?"); $s->execute([$id,$user]);
    } elseif(isset($_POST["delete"])){
        $id=(int)$_POST["id"]; $s=$pdo->prepare("DELETE FROM shopping_list WHERE id=? AND user_id=?"); $s->execute([$id,$user]);
    }
    header("Location: shopping_list.php"); exit;
}
$s=$pdo->prepare("SELECT * FROM shopping_list WHERE user_id=? ORDER BY is_done, id DESC"); $s->execute([$user]); $items=$s->fetchAll();
$title="قائمة المشتريات"; include "includes/header.php";
?>
<div class="section-head"><div><h1>قائمة المشتريات الذكية</h1><p>اكتبي احتياجاتك وعلّمي العناصر التي تم شراؤها.</p></div></div>
<div class="form-card">
<form method="post" class="inline-form"><input name="item_name" placeholder="مثال: حليب" required><input name="quantity" placeholder="الكمية"><button name="add" class="btn primary">إضافة</button></form>
<div class="shopping-list">
<?php foreach($items as $item): ?>
<div class="shopping-item <?= $item["is_done"] ? "done" : "" ?>">
<form method="post"><input type="hidden" name="id" value="<?= $item["id"] ?>"><button name="toggle" class="check"><?= $item["is_done"]?"✓":"○" ?></button></form>
<div><strong><?= htmlspecialchars($item["item_name"]) ?></strong><small><?= htmlspecialchars($item["quantity"]) ?></small></div>
<form method="post"><input type="hidden" name="id" value="<?= $item["id"] ?>"><button name="delete" class="delete-x">×</button></form>
</div>
<?php endforeach; ?>
</div></div>
<?php include "includes/footer.php"; ?>