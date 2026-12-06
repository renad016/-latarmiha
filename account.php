<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

require_once "db.php";

if (!isset($_SESSION["family_csrf"])) {
    $_SESSION["family_csrf"] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION["products_csrf"])) {
    $_SESSION["products_csrf"] = bin2hex(random_bytes(32));
}

try {
    $stmt = $pdo->prepare(
        "SELECT user_id, name, email
         FROM `user`
         WHERE user_id = ?
         LIMIT 1"
    );

    $stmt->execute([$_SESSION["user_id"]]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        session_unset();
        session_destroy();
        header("Location: login.html");
        exit();
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit("حدث خطأ أثناء تحميل بيانات الحساب.");
}

$gameApi = isset($_GET["game_api"]) ? $_GET["game_api"] : "";

if ($gameApi !== "") {
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");

    function gameRespond($status, $data) {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $userId = (int) $_SESSION["user_id"];

    try {
        if ($gameApi === "stats" && $_SERVER["REQUEST_METHOD"] === "GET") {
            $stmt = $pdo->prepare(
                "SELECT usage_id, product_name, used_quantity,
                        points_earned, used_at
                 FROM food_usage
                 WHERE user_id = ?
                 ORDER BY usage_id DESC"
            );
            $stmt->execute([$userId]);
            $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $weekStart = new DateTimeImmutable("monday this week");
            $weekKey = $weekStart->format("Y-m-d");

            $stmt = $pdo->prepare(
                "SELECT challenge_id, week_key, points_earned
                 FROM gamification_claims
                 WHERE user_id = ?"
            );
            $stmt->execute([$userId]);
            $claims = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $usedPoints = 0;
            $weeklyUses = 0;

            foreach ($history as $item) {
                $usedPoints += (int) $item["points_earned"];

                if (substr($item["used_at"], 0, 10) >= $weekKey) {
                    $weeklyUses++;
                }
            }

            $challengePoints = 0;
            $weeklyClaims = [];

            foreach ($claims as $claim) {
                $challengePoints += (int) $claim["points_earned"];

                if ($claim["week_key"] === $weekKey) {
                    $weeklyClaims[] = $claim["challenge_id"];
                }
            }

            gameRespond(200, [
                "success" => true,
                "points" => $usedPoints + $challengePoints,
                "usedCount" => count($history),
                "weeklyUses" => $weeklyUses,
                "weeklyClaims" => $weeklyClaims,
                "totalClaims" => count($claims),
                "history" => array_slice($history, 0, 15)
            ]);
        }

        if ($gameApi === "claim" && $_SERVER["REQUEST_METHOD"] === "POST") {
            $data = json_decode(file_get_contents("php://input"), true);

            if (
                !is_array($data) ||
                !is_string($data["csrf_token"] ?? null) ||
                !hash_equals($_SESSION["products_csrf"], $data["csrf_token"])
            ) {
                gameRespond(403, [
                    "success" => false,
                    "message" => "حدثي الصفحة وحاولي مرة ثانية"
                ]);
            }

            $definitions = [
                "use1" => ["target" => 1, "points" => 15],
                "use3" => ["target" => 3, "points" => 25],
                "use5" => ["target" => 5, "points" => 40]
            ];

            $challengeId = (string) ($data["challenge_id"] ?? "");

            if (!isset($definitions[$challengeId])) {
                gameRespond(400, [
                    "success" => false,
                    "message" => "التحدي غير معروف"
                ]);
            }

            $weekKey = (new DateTimeImmutable("monday this week"))
                ->format("Y-m-d");

            $stmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM food_usage
                 WHERE user_id = ?
                   AND used_at >= ?"
            );
            $stmt->execute([$userId, $weekKey . " 00:00:00"]);
            $weeklyUses = (int) $stmt->fetchColumn();

            $challenge = $definitions[$challengeId];

            if ($weeklyUses < $challenge["target"]) {
                gameRespond(400, [
                    "success" => false,
                    "message" => "ما اكتمل التحدي إلى الآن"
                ]);
            }

            $stmt = $pdo->prepare(
                "INSERT INTO gamification_claims
                 (user_id, challenge_id, week_key, points_earned)
                 VALUES (?, ?, ?, ?)"
            );

            try {
                $stmt->execute([
                    $userId,
                    $challengeId,
                    $weekKey,
                    $challenge["points"]
                ]);
            } catch (PDOException $e) {
                if ($e->getCode() === "23000") {
                    gameRespond(409, [
                        "success" => false,
                        "message" => "استلمتي مكافأة هذا التحدي من قبل"
                    ]);
                }
                throw $e;
            }

            gameRespond(200, [
                "success" => true,
                "message" => "مبروك! حصلتي على " .
                    $challenge["points"] . " نقطة إضافية 🎉"
            ]);
        }

        gameRespond(405, [
            "success" => false,
            "message" => "العملية غير متاحة"
        ]);
    } catch (PDOException $e) {
        gameRespond(500, [
            "success" => false,
            "message" => "تعذر تحميل بيانات الإنجازات من قاعدة البيانات"
        ]);
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حسابي وإنجازاتي | لا ترميها</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        :root {
            --green: #587b43;
            --dark-green: #35552f;
            --light-green: #edf3e8;
            --cream: #faf9f5;
            --orange: #e7a45b;
            --text: #30382d;
            --muted: #81877c;
            --border: #e9e9e0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--cream);
            color: var(--text);
            font-family: Tahoma, Arial, sans-serif;
        }

        button, input, select {
            font: inherit;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .logout-btn {
            border: 1px solid #e7c7bd;
            background: #fff7f4;
            color: #a35440;
            border-radius: 10px;
            padding: 10px 15px;
            cursor: pointer;
        }

        .container {
            max-width: 1200px;
            margin: 32px auto;
            padding: 0 22px 40px;
        }

        .welcome {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 26px;
        }

        .welcome h1 {
            font-size: 28px;
            margin: 0 0 10px;
        }

        .welcome p {
            color: var(--muted);
            margin: 0;
            font-size: 14px;
            line-height: 1.8;
        }

        .date-label {
            background: white;
            border: 1px solid var(--border);
            padding: 12px 17px;
            border-radius: 12px;
            font-size: 13px;
            color: var(--dark-green);
        }

        .section-title {
            font-size: 19px;
            margin: 0 0 17px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 30px;
        }

        .stat-card, .panel, .game-stat {
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            padding: 21px;
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            color: var(--muted);
            font-size: 13px;
        }

        .stat-icon {
            width: 39px;
            height: 39px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: var(--light-green);
            font-size: 20px;
        }

        .stat-number {
            font-size: 30px;
            font-weight: bold;
            margin-top: 15px;
            color: var(--dark-green);
        }

        .stat-note {
            color: var(--muted);
            font-size: 11px;
            margin-top: 6px;
        }

        .main-grid {
            display: grid;
            grid-template-columns: 1.15fr .85fr;
            gap: 20px;
            align-items: start;
        }

        .panel {
            padding: 23px;
            margin-bottom: 20px;
            min-width: 0;
        }

        .panel-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .panel-heading h2 {
            margin: 0;
            font-size: 18px;
        }

        .panel-heading p, .muted {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.8;
        }

        .primary-btn {
            background: var(--green);
            color: white;
            border: 0;
            border-radius: 10px;
            padding: 11px 15px;
            cursor: pointer;
        }

        .primary-btn:hover {
            background: var(--dark-green);
        }

        .secondary-btn {
            background: var(--light-green);
            color: var(--dark-green);
            border: 0;
            border-radius: 9px;
            padding: 9px 12px;
            cursor: pointer;
        }

        button:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        .profile-row {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
        }

        .avatar {
            width: 62px;
            height: 62px;
            border-radius: 18px;
            background: var(--light-green);
            color: var(--dark-green);
            display: grid;
            place-items: center;
            font-size: 28px;
        }

        .profile-row h3 {
            margin: 0 0 7px;
            font-size: 17px;
        }

        .profile-row p {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .field label {
            display: block;
            font-size: 12px;
            margin-bottom: 8px;
            color: #60675b;
        }

        .field input, .field select {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: #fdfdfb;
            outline: none;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 17px;
            flex-wrap: wrap;
        }

        .message {
            font-size: 12px;
            color: var(--dark-green);
            margin-top: 12px;
            min-height: 17px;
        }

        .family-form {
            display: none;
            background: #f8faf5;
            padding: 15px;
            border-radius: 13px;
            margin-bottom: 17px;
        }

        .family-list {
            display: grid;
            gap: 12px;
        }

        .family-member {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 13px;
            border: 1px solid var(--border);
            border-radius: 13px;
        }

        .member-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .member-avatar {
            width: 43px;
            height: 43px;
            border-radius: 13px;
            background: #f8eddd;
            display: grid;
            place-items: center;
            font-size: 21px;
        }

        .member-info h3 {
            font-size: 14px;
            margin: 0 0 6px;
        }

        .member-info p {
            font-size: 11px;
            color: var(--muted);
            margin: 0;
        }

        .delete-btn {
            border: 0;
            background: #fff1ee;
            color: #a54e3d;
            padding: 8px 10px;
            border-radius: 8px;
            cursor: pointer;
        }

        .empty-state {
            text-align: center;
            padding: 25px 10px;
            color: var(--muted);
            font-size: 13px;
            line-height: 2;
        }

        .chart-legend {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            margin: 13px 0 5px;
            font-size: 11px;
            color: var(--muted);
        }

        .legend-dot {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            margin-left: 5px;
        }

        .chart-wrap {
            width: 100%;
            overflow: hidden;
        }

        canvas {
            width: 100%;
            display: block;
        }

        .category-list {
            display: grid;
            gap: 15px;
        }

        .category-row {
            display: grid;
            grid-template-columns: 78px 1fr 28px;
            gap: 10px;
            align-items: center;
            font-size: 12px;
        }

        .bar-track {
            height: 9px;
            border-radius: 10px;
            background: #f0f1e9;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            border-radius: 10px;
            background: #7e9c68;
        }

        .tips {
            background: #edf3e8;
            border-radius: 15px;
            padding: 18px;
            line-height: 1.9;
            font-size: 13px;
            color: var(--dark-green);
        }

        .quick-links {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .quick-link {
            border: 1px solid var(--border);
            background: #fff;
            padding: 16px;
            border-radius: 13px;
            text-align: center;
            font-size: 13px;
            transition: .2s;
        }

        .quick-link:hover {
            border-color: #b5c9a8;
            transform: translateY(-2px);
        }

        .quick-link span {
            display: block;
            font-size: 23px;
            margin-bottom: 8px;
        }

        .game-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin: 20px 0;
        }

        .game-stat span {
            color: var(--muted);
            font-size: 13px;
        }

        .game-stat strong {
            display: block;
            color: var(--dark-green);
            font-size: 26px;
            margin-top: 12px;
        }

        .game-progress {
            height: 12px;
            background: #edf0e7;
            border-radius: 20px;
            overflow: hidden;
            margin: 15px 0;
        }

        .game-progress div {
            width: 0;
            height: 100%;
            background: #83a568;
            transition: width .3s;
        }

        .game-form {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 12px;
            align-items: end;
        }

        .game-form select, .game-form input {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: white;
        }

        .game-challenge {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }

        .game-challenge h3 {
            font-size: 14px;
            margin: 0 0 7px;
        }

        .game-challenge p {
            color: var(--muted);
            font-size: 12px;
            margin: 0;
        }

        .game-badges {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
        }

        .game-badge {
            text-align: center;
            padding: 17px 8px;
            border: 1px solid var(--border);
            border-radius: 13px;
            background: #fcfcf8;
        }

        .game-badge.locked {
            opacity: .4;
            filter: grayscale(1);
        }

        .game-badge span {
            display: block;
            font-size: 28px;
        }

        .game-badge strong {
            display: block;
            font-size: 12px;
            margin-top: 9px;
        }

        .game-history {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 0;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
        }

        .footer {
            text-align: center;
            color: var(--muted);
            font-size: 11px;
            padding: 15px;
        }

        @media(max-width:850px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .main-grid {
                grid-template-columns: 1fr;
            }

            .game-badges {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media(max-width:600px) {
            .container {
                padding: 0 14px 25px;
            }

            .form-grid, .game-form, .game-stats {
                grid-template-columns: 1fr;
            }

            .quick-links {
                grid-template-columns: 1fr;
            }

            .game-badges {
                grid-template-columns: repeat(2, 1fr);
            }

            .panel {
                padding: 17px;
            }
        }
    </style>
</head>
<body>

<header class="site-header">
    <a href="index.html" class="brand">
        <span class="brand-icon" aria-hidden="true">🌿</span>
        <span>
            <strong>لا ترميها</strong>
            <small>نحفظ النعمة ونصنع أثرًا</small>
        </span>
    </a>

    <nav class="main-nav">
        <a href="index.html">الرئيسية</a>
        <a href="products-page.php">مخزون الطعام</a>
        <a href="shopping.php">المشتريات</a>
        <a href="recipes.php">الوصفات</a>
        <a href="donations.php">التبرعات</a>
    </nav>

    <button class="logout-btn" id="logoutBtn" type="button">
        تسجيل الخروج ↗️
    </button>
</header>

<main class="container">

    <section class="welcome">
        <div>
            <h1>حسابي وإنجازاتي 🌿</h1>
            <p>تابعي حسابك وعائلتك وإنجازاتك في تقليل هدر الطعام.</p>
        </div>
        <div class="date-label" id="todayDate"></div>
    </section>

    <h2 class="section-title">ملخص مطبخك</h2>

    <section class="stats-grid">
        <div class="stat-card">
            <div class="stat-top">
                <span>إجمالي المنتجات</span>
                <div class="stat-icon">🧺</div>
            </div>
            <div class="stat-number" id="totalProducts">0</div>
            <div class="stat-note">منتج مسجل في مطبخك</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span>منتجات قريبة الانتهاء</span>
                <div class="stat-icon">⏳</div>
            </div>
            <div class="stat-number" id="expiringProducts">0</div>
            <div class="stat-note">تنتهي خلال 30 يومًا</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span>أفراد العائلة</span>
                <div class="stat-icon">👨‍👩‍👧‍👦</div>
            </div>
            <div class="stat-number" id="familyCount">0</div>
            <div class="stat-note">أفراد مضافون للحساب</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span>قائمة التسوق</span>
                <div class="stat-icon">🛒</div>
            </div>
            <div class="stat-number" id="shoppingCount">0</div>
            <div class="stat-note">أغراض لم يتم شراؤها</div>
        </div>
    </section>

    <section class="main-grid">
        <div>
            <section class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>بيانات حسابي 👤</h2>
                        <p>استعرضي بياناتك وعدّليها في أي وقت.</p>
                    </div>
                    <button class="secondary-btn" id="editProfileBtn" type="button">
                        تعديل البيانات
                    </button>
                </div>

                <div class="profile-row">
                    <div class="avatar">👩🏻</div>
                    <div>
                        <h3 id="profileDisplayName">مستخدمتنا العزيزة</h3>
                        <p>عضوة في مجتمع لا ترميها 🌱</p>
                    </div>
                </div>

                <form id="profileForm">
                    <div class="form-grid">
                        <div class="field">
                            <label for="fullName">الاسم الكامل</label>
                            <input id="fullName" required disabled>
                        </div>

                        <div class="field">
                            <label for="email">البريد الإلكتروني</label>
                            <input id="email" type="email" required disabled>
                        </div>

                        <div class="field">
                            <label for="phone">رقم الجوال</label>
                            <input id="phone" type="tel" placeholder="05xxxxxxxx" disabled>
                        </div>

                        <div class="field">
                            <label for="householdSize">عدد أفراد الأسرة</label>
                            <select id="householdSize" disabled>
                                <option value="1">فرد واحد</option>
                                <option value="2">فردان</option>
                                <option value="3">3 أفراد</option>
                                <option value="4">4 أفراد</option>
                                <option value="5">5 أفراد</option>
                                <option value="6">6 أفراد</option>
                                <option value="7">7 أفراد أو أكثر</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions" id="profileActions" style="display:none">
                        <button class="primary-btn" type="submit">حفظ التعديلات</button>
                        <button class="secondary-btn" type="button" id="cancelEditBtn">إلغاء</button>
                    </div>

                    <div class="message" id="profileMessage"></div>
                </form>
            </section>

            <section class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>عائلتي 👨‍👩‍👧‍👦</h2>
                        <p>أضيفي أفراد أسرتك لتنظيم الطعام معًا.</p>
                    </div>
                    <button class="primary-btn" id="showFamilyFormBtn" type="button">
                        + إضافة فرد
                    </button>
                </div>

                <form class="family-form" id="familyForm">
                    <div class="form-grid">
                        <div class="field">
                            <label for="memberName">اسم فرد العائلة</label>
                            <input id="memberName" maxlength="100" required>
                        </div>

                        <div class="field">
                            <label for="memberRelation">صلة القرابة</label>
                            <select id="memberRelation" required>
                                <option value="">اختاري صلة القرابة</option>
                                <option>الأم</option>
                                <option>الأب</option>
                                <option>الأخت</option>
                                <option>الأخ</option>
                                <option>الابنة</option>
                                <option>الابن</option>
                                <option>الزوج</option>
                                <option>الزوجة</option>
                                <option>أخرى</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button class="primary-btn" type="submit">حفظ الفرد</button>
                        <button class="secondary-btn" type="button" id="cancelFamilyBtn">إلغاء</button>
                    </div>
                </form>

                <div class="family-list" id="familyList">
                    <div class="empty-state">جاري تحميل أفراد العائلة...</div>
                </div>

                <div class="message" id="familyMessage"></div>
            </section>

            <section class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>توزيع المنتجات 🥬</h2>
                        <p>عدد المنتجات المسجلة حسب الفئة.</p>
                    </div>
                </div>
                <div class="category-list" id="categoryChart"></div>
            </section>
        </div>

        <div>
            <section class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>إحصائيات مطبخي 📊</h2>
                        <p>نظرة سريعة على وضع المنتجات.</p>
                    </div>
                </div>

                <div class="chart-wrap">
                    <canvas id="productChart" height="210"></canvas>
                </div>

                <div class="chart-legend">
                    <span><i class="legend-dot" style="background:#7e9c68"></i> صالحة</span>
                    <span><i class="legend-dot" style="background:#e7a45b"></i> قريبة الانتهاء</span>
                    <span><i class="legend-dot" style="background:#c96e5b"></i> منتهية</span>
                </div>
            </section>

            <section class="panel">
                <div class="panel-heading">
                    <div>
                        <h2>إنجازاتنا 🌟</h2>
                        <p>كل خطوة صغيرة تصنع فرقًا.</p>
                    </div>
                </div>

                <div class="chart-wrap">
                    <canvas id="progressChart" height="185"></canvas>
                </div>

                <div class="tips" style="margin-top:15px">
                    <strong>💚 نصيحة اليوم</strong>
                    <span id="dailyTip">
                        رتبي المنتجات حسب تاريخ الانتهاء.
                    </span>
                </div>
            </section>
        </div>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>اختصارات سريعة ✨</h2>
                <p>انتقلي إلى القسم الذي تحتاجينه.</p>
            </div>
        </div>

        <div class="quick-links">
            <a class="quick-link" href="products-page.php">
                <span>🧺</span>إدارة المنتجات
            </a>

            <a class="quick-link" href="recipes.php">
                <span>🍲</span>اكتشفي وصفة
            </a>

            <a class="quick-link" href="shopping.php">
                <span>🛒</span>قائمة التسوق
            </a>
        </div>
    </section>

    <section class="panel">
        <h2 class="section-title">إنجازاتي 🌟</h2>
        <p class="muted">اجمعي النقاط، أكملي التحديات، وارتقي بمستواك!</p>

        <div class="game-stats">
            <div class="game-stat">
                <span>⭐ مجموع النقاط</span>
                <strong id="gamePoints">0</strong>
            </div>

            <div class="game-stat">
                <span>🏆 مستوى حسابك</span>
                <strong id="gameLevel">مبتدئة</strong>
            </div>

            <div class="game-stat">
                <span>🎖️ الإنجازات المفتوحة</span>
                <strong id="gameBadgeCount">0 / 5</strong>
            </div>
        </div>

        <h3 id="gameLevelTitle">🌱 مبتدئة</h3>
        <div class="game-progress">
            <div id="gameLevelProgress"></div>
        </div>
        <p class="muted" id="gameNextLevel">ابدئي باستخدام منتجاتك لجمع النقاط.</p>
    </section>

    <section class="panel">
        <h2 class="section-title">🍲 سجّلي استخدام منتج</h2>
        <p class="muted">
            اختاري منتجًا من مخزونك وسجّلي الكمية المستخدمة.
            تحصلين على 10 نقاط لكل عملية تسجيل.
        </p>

        <form id="gameUseForm" class="game-form">
            <div class="field">
                <label for="gameProductSelect">المنتج المستخدم</label>
                <select id="gameProductSelect" required>
                    <option value="">اختاري منتجًا</option>
                </select>
            </div>

            <div class="field">
                <label for="gameUsedQuantity">الكمية المستخدمة</label>
                <input id="gameUsedQuantity" type="number" min="1" step="1" value="1" required>
            </div>

            <button class="primary-btn" type="submit">+ تسجيل الاستخدام</button>
        </form>

        <div class="message" id="gameUseMessage"></div>
    </section>

    <section class="panel">
        <h2 class="section-title">🎯 تحديات الأسبوع</h2>
        <p class="muted">تتجدد التحديات كل يوم اثنين.</p>
        <div id="gameChallenges">
            <p class="muted">جاري تحميل التحديات...</p>
        </div>
        <div class="message" id="gameChallengeMessage"></div>
    </section>

    <section class="panel">
        <h2 class="section-title">🏅 إنجازاتي وشاراتي</h2>
        <div class="game-badges" id="gameBadges"></div>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>📋 سجل استخدام الطعام</h2>
                <p>آخر عمليات الاستخدام المسجلة.</p>
            </div>
            <button class="secondary-btn" id="gameRefreshBtn" type="button">
                تحديث
            </button>
        </div>
        <div id="gameHistory">
            <p class="muted">جاري تحميل السجل...</p>
        </div>
    </section>

    <div class="footer">
        لا ترميها 🌱 — نحافظ على النعمة ونقلل هدر الطعام
    </div>

</main>

<script>
const PROFILE_KEY = "latarmihaProfile";
const SHOPPING_KEY = "latarmihaShoppingList";

const DB_PROFILE = <?php
    echo json_encode([
        "name" => $user["name"],
        "email" => $user["email"]
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG |
       JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>;

const FAMILY_CSRF = <?php
    echo json_encode(
        $_SESSION["family_csrf"],
        JSON_HEX_TAG | JSON_HEX_AMP |
        JSON_HEX_APOS | JSON_HEX_QUOT
    );
?>;

const PRODUCTS_CSRF = <?php
    echo json_encode(
        $_SESSION["products_csrf"],
        JSON_HEX_TAG | JSON_HEX_AMP |
        JSON_HEX_APOS | JSON_HEX_QUOT
    );
?>;

const $ = id => document.getElementById(id);

let familyMembers = [];
let databaseProducts = [];
let productsLoaded = false;
let gameData = null;

function readStorage(key, fallback) {
    try {
        return JSON.parse(localStorage.getItem(key)) ?? fallback;
    } catch (error) {
        return fallback;
    }
}

function saveStorage(key, value) {
    localStorage.setItem(key, JSON.stringify(value));
}

function getProducts() {
    return databaseProducts;
}

function getExpiryDate(product) {
    return product.expiry || product.expiry_date ||
           product.expiryDate || "";
}

function getCategory(product) {
    return product.category || "أخرى";
}

function getShoppingItems() {
    const items = readStorage(SHOPPING_KEY, []);
    return Array.isArray(items) ? items : [];
}

function isBought(item) {
    return item.bought === true ||
           item.completed === true ||
           item.purchased === true ||
           item.done === true;
}

function getProductStatus(product) {
    const expiry = getExpiryDate(product);

    if (!expiry) return "valid";

    const date = new Date(expiry + "T00:00:00");

    if (Number.isNaN(date.getTime())) return "valid";

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const days = Math.round((date - today) / 86400000);

    if (days < 0) return "expired";
    if (days <= 30) return "expiring";
    return "valid";
}

async function loadDatabaseProducts() {
    try {
        const response = await fetch("products_api.php", {
            credentials: "same-origin",
            cache: "no-store"
        });

        if (response.status === 401) {
            location.href = "login.html";
            return;
        }

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "تعذر تحميل المنتجات");
        }

        databaseProducts = Array.isArray(result.products)
            ? result.products
            : [];

        productsLoaded = true;
        updateDashboard();
        updateGameProductOptions();

    } catch (error) {
        productsLoaded = false;
        $("categoryChart").textContent =
            "تعذر تحميل المنتجات من قاعدة البيانات";
        $("gameUseMessage").textContent = error.message;
    }
}

function loadProfile() {
    const profile = readStorage(PROFILE_KEY, {});

    $("fullName").value = DB_PROFILE.name || "";
    $("email").value = DB_PROFILE.email || "";
    $("phone").value = profile.phone || "";
    $("householdSize").value =
        String(profile.householdSize || "1");

    updateProfileDisplay();
}

function updateProfileDisplay() {
    $("profileDisplayName").textContent =
        $("fullName").value.trim() || "مستخدمتنا العزيزة";
}

function setProfileEditing(editing) {
    ["fullName", "email", "phone", "householdSize"].forEach(id => {
        $(id).disabled = !editing;
    });

    $("profileActions").style.display = editing ? "flex" : "none";
    $("editProfileBtn").style.display = editing ? "none" : "inline-block";
}

$("editProfileBtn").addEventListener("click", () => {
    $("profileMessage").textContent = "";
    setProfileEditing(true);
});

$("cancelEditBtn").addEventListener("click", () => {
    loadProfile();
    setProfileEditing(false);
    $("profileMessage").textContent = "";
});

$("profileForm").addEventListener("submit", async event => {
    event.preventDefault();

    const profile = {
        name: $("fullName").value.trim(),
        email: $("email").value.trim(),
        phone: $("phone").value.trim(),
        householdSize: $("householdSize").value
    };

    if (!profile.name || !profile.email) {
        $("profileMessage").textContent =
            "يرجى إدخال الاسم والبريد الإلكتروني";
        return;
    }

    const button = $("profileForm").querySelector('[type="submit"]');
    button.disabled = true;

    try {
        const response = await fetch("update_profile.php", {
            method: "POST",
            credentials: "same-origin",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({
                name: profile.name,
                email: profile.email
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "تعذر حفظ البيانات");
        }

        DB_PROFILE.name = result.name;
        DB_PROFILE.email = result.email;

        $("fullName").value = result.name;
        $("email").value = result.email;

        saveStorage(PROFILE_KEY, {
            phone: profile.phone,
            householdSize: profile.householdSize
        });

        updateProfileDisplay();
        setProfileEditing(false);

        $("profileMessage").textContent =
            "تم حفظ بيانات حسابك بنجاح 🌱";

    } catch (error) {
        $("profileMessage").textContent = error.message;
    } finally {
        button.disabled = false;
    }
});

async function familyRequest(data) {
    const response = await fetch("family_api.php", {
        method: "POST",
        credentials: "same-origin",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify({
            ...data,
            csrf_token: FAMILY_CSRF
        })
    });

    const result = await response.json();

    if (!response.ok || !result.success) {
        throw new Error(result.message || "حدث خطأ");
    }

    return result;
}

async function loadFamily() {
    try {
        const response = await fetch("family_api.php", {
            credentials: "same-origin",
            cache: "no-store"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "تعذر تحميل العائلة");
        }

        familyMembers = Array.isArray(result.members)
            ? result.members
            : [];

        renderFamily();

    } catch (error) {
        $("familyList").textContent = "تعذر تحميل أفراد العائلة";
        $("familyMessage").textContent = error.message;
    }
}

function renderFamily() {
    const list = $("familyList");
    $("familyCount").textContent = familyMembers.length;
    list.replaceChildren();

    if (!familyMembers.length) {
        list.innerHTML =
            '<div class="empty-state">ما أضفتي أفراد لعائلتك إلى الآن 🌱</div>';
        return;
    }

    familyMembers.forEach(member => {
        const row = document.createElement("div");
        row.className = "family-member";

        const info = document.createElement("div");
        info.className = "member-info";

        const avatar = document.createElement("div");
        avatar.className = "member-avatar";
        avatar.textContent = "👤";

        const details = document.createElement("div");

        const name = document.createElement("h3");
        name.textContent = member.member_name;

        const relation = document.createElement("p");
        relation.textContent = member.relation;

        details.append(name, relation);
        info.append(avatar, details);

        const remove = document.createElement("button");
        remove.className = "delete-btn";
        remove.textContent = "حذف";

        remove.addEventListener("click", async () => {
            if (!confirm("متأكدة تبغين حذف هذا الفرد؟")) return;

            remove.disabled = true;

            try {
                await familyRequest({
                    action: "delete",
                    member_id: member.member_id
                });

                await loadFamily();
                $("familyMessage").textContent =
                    "تم حذف فرد العائلة بنجاح 💚";

            } catch (error) {
                $("familyMessage").textContent = error.message;
                remove.disabled = false;
            }
        });

        row.append(info, remove);
        list.append(row);
    });
}

$("showFamilyFormBtn").addEventListener("click", () => {
    $("familyForm").style.display = "block";
    $("memberName").focus();
});

$("cancelFamilyBtn").addEventListener("click", () => {
    $("familyForm").reset();
    $("familyForm").style.display = "none";
});

$("familyForm").addEventListener("submit", async event => {
    event.preventDefault();

    const name = $("memberName").value.trim();
    const relation = $("memberRelation").value;

    if (!name || !relation) return;

    const button = $("familyForm").querySelector('[type="submit"]');
    button.disabled = true;

    try {
        await familyRequest({
            action: "add",
            name,
            relation
        });

        $("familyForm").reset();
        $("familyForm").style.display = "none";

        await loadFamily();
        $("familyMessage").textContent =
            "تمت إضافة فرد العائلة بنجاح 💚";

    } catch (error) {
        $("familyMessage").textContent = error.message;
    } finally {
        button.disabled = false;
    }
});

function renderCategoryChart(products) {
    const counts = {};

    products.forEach(product => {
        const category = getCategory(product);
        counts[category] = (counts[category] || 0) + 1;
    });

    const container = $("categoryChart");
    container.replaceChildren();

    const entries = Object.entries(counts)
        .sort((a, b) => b[1] - a[1]);

    if (!entries.length) {
        container.innerHTML =
            '<div class="empty-state">أضيفي منتجاتك عشان يظهر توزيعها هنا 🥬</div>';
        return;
    }

    const max = Math.max(...entries.map(x => x[1]), 1);

    entries.forEach(([category, count]) => {
        const row = document.createElement("div");
        row.className = "category-row";

        const label = document.createElement("span");
        label.textContent = category;

        const track = document.createElement("div");
        track.className = "bar-track";

        const fill = document.createElement("div");
        fill.className = "bar-fill";
        fill.style.width = (count / max * 100) + "%";

        track.append(fill);

        const number = document.createElement("strong");
        number.textContent = count;

        row.append(label, track, number);
        container.append(row);
    });
}

function prepareCanvas(id, height) {
    const canvas = $(id);
    const ctx = canvas.getContext("2d");
    const width = Math.max(canvas.getBoundingClientRect().width, 250);
    const ratio = window.devicePixelRatio || 1;

    canvas.width = width * ratio;
    canvas.height = height * ratio;

    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.clearRect(0, 0, width, height);

    return {ctx, width};
}

function drawProductChart(products) {
    const {ctx, width} = prepareCanvas("productChart", 210);

    const values = [
        products.filter(p => getProductStatus(p) === "valid").length,
        products.filter(p => getProductStatus(p) === "expiring").length,
        products.filter(p => getProductStatus(p) === "expired").length
    ];

    const labels = ["صالحة", "قريبة الانتهاء", "منتهية"];
    const colors = ["#7e9c68", "#e7a45b", "#c96e5b"];
    const max = Math.max(...values, 1);
    const chartWidth = width - 30;

    values.forEach((value, i) => {
        const y = 22 + i * 58;

        ctx.fillStyle = "#73796f";
        ctx.font = "12px Tahoma";
        ctx.textAlign = "right";
        ctx.fillText(labels[i], width - 15, y - 6);

        ctx.fillStyle = "#f0f1e9";
        ctx.fillRect(15, y, chartWidth, 24);

        ctx.fillStyle = colors[i];
        ctx.fillRect(15, y, value / max * chartWidth, 24);

        ctx.fillStyle = "#30382d";
        ctx.textAlign = "left";
        ctx.fillText(String(value), 15, y - 6);
    });
}

function drawProgressChart() {
    const {ctx, width} = prepareCanvas("progressChart", 185);
    const products = getProducts();

    const valid = products.filter(
        p => getProductStatus(p) === "valid"
    ).length;

    const near = products.filter(
        p => getProductStatus(p) === "expiring"
    ).length;

    const progress = products.length
        ? Math.round(valid / products.length * 100)
        : 0;

    const centerX = width / 2;

    ctx.beginPath();
    ctx.arc(centerX, 78, 52, 0, Math.PI * 2);
    ctx.strokeStyle = "#edf0e7";
    ctx.lineWidth = 13;
    ctx.stroke();

    if (products.length) {
        ctx.beginPath();
        ctx.arc(
            centerX, 78, 52,
            -Math.PI / 2,
            -Math.PI / 2 + Math.PI * 2 * progress / 100
        );
        ctx.strokeStyle = "#7e9c68";
        ctx.lineWidth = 13;
        ctx.lineCap = "round";
        ctx.stroke();
    }

    ctx.fillStyle = "#35552f";
    ctx.font = "bold 23px Tahoma";
    ctx.textAlign = "center";
    ctx.fillText(progress + "%", centerX, 85);

    ctx.fillStyle = "#73796f";
    ctx.font = "12px Tahoma";
    ctx.fillText("منتجات صالحة لأكثر من 30 يومًا", centerX, 157);

    $("dailyTip").textContent = near
        ? "عندك " + near + " منتج قريب من الانتهاء. استخدميه في وصفة اليوم 💚"
        : "رتبي المنتجات حسب تاريخ الانتهاء، واستخدمي الأقدم أولًا.";
}

function updateShoppingCount() {
    $("shoppingCount").textContent =
        getShoppingItems().filter(item => !isBought(item)).length;
}

function updateDashboard() {
    const products = getProducts();

    $("totalProducts").textContent = products.length;
    $("expiringProducts").textContent =
        products.filter(p => getProductStatus(p) === "expiring").length;

    updateShoppingCount();
    renderCategoryChart(products);
    drawProductChart(products);
    drawProgressChart();
}

function updateGameProductOptions() {
    const select = $("gameProductSelect");
    const current = select.value;

    select.replaceChildren();

    const placeholder = document.createElement("option");
    placeholder.value = "";
    placeholder.textContent = "اختاري منتجًا";
    select.appendChild(placeholder);

    databaseProducts.forEach(product => {
        const option = document.createElement("option");
        option.value = String(product.id);
        option.textContent =
            product.name + " — الكمية: " + product.quantity;
        select.appendChild(option);
    });

    if (databaseProducts.some(p => String(p.id) === current)) {
        select.value = current;
    }
}

function gameLevel(points) {
    if (points >= 200) {
        return {
            name: "بطلة تقليل الهدر",
            icon: "🏆",
            min: 200,
            next: null
        };
    }

    if (points >= 100) {
        return {
            name: "صديقة البيئة",
            icon: "🌿",
            min: 100,
            next: 200
        };
    }

    return {
        name: "مبتدئة",
        icon: "🌱",
        min: 0,
        next: 100
    };
}

function gameChallenges() {
    return [
        {id: "use1", name: "خطوة خضراء", target: 1, points: 15},
        {id: "use3", name: "مطبخ واعي", target: 3, points: 25},
        {id: "use5", name: "محاربة الهدر", target: 5, points: 40}
    ];
}

function gameBadges(data) {
    return [
        {
            emoji: "🌱",
            name: "البداية الخضراء",
            unlocked: data.usedCount >= 1
        },
        {
            emoji: "🥬",
            name: "وداعًا للهدر",
            unlocked: data.usedCount >= 5
        },
        {
            emoji: "🌟",
            name: "نجمة المطبخ",
            unlocked: data.usedCount >= 10
        },
        {
            emoji: "⭐",
            name: "جامعة النقاط",
            unlocked: data.points >= 100
        },
        {
            emoji: "🎯",
            name: "منجزة التحديات",
            unlocked: data.totalClaims >= 1
        }
    ];
}

function renderGame() {
    if (!gameData) return;

    const points = Number(gameData.points) || 0;
    const level = gameLevel(points);
    const badges = gameBadges(gameData);

    $("gamePoints").textContent = points;
    $("gameLevel").textContent = level.name;
    $("gameLevelTitle").textContent = level.icon + " " + level.name;

    $("gameBadgeCount").textContent =
        badges.filter(b => b.unlocked).length + " / 5";

    const progress = level.next
        ? (points - level.min) / (level.next - level.min) * 100
        : 100;

    $("gameLevelProgress").style.width =
        Math.max(0, Math.min(100, progress)) + "%";

    $("gameNextLevel").textContent = level.next
        ? "تحتاجين " + (level.next - points) +
          " نقطة للوصول إلى المستوى التالي."
        : "مبروك! وصلتي لأعلى مستوى حاليًا 🎉";

    const challengeContainer = $("gameChallenges");
    challengeContainer.replaceChildren();

    gameChallenges().forEach(challenge => {
        const progress = Math.min(
            Number(gameData.weeklyUses) || 0,
            challenge.target
        );

        const claimed = gameData.weeklyClaims.includes(challenge.id);

        const row = document.createElement("div");
        row.className = "game-challenge";

        const info = document.createElement("div");
        const title = document.createElement("h3");
        title.textContent = challenge.name;

        const desc = document.createElement("p");
        desc.textContent =
            "سجّلي استخدام " + challenge.target +
            " منتج (" + progress + "/" + challenge.target + ")";

        info.append(title, desc);

        const button = document.createElement("button");
        button.className = "secondary-btn";

        if (claimed) {
            button.textContent = "تم الاستلام ✓";
            button.disabled = true;
        } else if (progress >= challenge.target) {
            button.textContent = "+" + challenge.points + " نقطة";
            button.addEventListener("click", () => {
                claimGameChallenge(challenge.id, button);
            });
        } else {
            button.textContent = "+" + challenge.points + " نقطة";
            button.disabled = true;
        }

        row.append(info, button);
        challengeContainer.appendChild(row);
    });

    const badgeContainer = $("gameBadges");
    badgeContainer.replaceChildren();

    badges.forEach(badge => {
        const card = document.createElement("div");
        card.className =
            "game-badge" + (badge.unlocked ? "" : " locked");

        const emoji = document.createElement("span");
        emoji.textContent = badge.emoji;

        const title = document.createElement("strong");
        title.textContent = badge.name;

        card.append(emoji, title);
        badgeContainer.appendChild(card);
    });

    const historyContainer = $("gameHistory");
    historyContainer.replaceChildren();

    if (!gameData.history.length) {
        historyContainer.innerHTML =
            '<div class="empty-state">ما سجلتي استخدام منتجات إلى الآن.</div>';
        return;
    }

    gameData.history.forEach(item => {
        const row = document.createElement("div");
        row.className = "game-history";

        const name = document.createElement("span");
        name.textContent =
            item.product_name + " — كمية " + item.used_quantity;

        const date = document.createElement("span");
        date.className = "muted";
        date.textContent = item.used_at;

        row.append(name, date);
        historyContainer.appendChild(row);
    });
}

async function loadGame() {
    try {
        const response = await fetch("account.php?game_api=stats", {
            credentials: "same-origin",
            cache: "no-store"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "تعذر تحميل الإنجازات");
        }

        gameData = result;
        renderGame();

    } catch (error) {
        $("gameChallengeMessage").textContent = error.message;
        $("gameHistory").textContent =
            "تعذر تحميل سجل الاستخدام";
    }
}

async function claimGameChallenge(id, button) {
    button.disabled = true;

    try {
        const response = await fetch("account.php?game_api=claim", {
            method: "POST",
            credentials: "same-origin",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({
                challenge_id: id,
                csrf_token: PRODUCTS_CSRF
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "تعذر استلام المكافأة");
        }

        $("gameChallengeMessage").textContent = result.message;
        await loadGame();

    } catch (error) {
        $("gameChallengeMessage").textContent = error.message;
        button.disabled = false;
    }
}

$("gameUseForm").addEventListener("submit", async event => {
    event.preventDefault();

    const id = Number($("gameProductSelect").value);
    const quantity = Number($("gameUsedQuantity").value);

    if (!Number.isInteger(id) || id < 1 ||
        !Number.isInteger(quantity) || quantity < 1) {
        $("gameUseMessage").textContent =
            "اختاري منتجًا وكمية صحيحة";
        return;
    }

    const product = databaseProducts.find(p => Number(p.id) === id);

    if (!product || quantity > Number(product.quantity)) {
        $("gameUseMessage").textContent =
            "الكمية المستخدمة أكبر من المتوفر";
        return;
    }

    const button = $("gameUseForm").querySelector('[type="submit"]');
    button.disabled = true;

    try {
        const response = await fetch("products_api.php", {
            method: "POST",
            credentials: "same-origin",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({
                action: "use",
                id,
                quantity,
                csrf_token: PRODUCTS_CSRF
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "تعذر تسجيل الاستخدام");
        }

        $("gameUseMessage").textContent = result.message;
        $("gameUsedQuantity").value = 1;

        await Promise.all([
            loadDatabaseProducts(),
            loadGame()
        ]);

    } catch (error) {
        $("gameUseMessage").textContent = error.message;
    } finally {
        button.disabled = false;
    }
});

$("gameRefreshBtn").addEventListener("click", async () => {
    await Promise.all([
        loadDatabaseProducts(),
        loadGame()
    ]);
});

$("todayDate").textContent =
    "📅 " + new Intl.DateTimeFormat("ar-SA", {
        year: "numeric",
        month: "long",
        day: "numeric"
    }).format(new Date());

$("logoutBtn").addEventListener("click", () => {
    if (confirm("متأكدة تبغين تسجيل الخروج؟")) {
        location.href = "logout.php";
    }
});

loadProfile();
setProfileEditing(false);
loadFamily();
loadDatabaseProducts();
loadGame();
updateShoppingCount();

window.addEventListener("resize", () => {
    if (productsLoaded) {
        drawProductChart(getProducts());
        drawProgressChart();
    }
});

window.addEventListener("pageshow", () => {
    loadDatabaseProducts();
    loadGame();
    updateShoppingCount();
});

window.addEventListener("storage", event => {
    if (event.key === SHOPPING_KEY) {
        updateShoppingCount();
    }
});
</script>

</body>
</html>