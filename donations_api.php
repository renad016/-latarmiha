<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once "db.php";

function sendResponse($success, $message = "", $extra = [], $status = 200)
{
    http_response_code($status);
    echo json_encode(
        array_merge([
            "success" => $success,
            "message" => $message
        ], $extra),
        JSON_UNESCAPED_UNICODE
    );
    exit();
}

if (!isset($_SESSION["user_id"])) {
    sendResponse(false, "يرجى تسجيل الدخول أولًا", [], 401);
}

$userId = (int) $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    try {
        $stmt = $pdo->prepare("
            SELECT
                donation_id AS id,
                food_name AS name,
                quantity,
                category,
                expiry_date AS expiry,
                food_condition AS `condition`,
                notes,
                status,
                created_at
            FROM donations
            WHERE user_id = ?
            ORDER BY donation_id DESC
        ");

        $stmt->execute([$userId]);

        sendResponse(true, "", [
            "donations" => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    } catch (PDOException $e) {
        sendResponse(false, "تعذر تحميل التبرعات", [], 500);
    }
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: GET, POST");
    sendResponse(false, "طريقة الطلب غير مدعومة", [], 405);
}

if (
    empty($_SESSION["donations_csrf"]) ||
    !isset($_POST["csrf"]) ||
    !hash_equals(
        $_SESSION["donations_csrf"],
        (string) $_POST["csrf"]
    )
) {
    sendResponse(false, "انتهت صلاحية الطلب، حدثي الصفحة", [], 403);
}

$action = $_POST["action"] ?? "";

try {
    if ($action === "add") {
        $name = trim($_POST["name"] ?? "");
        $quantity = trim($_POST["quantity"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $expiry = trim($_POST["expiry"] ?? "");
        $condition = trim($_POST["condition"] ?? "");
        $notes = trim($_POST["notes"] ?? "");

        $categories = [
            "وجبات جاهزة",
            "مخبوزات",
            "فواكه وخضار",
            "مواد غذائية مغلفة",
            "أخرى"
        ];

        $conditions = [
            "مغلف وغير مفتوح",
            "طازج ومحفوظ بشكل مناسب"
        ];

        if (
            $name === "" ||
            $quantity === "" ||
            $category === "" ||
            $condition === ""
        ) {
            sendResponse(false, "عبّي جميع الحقول المطلوبة", [], 422);
        }

        if (
            mb_strlen($name) > 100 ||
            mb_strlen($quantity) > 80 ||
            mb_strlen($notes) > 500 ||
            !in_array($category, $categories, true) ||
            !in_array($condition, $conditions, true)
        ) {
            sendResponse(false, "بعض البيانات المدخلة غير صحيحة", [], 422);
        }

        if ($expiry !== "") {
            $date = DateTimeImmutable::createFromFormat(
                "!Y-m-d",
                $expiry
            );

            if (
                !$date ||
                $date->format("Y-m-d") !== $expiry ||
                $expiry < date("Y-m-d")
            ) {
                sendResponse(
                    false,
                    "لا يمكن عرض طعام منتهي الصلاحية",
                    [],
                    422
                );
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO donations
            (
                user_id,
                food_name,
                quantity,
                category,
                expiry_date,
                food_condition,
                notes,
                status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, 'متاح')
        ");

        $stmt->execute([
            $userId,
            $name,
            $quantity,
            $category,
            $expiry !== "" ? $expiry : null,
            $condition,
            $notes
        ]);

        sendResponse(true, "تم حفظ التبرع بنجاح");
    }

    if ($action === "complete") {
        $id = filter_var(
            $_POST["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            sendResponse(false, "رقم التبرع غير صحيح", [], 422);
        }

        $stmt = $pdo->prepare("
            UPDATE donations
            SET status = 'تم التبرع'
            WHERE donation_id = ?
              AND user_id = ?
              AND status = 'متاح'
        ");

        $stmt->execute([$id, $userId]);

        if ($stmt->rowCount() === 0) {
            sendResponse(false, "التبرع غير متاح للتحديث", [], 404);
        }

        sendResponse(true, "تم تحديث حالة التبرع");
    }

    if ($action === "delete") {
        $id = filter_var(
            $_POST["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            sendResponse(false, "رقم التبرع غير صحيح", [], 422);
        }

        $stmt = $pdo->prepare("
            DELETE FROM donations
            WHERE donation_id = ? AND user_id = ?
        ");

        $stmt->execute([$id, $userId]);

        if ($stmt->rowCount() === 0) {
            sendResponse(false, "التبرع غير موجود", [], 404);
        }

        sendResponse(true, "تم حذف التبرع");
    }

    sendResponse(false, "العملية غير معروفة", [], 400);

} catch (PDOException $e) {
    sendResponse(false, "حدث خطأ أثناء حفظ البيانات", [], 500);
}
?>