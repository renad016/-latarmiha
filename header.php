<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$title = $title ?? "لا ترميها";
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> | لا ترميها</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>
<body>
<?php if (!empty($_SESSION['user_id'])): ?>
<header class="topbar">
    <a class="brand" href="dashboard.php">
        <span class="brand-icon">♻</span>
        <span>لا ترميها</span>
    </a>
    <nav class="nav-links">
        <a href="dashboard.php">الرئيسية</a>
        <a href="products.php">منتجاتي</a>
        <a href="recipes.php">الوصفات</a>
        <a href="shopping_list.php">المشتريات</a>
        <a href="statistics.php">الإحصائيات</a>
        <a href="challenges.php">التحديات</a>
    </nav>
    <div class="user-area">
        <span>مرحبًا، <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <a class="logout" href="logout.php">خروج</a>
    </div>
</header>
<?php endif; ?>
<main class="page">
