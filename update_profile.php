<?php
session_start();

header("Content-Type: application/json; charset=utf-8");

function sendResponse($status, $data) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

if (!isset($_SESSION["user_id"])) {
    sendResponse(401, [
        "success" => false,
        "message" => "يرجى تسجيل الدخول أولاً"
    ]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendResponse(405, [
        "success" => false,
        "message" => "طريقة الطلب غير مسموحة"
    ]);
}

require_once "db.php";

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    sendResponse(400, [
        "success" => false,
        "message" => "البيانات غير صحيحة"
    ]);
}

$name = trim($data["name"] ?? "");
$email = strtolower(trim($data["email"] ?? ""));

if (
    $name === "" ||
    strlen($name) > 255 ||
    strlen($email) > 255 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    sendResponse(400, [
        "success" => false,
        "message" => "يرجى إدخال اسم وبريد إلكتروني صحيح"
    ]);
}

try {
    $check = $pdo->prepare(
        "SELECT user_id FROM `user`
         WHERE email = ? AND user_id != ?
         LIMIT 1"
    );

    $check->execute([
        $email,
        $_SESSION["user_id"]
    ]);

    if ($check->fetch()) {
        sendResponse(409, [
            "success" => false,
            "message" => "البريد الإلكتروني مستخدم من قبل"
        ]);
    }

    $stmt = $pdo->prepare(
        "UPDATE `user`
         SET name = ?, email = ?
         WHERE user_id = ?"
    );

    $stmt->execute([
        $name,
        $email,
        $_SESSION["user_id"]
    ]);

    $_SESSION["user_name"] = $name;
    $_SESSION["user_email"] = $email;

    sendResponse(200, [
        "success" => true,
        "message" => "تم تحديث بيانات الحساب بنجاح",
        "name" => $name,
        "email" => $email
    ]);

} catch (PDOException $e) {
    sendResponse(500, [
        "success" => false,
        "message" => "حدث خطأ أثناء حفظ البيانات"
    ]);
}
?>