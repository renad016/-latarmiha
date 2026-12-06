<?php
require_once "config/database.php";
session_start();
$error = "";
$success = isset($_GET["registered"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password"])) {
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["user_name"] = $user["name"];
        header("Location: dashboard.php");
        exit;
    }
    $error = "البريد الإلكتروني أو كلمة المرور غير صحيحة.";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>تسجيل الدخول | لا ترميها</title><link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-card">
    <div class="auth-logo">♻</div>
    <h1>لا ترميها</h1>
    <p class="muted">أهلًا بعودتك 🌿</p>
    <?php if ($success): ?><div class="alert success">تم إنشاء الحساب، سجلي الدخول الآن.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post">
        <label>البريد الإلكتروني</label><input type="email" name="email" required>
        <label>كلمة المرور</label><input type="password" name="password" required>
        <button class="btn primary full" type="submit">دخول</button>
    </form>
    <p class="center">ما عندك حساب؟ <a href="register.php">إنشاء حساب</a></p>
</div>
</body></html>