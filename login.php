<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit();
}

require_once "db.php";

$email = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    echo "<script>
        alert('يرجى إدخال البريد الإلكتروني وكلمة المرور');
        window.location.href = 'login.html';
    </script>";
    exit();
}

try {
    $stmt = $pdo->prepare(
        "SELECT user_id, name, email, password
         FROM `user`
         WHERE email = ?
         LIMIT 1"
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user["password"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["user_name"] = $user["name"];
        $_SESSION["user_email"] = $user["email"];

        echo "<script>
            alert('تم تسجيل الدخول بنجاح 💚');
            window.location.href = 'account.php';
        </script>";
        exit();
    }

    echo "<script>
        alert('البريد الإلكتروني أو كلمة المرور غير صحيحة');
        window.location.href = 'login.html';
    </script>";
    exit();

} catch (PDOException $e) {
    http_response_code(500);
    exit("حدث خطأ أثناء تسجيل الدخول.");
}
?>