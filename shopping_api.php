<?php
session_start();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once "db.php";

function respond($success, $message = "", $data = [], $status = 200)
{
    http_response_code($status);

    echo json_encode(
        array_merge([
            "success" => $success,
            "message" => $message
        ], $data),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

if (!isset($_SESSION["user_id"])) {
    respond(false, "يرجى تسجيل الدخول أولًا", [], 401);
}

$userId = (int) $_SESSION["user_id"];

if (!isset($_SESSION["shopping_csrf"])) {
    $_SESSION["shopping_csrf"] = bin2hex(random_bytes(32));
}

function getShoppingListId($pdo)
{
    $stmt = $pdo->prepare(
        "SELECT list_id
         FROM shoppinglist
         WHERE name = ?
         LIMIT 1"
    );

    $stmt->execute(["My Shopping List"]);
    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int) $id;
    }

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO shoppinglist (name)
             VALUES (?)"
        );

        $stmt->execute(["My Shopping List"]);

        return (int) $pdo->lastInsertId();

    } catch (PDOException $e) {
        $stmt = $pdo->prepare(
            "SELECT list_id
             FROM shoppinglist
             WHERE name = ?
             LIMIT 1"
        );

        $stmt->execute(["My Shopping List"]);
        $id = $stmt->fetchColumn();

        if ($id !== false) {
            return (int) $id;
        }

        throw $e;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    try {
        $stmt = $pdo->prepare(
            "SELECT
                item_id AS id,
                name,
                quantity,
                category,
                status,
                list_id
             FROM shoppingitem
             WHERE user_id = ?
             ORDER BY item_id DESC"
        );

        $stmt->execute([$userId]);

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($items as &$item) {
            $item["id"] = (int) $item["id"];
            $item["quantity"] = (int) $item["quantity"];
            $item["list_id"] = (int) $item["list_id"];
            $item["bought"] = $item["status"] === "Completed";
        }

        unset($item);

        respond(true, "", [
            "items" => $items
        ]);

    } catch (PDOException $e) {
        respond(false, "تعذر تحميل المشتريات", [], 500);
    }
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(false, "طريقة الطلب غير مدعومة", [], 405);
}

$input = json_decode(file_get_contents("php://input"), true);

if (!is_array($input)) {
    respond(false, "بيانات الطلب غير صحيحة", [], 400);
}

$token = $input["csrf_token"] ?? "";

if (
    !is_string($token) ||
    !hash_equals($_SESSION["shopping_csrf"], $token)
) {
    respond(false, "انتهت صلاحية الطلب، حدثي الصفحة", [], 403);
}

$action = $input["action"] ?? "";

try {
    if ($action === "add") {
        $name = trim((string) ($input["name"] ?? ""));
        $category = trim((string) ($input["category"] ?? ""));

        $quantity = filter_var(
            $input["quantity"] ?? null,
            FILTER_VALIDATE_INT
        );

        $allowedCategories = [
            "خضار وفواكه",
            "ألبان",
            "لحوم ودواجن",
            "معلبات",
            "مواد غذائية",
            "أخرى"
        ];

        if (
            $name === "" ||
            mb_strlen($name, "UTF-8") > 100 ||
            !in_array($category, $allowedCategories, true) ||
            $quantity === false ||
            $quantity < 1 ||
            $quantity > 9999
        ) {
            respond(false, "اكتبي اسم المنتج والكمية والتصنيف بشكل صحيح", [], 422);
        }

        $listId = getShoppingListId($pdo);

        $stmt = $pdo->prepare(
            "INSERT INTO shoppingitem
                (name, status, user_id, list_id, quantity, category)
             VALUES (?, 'Pending', ?, ?, ?, ?)"
        );

        $stmt->execute([
            $name,
            $userId,
            $listId,
            $quantity,
            $category
        ]);

        respond(true, "تمت إضافة المنتج بنجاح");
    }

    if ($action === "toggle") {
        $id = filter_var(
            $input["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $bought = $input["bought"] ?? null;

        if (
            $id === false ||
            $id < 1 ||
            !is_bool($bought)
        ) {
            respond(false, "بيانات المنتج غير صحيحة", [], 422);
        }

        $status = $bought ? "Completed" : "Pending";

        $stmt = $pdo->prepare(
            "UPDATE shoppingitem
             SET status = ?
             WHERE item_id = ? AND user_id = ?"
        );

        $stmt->execute([
            $status,
            $id,
            $userId
        ]);

        respond(true, "تم تحديث حالة المنتج");
    }

    if ($action === "delete") {
        $id = filter_var(
            $input["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id < 1) {
            respond(false, "رقم المنتج غير صحيح", [], 422);
        }

        $stmt = $pdo->prepare(
            "DELETE FROM shoppingitem
             WHERE item_id = ? AND user_id = ?"
        );

        $stmt->execute([
            $id,
            $userId
        ]);

        respond(true, "تم حذف المنتج");
    }

    if ($action === "clear_bought") {
        $stmt = $pdo->prepare(
            "DELETE FROM shoppingitem
             WHERE user_id = ? AND status = 'Completed'"
        );

        $stmt->execute([$userId]);

        respond(true, "تم حذف المنتجات المشتراة");
    }

    respond(false, "العملية غير معروفة", [], 400);

} catch (PDOException $e) {
    respond(false, "حدث خطأ أثناء حفظ البيانات", [], 500);
}
?>