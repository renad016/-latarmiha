<?php
require_once "config/database.php";
session_start();
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = "تأكدي من الاسم والبريد وكلمة المرور (6 أحرف على الأقل).";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = "البريد الإلكتروني مستخدم مسبقًا.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name,email,password) VALUES (?,?,?)");
            $stmt->execute([$name, $email, $hash]);
            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>إنشاء حساب | لا ترميها</title><link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-card">
    <div class="auth-logo">♻</div>
    <h1>لا ترميها</h1>
    <p class="muted">ابدئي بتقليل هدر الطعام بطريقة أسهل.</p>
    <?php if ($error): ?><div class="alert danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post">
        <label>الاسم</label><input type="text" name="name" required>
        <label>البريد الإلكتروني</label><input type="email" name="email" required>
        <label>كلمة المرور</label><input type="password" name="password" minlength="6" required>
        <button class="btn primary full" type="submit">إنشاء الحساب</button>
    </form>
    <p class="center">لديك حساب؟ <a href="login.php">تسجيل الدخول</a></p>
</div>
</body></html>