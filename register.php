<?php
header("Content-Type: application/json; charset=utf-8");

require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "طريقة الطلب غير مسموحة."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$name = trim($_POST["name"] ?? "");
$email = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";
$confirmPassword = $_POST["confirmPassword"] ?? "";

if ($name === "" || $email === "" || $password === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "يرجى تعبئة جميع الحقول."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "البريد الإلكتروني غير صحيح."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "كلمة المرور يجب أن تكون 6 أحرف على الأقل."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($password !== $confirmPassword) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "كلمتا المرور غير متطابقتين."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $check = $pdo->prepare(
        "SELECT user_id FROM `User` WHERE email = ?"
    );
    $check->execute([$email]);

    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "هذا البريد الإلكتروني مسجل من قبل."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    $sql = "INSERT INTO `User`
            (name, email, password, household_id)
            VALUES (?, ?, ?, NULL)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $name,
        $email,
        $hashedPassword
    ]);

    echo json_encode([
        "success" => true,
        "message" => "تم إنشاء الحساب بنجاح."
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "تعذر إنشاء الحساب، حاولي مرة أخرى."
    ], JSON_UNESCAPED_UNICODE);
}
?>