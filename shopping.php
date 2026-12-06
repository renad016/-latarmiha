<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

if (!isset($_SESSION["shopping_csrf"])) {
    $_SESSION["shopping_csrf"] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>قائمة المشتريات | لا ترميها</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .shopping-page {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .shopping-hero {
            background: linear-gradient(135deg, #e8eddf, #f8f7f1);
            padding: 38px;
            border-radius: 24px;
            margin-bottom: 25px;
            border: 1px solid #e6e5dc;
        }

        .shopping-hero h1 {
            color: #304832;
            margin: 0 0 12px;
            font-size: 30px;
        }

        .shopping-hero p {
            color: #687363;
            margin: 0;
            line-height: 1.9;
        }

        .shopping-card {
            background: #fff;
            border: 1px solid #e6e5dc;
            border-radius: 22px;
            padding: 28px;
            margin-bottom: 24px;
            box-shadow: 0 12px 35px rgba(48,72,50,.06);
        }

        .shopping-card h2 {
            color: #304832;
            margin: 0 0 18px;
            font-size: 21px;
        }

        .shopping-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1.3fr auto;
            gap: 12px;
            margin: 20px 0;
        }

        .shopping-form input,
        .shopping-form select {
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
            padding: 13px;
            border: 1px solid #dedfd5;
            border-radius: 12px;
            background: #fff;
            color: #29352a;
            font: inherit;
            outline: none;
        }

        .shopping-form input:focus,
        .shopping-form select:focus {
            border-color: #526b43;
            box-shadow: 0 0 0 3px rgba(82,107,67,.10);
        }

        .shopping-form button,
        .suggest-btn {
            background: #526b43;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 13px 19px;
            cursor: pointer;
            font: inherit;
            font-weight: bold;
            transition: .2s;
        }

        .shopping-form button:hover,
        .suggest-btn:hover {
            background: #304832;
        }

        button:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        .shopping-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
            margin-top: 28px;
        }

        .shopping-stat {
            background: #f8f7f1;
            border: 1px solid #e6e5dc;
            border-radius: 16px;
            padding: 20px;
            color: #697265;
        }

        .shopping-stat strong {
            display: block;
            color: #304832;
            font-size: 28px;
            margin-top: 8px;
        }

        .shopping-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px 5px;
            border-bottom: 1px solid #eeeee7;
        }

        .shopping-item:last-child {
            border-bottom: none;
        }

        .shopping-item .item-name {
            flex: 1;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .shopping-item .item-name strong {
            color: #29352a;
            font-size: 16px;
        }

        .shopping-item.done .item-name strong {
            text-decoration: line-through;
            color: #8b9186;
        }

        .shopping-item input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: #526b43;
            cursor: pointer;
            flex-shrink: 0;
        }

        .item-info {
            color: #858a7f;
            font-size: 13px;
            margin-top: 5px;
        }

        .delete-item {
            border: none;
            background: #f8e9e5;
            color: #a33e2d;
            border-radius: 10px;
            padding: 9px 13px;
            cursor: pointer;
            font: inherit;
            flex-shrink: 0;
        }

        .delete-item:hover {
            background: #f2d8d1;
        }

        .empty-list {
            color: #858a7f;
            text-align: center;
            padding: 32px 10px;
            line-height: 1.9;
        }

        .shopping-note {
            color: #858a7f;
            font-size: 13px;
            margin: 18px 0 0;
        }

        .list-actions {
            margin-top: 18px;
        }

        .shopping-message {
            margin-top: 12px;
            min-height: 20px;
            font-size: 13px;
            color: #526b43;
        }

        .shopping-footer {
            text-align: center;
            padding: 28px 20px;
            color: #747b6e;
            border-top: 1px solid #e6e5dc;
            margin-top: 35px;
        }

        @media (max-width: 800px) {
            .shopping-form {
                grid-template-columns: 1fr 1fr;
            }

            .shopping-form input:first-child {
                grid-column: 1 / -1;
            }

            .shopping-form button {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 600px) {
            .shopping-page {
                margin: 20px auto;
                padding: 14px;
            }

            .shopping-hero {
                padding: 25px 20px;
            }

            .shopping-hero h1 {
                font-size: 25px;
            }

            .shopping-card {
                padding: 20px 16px;
            }

            .shopping-stats {
                gap: 8px;
            }

            .shopping-stat {
                padding: 13px 9px;
                font-size: 12px;
            }

            .shopping-stat strong {
                font-size: 23px;
            }

            .shopping-item {
                gap: 9px;
            }

            .delete-item {
                padding: 8px;
                font-size: 13px;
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

        <a href="products-page.php" class="active">مخزون الطعام</a>

        <a href="shopping.php">المشتريات</a>

        <a href="recipes.php">الوصفات</a>

        <a href="donations.php">التبرعات</a>

    </nav>

    <a href="account.php" class="header-button">
        حسابي ↗️
    </a>

</header>
<main class="shopping-page">

    <section class="shopping-hero">
        <h1>🛒 قائمة مشترياتك</h1>

        <p>
            خططي لمشترياتك، واشتري احتياجك، وقللي هدر الطعام.
        </p>
    </section>

    <section class="shopping-card">
        <h2>إضافة منتج للقائمة</h2>

        <form class="shopping-form" id="shoppingForm">

            <input
                type="text"
                id="productName"
                placeholder="اسم المنتج، مثل الحليب"
                maxlength="100"
                required
            >

            <input
                type="number"
                id="productQuantity"
                placeholder="الكمية"
                min="1"
                max="9999"
                value="1"
                required
            >

            <select id="productCategory">
                <option value="خضار وفواكه">خضار وفواكه</option>
                <option value="ألبان">ألبان</option>
                <option value="لحوم ودواجن">لحوم ودواجن</option>
                <option value="معلبات">معلبات</option>
                <option value="مواد غذائية">مواد غذائية</option>
                <option value="أخرى">أخرى</option>
            </select>

            <button type="submit" id="addShoppingBtn">
                + إضافة المنتج
            </button>

        </form>

        <p
            class="shopping-message"
            id="shoppingMessage"
            role="status"
        ></p>

        <div class="shopping-stats">

            <div class="shopping-stat">
                إجمالي المنتجات
                <strong id="totalCount">0</strong>
            </div>

            <div class="shopping-stat">
                تم شراؤها
                <strong id="boughtCount">0</strong>
            </div>

            <div class="shopping-stat">
                المتبقية
                <strong id="remainingCount">0</strong>
            </div>

        </div>
    </section>

    <section class="shopping-card">
        <h2>قائمة المنتجات</h2>

        <div id="shoppingList">
            <p class="empty-list">
                جاري تحميل قائمة المشتريات...
            </p>
        </div>

        <div class="list-actions">
            <button
                class="suggest-btn"
                id="clearBought"
                type="button"
            >
                حذف المنتجات التي تم شراؤها
            </button>
        </div>

        <p class="shopping-note">
            تُحفظ قائمتك في حسابك بقاعدة البيانات،
            ويمكنك الرجوع لها بعد تسجيل الدخول.
        </p>
    </section>

</main>

<footer class="shopping-footer">
    <p>
        لا ترميها 🌿 — نحافظ على النعمة ونقلل هدر الطعام
    </p>
</footer>

<script>
    const SHOPPING_CSRF = <?php
        echo json_encode(
            $_SESSION["shopping_csrf"],
            JSON_HEX_TAG |
            JSON_HEX_AMP |
            JSON_HEX_APOS |
            JSON_HEX_QUOT
        );
    ?>;

    const API_URL = "shopping_api.php";

    const form = document.getElementById("shoppingForm");
    const nameInput = document.getElementById("productName");
    const quantityInput = document.getElementById("productQuantity");
    const categoryInput = document.getElementById("productCategory");
    const list = document.getElementById("shoppingList");
    const message = document.getElementById("shoppingMessage");
    const addButton = document.getElementById("addShoppingBtn");
    const clearButton = document.getElementById("clearBought");

    let shoppingItems = [];
    let busy = false;

    function showMessage(text) {
        message.textContent = text;
    }

    async function apiRequest(data) {
        const response = await fetch(API_URL, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                ...data,
                csrf_token: SHOPPING_CSRF
            })
        });

        if (response.status === 401) {
            window.location.href = "login.html";
            throw new Error("يرجى تسجيل الدخول");
        }

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "حدث خطأ أثناء العملية"
            );
        }

        return result;
    }

    async function loadItems() {
        try {
            const response = await fetch(API_URL, {
                method: "GET",
                credentials: "same-origin",
                cache: "no-store"
            });

            if (response.status === 401) {
                window.location.href = "login.html";
                return;
            }

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || "تعذر تحميل المشتريات"
                );
            }

            shoppingItems = Array.isArray(result.items)
                ? result.items
                : [];

            renderList();

        } catch (error) {
            list.replaceChildren();

            const empty = document.createElement("p");
            empty.className = "empty-list";
            empty.textContent = "تعذر تحميل قائمة المشتريات";

            list.appendChild(empty);
            showMessage(error.message);
        }
    }

    function renderList() {
        list.replaceChildren();

        if (shoppingItems.length === 0) {
            const empty = document.createElement("p");
            empty.className = "empty-list";
            empty.textContent = "قائمتك فارغة، أضيفي أول منتج 🌿";

            list.appendChild(empty);
        }

        shoppingItems.forEach(item => {
            const row = document.createElement("div");

            row.className = "shopping-item" +
                (item.bought ? " done" : "");

            const checkbox = document.createElement("input");

            checkbox.type = "checkbox";
            checkbox.checked = item.bought;

            checkbox.setAttribute(
                "aria-label",
                "تم شراء " + item.name
            );

            checkbox.addEventListener("change", async () => {
                checkbox.disabled = true;

                try {
                    await apiRequest({
                        action: "toggle",
                        id: item.id,
                        bought: checkbox.checked
                    });

                    showMessage("تم تحديث حالة المنتج 💚");
                    await loadItems();

                } catch (error) {
                    checkbox.checked = item.bought;
                    showMessage(error.message);
                } finally {
                    checkbox.disabled = false;
                }
            });

            const details = document.createElement("div");
            details.className = "item-name";

            const title = document.createElement("strong");
            title.textContent = item.name;

            const info = document.createElement("div");
            info.className = "item-info";

            info.textContent =
                item.category + " • الكمية: " + item.quantity;

            details.append(title, info);

            const deleteButton = document.createElement("button");

            deleteButton.className = "delete-item";
            deleteButton.type = "button";
            deleteButton.textContent = "حذف";

            deleteButton.setAttribute(
                "aria-label",
                "حذف " + item.name
            );

            deleteButton.addEventListener("click", async () => {
                if (!confirm("متأكدة تبغين حذف هذا المنتج؟")) {
                    return;
                }

                deleteButton.disabled = true;

                try {
                    await apiRequest({
                        action: "delete",
                        id: item.id
                    });

                    showMessage("تم حذف المنتج بنجاح");
                    await loadItems();

                } catch (error) {
                    showMessage(error.message);
                } finally {
                    deleteButton.disabled = false;
                }
            });

            row.append(checkbox, details, deleteButton);
            list.appendChild(row);
        });

        const bought = shoppingItems.filter(
            item => item.bought
        ).length;

        document.getElementById("totalCount").textContent =
            shoppingItems.length;

        document.getElementById("boughtCount").textContent =
            bought;

        document.getElementById("remainingCount").textContent =
            shoppingItems.length - bought;
    }

    form.addEventListener("submit", async event => {
        event.preventDefault();

        if (busy) {
            return;
        }

        const name = nameInput.value.trim();
        const quantity = Number(quantityInput.value);

        if (
            !name ||
            !Number.isInteger(quantity) ||
            quantity < 1 ||
            quantity > 9999
        ) {
            showMessage("اكتبي اسم المنتج وكمية صحيحة");
            return;
        }

        busy = true;
        addButton.disabled = true;

        try {
            await apiRequest({
                action: "add",
                name: name,
                quantity: quantity,
                category: categoryInput.value
            });

            form.reset();
            quantityInput.value = "1";

            showMessage("تمت إضافة المنتج بنجاح 🌿");

            await loadItems();
            nameInput.focus();

        } catch (error) {
            showMessage(error.message);
        } finally {
            busy = false;
            addButton.disabled = false;
        }
    });

    clearButton.addEventListener("click", async () => {
        const boughtItems = shoppingItems.filter(
            item => item.bought
        );

        if (boughtItems.length === 0) {
            showMessage("ما فيه منتجات مشتراة لحذفها");
            return;
        }

        if (!confirm("متأكدة تبغين حذف كل المنتجات المشتراة؟")) {
            return;
        }

        clearButton.disabled = true;

        try {
            await apiRequest({
                action: "clear_bought"
            });

            showMessage("تم حذف المنتجات المشتراة بنجاح");
            await loadItems();

        } catch (error) {
            showMessage(error.message);
        } finally {
            clearButton.disabled = false;
        }
    });

    loadItems();
</script>

</body>
</html>