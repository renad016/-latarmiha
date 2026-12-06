<?php
session_start();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function respond($status, $data)
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit();
}

if (!isset($_SESSION["user_id"])) {
    respond(401, [
        "success" => false,
        "message" => "يرجى تسجيل الدخول أولاً"
    ]);
}

require_once "db.php";

$user_id = (int) $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    try {
        $stmt = $pdo->prepare(
            "SELECT member_id, member_name, relation
             FROM family_members
             WHERE user_id = ?
             ORDER BY member_id DESC"
        );

        $stmt->execute([$user_id]);

        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

        respond(200, [
            "success" => true,
            "members" => $members
        ]);

    } catch (PDOException $e) {
        respond(500, [
            "success" => false,
            "message" => "تعذر تحميل أفراد العائلة"
        ]);
    }
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(405, [
        "success" => false,
        "message" => "طريقة الطلب غير مسموحة"
    ]);
}

$data = json_decode(
    file_get_contents("php://input"),
    true
);

if (!is_array($data)) {
    respond(400, [
        "success" => false,
        "message" => "البيانات غير صحيحة"
    ]);
}

$token = $data["csrf_token"] ?? "";

if (
    !is_string($token) ||
    !isset($_SESSION["family_csrf"]) ||
    !hash_equals($_SESSION["family_csrf"], $token)
) {
    respond(403, [
        "success" => false,
        "message" => "انتهت صلاحية الطلب، حدثي الصفحة وجربي مرة ثانية"
    ]);
}

$action = $data["action"] ?? "";

try {

    if ($action === "add") {

        $name = trim($data["name"] ?? "");
        $relation = trim($data["relation"] ?? "");

        $allowedRelations = [
            "الأم",
            "الأب",
            "الأخت",
            "الأخ",
            "الابنة",
            "الابن",
            "الزوج",
            "الزوجة",
            "أخرى"
        ];

        $nameLength = function_exists("mb_strlen")
            ? mb_strlen($name, "UTF-8")
            : strlen($name);

        if (
            $name === "" ||
            $nameLength > 100 ||
            !in_array($relation, $allowedRelations, true)
        ) {
            respond(400, [
                "success" => false,
                "message" => "يرجى إدخال اسم وصلة قرابة صحيحة"
            ]);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO family_members
             (user_id, member_name, relation)
             VALUES (?, ?, ?)"
        );

        $stmt->execute([
            $user_id,
            $name,
            $relation
        ]);

        respond(200, [
            "success" => true,
            "message" => "تمت إضافة فرد العائلة بنجاح"
        ]);
    }

    if ($action === "delete") {

        $member_id = filter_var(
            $data["member_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$member_id || $member_id < 1) {
            respond(400, [
                "success" => false,
                "message" => "رقم الفرد غير صحيح"
            ]);
        }

        $stmt = $pdo->prepare(
            "DELETE FROM family_members
             WHERE member_id = ?
             AND user_id = ?"
        );

        $stmt->execute([
            $member_id,
            $user_id
        ]);

        if ($stmt->rowCount() === 0) {
            respond(404, [
                "success" => false,
                "message" => "لم يتم العثور على فرد العائلة"
            ]);
        }

        respond(200, [
            "success" => true,
            "message" => "تم حذف فرد العائلة بنجاح"
        ]);
    }

    respond(400, [
        "success" => false,
        "message" => "العملية غير معروفة"
    ]);

} catch (PDOException $e) {

    respond(500, [
        "success" => false,
        "message" => "حدث خطأ أثناء التعامل مع قاعدة البيانات"
    ]);
}
?>