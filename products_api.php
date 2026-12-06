<?php
session_start();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function respond($status, $data)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION["user_id"])) {
    respond(401, [
        "success" => false,
        "message" => "يرجى تسجيل الدخول أولاً"
    ]);
}

require_once "db.php";

$userId = (int) $_SESSION["user_id"];

try {
    if ($_SERVER["REQUEST_METHOD"] === "GET") {
        $stmt = $pdo->prepare(
            "SELECT
                p.product_id AS id,
                p.name,
                p.quantity,
                p.purchase_date,
                p.expiry_date AS expiry,
                p.price,
                p.category_id,
                c.name AS category
             FROM product p
             INNER JOIN category c
                ON p.category_id = c.category_id
             WHERE p.user_id = ?
             ORDER BY p.product_id DESC"
        );

        $stmt->execute([$userId]);

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $categories = $pdo->query(
            "SELECT category_id, name
             FROM category
             ORDER BY name"
        )->fetchAll(PDO::FETCH_ASSOC);

        respond(200, [
            "success" => true,
            "products" => $products,
            "categories" => $categories
        ]);
    }

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        respond(405, [
            "success" => false,
            "message" => "طريقة الطلب غير مسموحة"
        ]);
    }

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        respond(400, [
            "success" => false,
            "message" => "البيانات المرسلة غير صحيحة"
        ]);
    }

    if (
        !isset($_SESSION["products_csrf"]) ||
        !is_string($data["csrf_token"] ?? null) ||
        !hash_equals(
            $_SESSION["products_csrf"],
            $data["csrf_token"]
        )
    ) {
        respond(403, [
            "success" => false,
            "message" => "حدثي الصفحة وحاولي مرة ثانية"
        ]);
    }

    $action = $data["action"] ?? "";

    if ($action === "add" || $action === "update") {
        $name = trim((string) ($data["name"] ?? ""));

        $categoryId = filter_var(
            $data["category_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $data["quantity"] ?? null,
            FILTER_VALIDATE_INT
        );

        $expiry = trim((string) ($data["expiry"] ?? ""));

        $priceInput = $data["price"] ?? null;
        $price = null;

        if ($priceInput !== null && $priceInput !== "") {
            $price = filter_var(
                $priceInput,
                FILTER_VALIDATE_FLOAT
            );

            if (
                $price === false ||
                $price < 0 ||
                $price > 99999999.99
            ) {
                respond(400, [
                    "success" => false,
                    "message" => "السعر غير صحيح"
                ]);
            }
        }

        $date = DateTimeImmutable::createFromFormat(
            "!Y-m-d",
            $expiry
        );

        if (
            $name === "" ||
            strlen($name) > 150 ||
            $categoryId === false ||
            $categoryId < 1 ||
            $quantity === false ||
            $quantity < 1 ||
            $quantity > 2147483647 ||
            !$date ||
            $date->format("Y-m-d") !== $expiry
        ) {
            respond(400, [
                "success" => false,
                "message" => "تأكدي من بيانات المنتج"
            ]);
        }

        if ($date < new DateTimeImmutable("today")) {
            respond(400, [
                "success" => false,
                "message" => "تاريخ الانتهاء في الماضي"
            ]);
        }

        $check = $pdo->prepare(
            "SELECT category_id
             FROM category
             WHERE category_id = ?"
        );

        $check->execute([$categoryId]);

        if (!$check->fetchColumn()) {
            respond(400, [
                "success" => false,
                "message" => "التصنيف غير موجود"
            ]);
        }

        if ($action === "add") {
            $stmt = $pdo->prepare(
                "INSERT INTO product
                 (name, quantity, purchase_date,
                  expiry_date, price, user_id, category_id)
                 VALUES (?, ?, CURDATE(), ?, ?, ?, ?)"
            );

            $stmt->execute([
                $name,
                $quantity,
                $expiry,
                $price,
                $userId,
                $categoryId
            ]);

            respond(200, [
                "success" => true,
                "message" => "تمت إضافة المنتج بنجاح 💚"
            ]);
        }

        $id = filter_var(
            $data["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id < 1) {
            respond(400, [
                "success" => false,
                "message" => "رقم المنتج غير صحيح"
            ]);
        }

        $stmt = $pdo->prepare(
            "UPDATE product
             SET name = ?,
                 quantity = ?,
                 expiry_date = ?,
                 price = ?,
                 category_id = ?
             WHERE product_id = ?
               AND user_id = ?"
        );

        $stmt->execute([
            $name,
            $quantity,
            $expiry,
            $price,
            $categoryId,
            $id,
            $userId
        ]);

        respond(200, [
            "success" => true,
            "message" => "تم تعديل المنتج بنجاح 💚"
        ]);
    }
if ($action === "use") {
        $id = filter_var(
            $data["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $amount = filter_var(
            $data["quantity"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $id === false ||
            $id < 1 ||
            $amount === false ||
            $amount < 1
        ) {
            respond(400, [
                "success" => false,
                "message" => "تأكدي من المنتج والكمية المستخدمة"
            ]);
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                "SELECT product_id, name, quantity, expiry_date
                 FROM product
                 WHERE product_id = ?
                   AND user_id = ?
                 FOR UPDATE"
            );

            $stmt->execute([$id, $userId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                $pdo->rollBack();

                respond(404, [
                    "success" => false,
                    "message" => "المنتج غير موجود"
                ]);
            }

            $available = (int) $product["quantity"];

            if ($amount > $available) {
                $pdo->rollBack();

                respond(400, [
                    "success" => false,
                    "message" => "الكمية المستخدمة أكبر من الكمية المتوفرة"
                ]);
            }

            $remaining = $available - $amount;

            if ($remaining === 0) {
                $stmt = $pdo->prepare(
                    "DELETE FROM product
                     WHERE product_id = ?
                       AND user_id = ?"
                );

                $stmt->execute([$id, $userId]);
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE product
                     SET quantity = ?
                     WHERE product_id = ?
                       AND user_id = ?"
                );

                $stmt->execute([
                    $remaining,
                    $id,
                    $userId
                ]);
            }

            $stmt = $pdo->prepare(
                "INSERT INTO food_usage
                 (user_id, product_id, product_name,
                  used_quantity, points_earned)
                 VALUES (?, ?, ?, ?, 10)"
            );

            $stmt->execute([
                $userId,
                $id,
                $product["name"],
                $amount
            ]);

            $pdo->commit();

            respond(200, [
                "success" => true,
                "message" => "تم تسجيل الاستخدام وحصلتي على 10 نقاط 🌿",
                "remaining_quantity" => $remaining,
                "points_earned" => 10
            ]);

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            respond(500, [
                "success" => false,
                "message" => "تعذر تسجيل استخدام المنتج"
            ]);
        }
    }
    
    if ($action === "delete") {
        $id = filter_var(
            $data["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id < 1) {
            respond(400, [
                "success" => false,
                "message" => "رقم المنتج غير صحيح"
            ]);
        }

        $stmt = $pdo->prepare(
            "DELETE FROM product
             WHERE product_id = ?
               AND user_id = ?"
        );

        $stmt->execute([$id, $userId]);

        respond(200, [
            "success" => true,
            "message" => "تم حذف المنتج بنجاح"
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