<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

if (!isset($_SESSION["products_csrf"])) {
    $_SESSION["products_csrf"] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>منتجاتي | لا ترميها</title>
<link rel="stylesheet" href="css/style.css">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f7f4ed;
    color: #34412f;
    font-family: Tahoma, Arial, sans-serif;
}

.inventory-header {
    background: white;
    padding: 18px 5%;
    border-bottom: 1px solid #e8e8df;
}

.inventory-nav {
    max-width: 1150px;
    margin: auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    flex-wrap: wrap;
}

.inventory-logo {
    font-size: 24px;
    font-weight: bold;
    color: #496c37;
    text-decoration: none;
}

.inventory-links {
    display: flex;
    gap: 17px;
    flex-wrap: wrap;
}

.inventory-links a {
    text-decoration: none;
    color: #52604b;
    font-size: 14px;
}

.inventory-links a:hover {
    color: #789653;
}

.container {
    max-width: 1100px;
    margin: 35px auto;
    padding: 0 18px;
}

h1 {
    margin-bottom: 8px;
}

.sub {
    color: #777f70;
    line-height: 1.8;
    font-size: 14px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin: 25px 0;
}

.stat,
.panel {
    background: white;
    border: 1px solid #e6e7dc;
    border-radius: 16px;
    padding: 20px;
}

.stat span {
    color: #777f70;
    font-size: 13px;
}

.stat strong {
    display: block;
    font-size: 29px;
    color: #496c37;
    margin-top: 12px;
}

.panel {
    margin-bottom: 22px;
}

.panel h2 {
    font-size: 19px;
    margin-top: 0;
}

.formgrid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 13px;
}

label {
    display: block;
    font-size: 13px;
    margin-bottom: 7px;
}

input,
select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dfe2d7;
    border-radius: 9px;
    background: #fff;
    font: inherit;
}

button {
    border: 0;
    border-radius: 9px;
    padding: 12px 17px;
    background: #66864d;
    color: white;
    cursor: pointer;
    font: inherit;
}

button:hover {
    background: #496c37;
}

button:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.add {
    margin-top: 15px;
}

.searchrow {
    display: flex;
    gap: 10px;
    margin-bottom: 16px;
    flex-wrap: wrap;
}

.searchrow input {
    flex: 1;
    min-width: 180px;
}

.notice {
    padding: 13px 15px;
    border-radius: 10px;
    margin: 10px 0 17px;
    font-size: 13px;
    line-height: 1.8;
}

.warning {
    background: #fff2d9;
    color: #8a5b14;
}

.danger-notice {
    background: #ffebe7;
    color: #a23d30;
}

.success {
    background: #eaf4e4;
    color: #416437;
}

.tablewrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th,
td {
    text-align: right;
    padding: 13px 10px;
    border-bottom: 1px solid #eeeee7;
    font-size: 13px;
}

th {
    color: #727a6b;
    background: #fafbf7;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 7px;
    font-size: 11px;
}

.good {
    background: #e9f3e4;
    color: #416437;
}

.soon {
    background: #fff0d6;
    color: #946014;
}

.expired {
    background: #ffebe7;
    color: #a23d30;
}

.delete {
    background: #fff0ed;
    color: #a23d30;
    padding: 7px 10px;
}

.edit {
    background: #edf3e8;
    color: #416437;
    padding: 7px 10px;
    margin-left: 4px;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #7c8277;
}

.message {
    font-size: 13px;
    margin-top: 12px;
    color: #416437;
    min-height: 18px;
}

.message.error {
    color: #a23d30;
}

@media (max-width: 700px) {
    .stats {
        grid-template-columns: 1fr;
    }

    .formgrid {
        grid-template-columns: 1fr;
    }

    .container {
        margin-top: 23px;
    }

    .stat {
        padding: 15px;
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

<main class="container">

    <h1>🧺 منتجاتي</h1>

    <p class="sub">
        نظمي منتجات مطبخك، وتابعي تواريخ الصلاحية لتقليل هدر الطعام.
    </p>

    <div id="alerts"></div>

    <section class="stats">

        <div class="stat">
            <span>إجمالي المنتجات</span>
            <strong id="total">0</strong>
        </div>

        <div class="stat">
            <span>قريبة الانتهاء خلال 30 يومًا</span>
            <strong id="soonTotal">0</strong>
        </div>

        <div class="stat">
            <span>منتجات منتهية</span>
            <strong id="expiredTotal">0</strong>
        </div>

    </section>

    <section class="panel">

        <h2 id="formTitle">إضافة منتج جديد</h2>

        <form id="productForm">

            <div class="formgrid">

                <div>
                    <label for="productName">اسم المنتج *</label>
                    <input
                        id="productName"
                        maxlength="150"
                        required
                        placeholder="مثال: لبن"
                    >
                </div>

                <div>
                    <label for="category">الفئة *</label>
                    <select id="category" required>
                        <option value="">جاري تحميل الفئات...</option>
                    </select>
                </div>

                <div>
                    <label for="quantity">الكمية *</label>
                    <input
                        id="quantity"
                        required
                        min="1"
                        step="1"
                        type="number"
                        value="1"
                    >
                </div>

                <div>
                    <label for="unit">وحدة القياس</label>
                    <select id="unit">
                        <option>حبة</option>
                        <option>علبة</option>
                        <option>كيس</option>
                        <option>كيلو</option>
                        <option>جرام</option>
                        <option>لتر</option>
                        <option>عبوة</option>
                    </select>
                    <small class="sub">
                        وحدة القياس للعرض فقط حاليًا.
                    </small>
                </div>

                <div>
                    <label for="expiryDate">
                        تاريخ انتهاء الصلاحية *
                    </label>
                    <input
                        id="expiryDate"
                        required
                        type="date"
                    >
                </div>

                <div>
                    <label for="price">
                        السعر بالريال (اختياري)
                    </label>
                    <input
                        id="price"
                        type="number"
                        min="0"
                        max="99999999.99"
                        step="0.01"
                        placeholder="0.00"
                    >
                </div>

            </div>

            <button
                class="add"
                type="submit"
                id="saveBtn"
            >
                + إضافة المنتج
            </button>

            <button
                type="button"
                id="cancelEdit"
                style="display:none;background:#888;margin-top:15px"
            >
                إلغاء التعديل
            </button>

            <div id="formMessage" class="message"></div>

        </form>

    </section>

    <section class="panel">

        <h2>قائمة المنتجات</h2>

        <div class="searchrow">

            <input
                id="search"
                placeholder="🔍 ابحثي عن منتج، مثل: لبن"
            >

            <select
                id="filterCategory"
                style="max-width:180px"
            >
                <option value="">كل الفئات</option>
            </select>

            <select
                id="filterStatus"
                style="max-width:190px"
            >
                <option value="">كل حالات الصلاحية</option>
                <option value="valid">صالحة</option>
                <option value="soon">قريبة الانتهاء</option>
                <option value="expired">منتهية</option>
            </select>

        </div>

        <div id="searchMessage" class="sub"></div>

        <div class="tablewrap">

            <table>

                <thead>
                    <tr>
                        <th>المنتج</th>
                        <th>الفئة</th>
                        <th>الكمية</th>
                        <th>انتهاء الصلاحية</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>

                <tbody id="productRows">
                    <tr>
                        <td colspan="6" class="empty">
                            جاري تحميل المنتجات...
                        </td>
                    </tr>
                </tbody>

            </table>

        </div>

    </section>

</main>

<script>

const CSRF_TOKEN = <?php
echo json_encode(
    $_SESSION["products_csrf"],
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT
);
?>;

const API_URL = "products_api.php";

let allProducts = [];
let allCategories = [];
let editingId = null;
let isSaving = false;

const $ = id => document.getElementById(id);

function showMessage(message, error = false) {
    $("formMessage").textContent = message;
    $("formMessage").classList.toggle("error", error);
}

async function parseResponse(response) {

    const contentType =
        response.headers.get("content-type") || "";

    if (!contentType.includes("application/json")) {
        throw new Error(
            "تعذر الاتصال بملف products_api.php"
        );
    }

    const data = await response.json();

    if (response.status === 401) {
        window.location.href = "login.html";
        throw new Error("يرجى تسجيل الدخول أولًا");
    }

    if (!response.ok || !data.success) {
        throw new Error(
            data.message || "حدث خطأ أثناء العملية"
        );
    }

    return data;
}

async function sendRequest(payload) {

    const response = await fetch(API_URL, {
        method: "POST",
        credentials: "same-origin",
        cache: "no-store",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            ...payload,
            csrf_token: CSRF_TOKEN
        })
    });

    return parseResponse(response);
}

async function loadProducts() {

    const response = await fetch(API_URL, {
        method: "GET",
        credentials: "same-origin",
        cache: "no-store"
    });

    const data = await parseResponse(response);

    allProducts = Array.isArray(data.products)
        ? data.products
        : [];

    allCategories = Array.isArray(data.categories)
        ? data.categories
        : [];

    renderCategories();
    render();
}

function renderCategories() {

    const selected = $("category").value;
    const selectedFilter = $("filterCategory").value;

    $("category").replaceChildren();
    $("filterCategory").replaceChildren();

    const first = document.createElement("option");
    first.value = "";
    first.textContent = "اختاري الفئة";
    $("category").appendChild(first);

    const all = document.createElement("option");
    all.value = "";
    all.textContent = "كل الفئات";
    $("filterCategory").appendChild(all);

    allCategories.forEach(category => {

        const option = document.createElement("option");
        option.value = String(category.category_id);
        option.textContent = category.name;

        $("category").appendChild(option);

        const filterOption = document.createElement("option");
        filterOption.value = String(category.category_id);
        filterOption.textContent = category.name;

        $("filterCategory").appendChild(filterOption);

    });

    $("category").value = selected;
    $("filterCategory").value = selectedFilter;
}

function expiryOf(product) {
    return product.expiry || "";
}

function statusOf(product) {

    const expiry = expiryOf(product);

    if (!expiry) return "valid";

    const date = new Date(expiry + "T00:00:00");

    if (Number.isNaN(date.getTime())) {
        return "valid";
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const days = Math.round(
        (date.getTime() - today.getTime()) / 86400000
    );

    if (days < 0) return "expired";
    if (days <= 30) return "soon";

    return "valid";
}

function statusLabel(product) {

    const status = statusOf(product);

    const badge = document.createElement("span");
    badge.classList.add("badge");

    if (status === "expired") {
        badge.classList.add("expired");
        badge.textContent = "منتهي الصلاحية";
    } else if (status === "soon") {
        badge.classList.add("soon");
        badge.textContent = "قريب الانتهاء";
    } else {
        badge.classList.add("good");
        badge.textContent = "صالح";
    }

    return badge;
}

function render() {

    const soon = allProducts.filter(
        p => statusOf(p) === "soon"
    );

    const expired = allProducts.filter(
        p => statusOf(p) === "expired"
    );

    $("total").textContent = allProducts.length;
    $("soonTotal").textContent = soon.length;
    $("expiredTotal").textContent = expired.length;

    $("alerts").replaceChildren();

    if (expired.length) {

        const notice = document.createElement("div");
        notice.className = "notice danger-notice";

        notice.textContent =
            "⚠️ انتبهي: عندك " +
            expired.length +
            " منتج منتهي الصلاحية.";

        $("alerts").appendChild(notice);
    }

    if (soon.length) {

        const notice = document.createElement("div");
        notice.className = "notice warning";

        notice.textContent =
            "⏳ عندك " +
            soon.length +
            " منتج قريب من انتهاء الصلاحية خلال 30 يومًا: " +
            soon.map(p => p.name).join("، ");

        $("alerts").appendChild(notice);
    }

    if (
        !expired.length &&
        !soon.length &&
        allProducts.length
    ) {

        const notice = document.createElement("div");
        notice.className = "notice success";

        notice.textContent =
            "💚 ممتاز! ما عندك منتجات منتهية أو قريبة من الانتهاء.";

        $("alerts").appendChild(notice);
    }

    const query = $("search").value.trim().toLowerCase();
    const categoryId = $("filterCategory").value;
    const status = $("filterStatus").value;

    const filtered = allProducts.filter(product => {

        const name = String(
            product.name || ""
        ).toLowerCase();

        const categoryName = String(
            product.category || ""
        ).toLowerCase();

        const matchesSearch =
            name.includes(query) ||
            categoryName.includes(query);

        const matchesCategory =
            !categoryId ||
            String(product.category_id) === categoryId;

        const matchesStatus =
            !status ||
            statusOf(product) === status;

        return (
            matchesSearch &&
            matchesCategory &&
            matchesStatus
        );
    });

    $("searchMessage").textContent =
        query || categoryId || status
            ? "عدد النتائج: " + filtered.length
            : "";

    const rows = $("productRows");
    rows.replaceChildren();

    if (!filtered.length) {

        const tr = document.createElement("tr");
        const td = document.createElement("td");

        td.colSpan = 6;
        td.className = "empty";

        td.textContent = allProducts.length
            ? "ما لقينا منتج يطابق البحث."
            : "ما أضفتي منتجات حتى الآن.";

        tr.appendChild(td);
        rows.appendChild(tr);

        return;
    }

    filtered.forEach(product => {

        const tr = document.createElement("tr");

        function addCell(value) {
            const td = document.createElement("td");
            td.textContent = String(value ?? "");
            tr.appendChild(td);
            return td;
        }

        addCell(product.name);
        addCell(product.category || "أخرى");
        addCell(product.quantity);
        addCell(product.expiry);

        const statusCell = document.createElement("td");
        statusCell.appendChild(statusLabel(product));
        tr.appendChild(statusCell);

        const actionsCell = document.createElement("td");

        const editButton = document.createElement("button");
        editButton.type = "button";
        editButton.className = "edit";
        editButton.textContent = "تعديل";

        editButton.addEventListener("click", () => {
            editProduct(product.id);
        });

        const deleteButton = document.createElement("button");
        deleteButton.type = "button";
        deleteButton.className = "delete";
        deleteButton.textContent = "حذف";

        deleteButton.addEventListener("click", () => {
            deleteProduct(product.id, deleteButton);
        });

        actionsCell.append(editButton, deleteButton);
        tr.appendChild(actionsCell);

        rows.appendChild(tr);
    });
}

function resetForm() {

    editingId = null;

    $("productForm").reset();
    $("quantity").value = 1;

    $("formTitle").textContent = "إضافة منتج جديد";
    $("saveBtn").textContent = "+ إضافة المنتج";

    $("cancelEdit").style.display = "none";
}

$("productForm").addEventListener(
    "submit",
    async event => {

        event.preventDefault();

        if (isSaving) return;

        const name = $("productName").value.trim();
        const categoryId = Number($("category").value);
        const quantity = Number($("quantity").value);
        const expiry = $("expiryDate").value;

        const price = $("price").value === ""
            ? null
            : Number($("price").value);

        if (
            !name ||
            !Number.isInteger(categoryId) ||
            categoryId <= 0 ||
            !Number.isInteger(quantity) ||
            quantity <= 0 ||
            !expiry ||
            (
                price !== null &&
                (!Number.isFinite(price) || price < 0)
            )
        ) {
            showMessage(
                "تأكدي من إدخال البيانات بشكل صحيح.",
                true
            );
            return;
        }

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        if (new Date(expiry + "T00:00:00") < today) {
            showMessage(
                "تاريخ الانتهاء لا يمكن أن يكون في الماضي.",
                true
            );
            return;
        }

        const data = {
            action: editingId === null
                ? "add"
                : "update",
            name: name,
            category_id: categoryId,
            quantity: quantity,
            expiry: expiry,
            price: price
        };

        if (editingId !== null) {
            data.id = editingId;
        }

        isSaving = true;
        $("saveBtn").disabled = true;

        showMessage("جاري حفظ المنتج...");

        try {

            const result = await sendRequest(data);

            resetForm();
            await loadProducts();

            showMessage(
                result.message || "تم حفظ المنتج بنجاح."
            );

        } catch (error) {

            showMessage(error.message, true);

        } finally {

            isSaving = false;
            $("saveBtn").disabled = false;
        }
    }
);

function editProduct(id) {

    const product = allProducts.find(
        p => Number(p.id) === Number(id)
    );

    if (!product) return;

    editingId = Number(product.id);

    $("productName").value = product.name;
    $("category").value = String(product.category_id);
    $("quantity").value = product.quantity;
    $("expiryDate").value = product.expiry;
    $("price").value = product.price ?? "";

    $("unit").value = "حبة";

    $("formTitle").textContent = "تعديل بيانات المنتج";
    $("saveBtn").textContent = "حفظ التعديلات";

    $("cancelEdit").style.display = "inline-block";

    showMessage("");

    $("formTitle").scrollIntoView({
        behavior: "smooth",
        block: "center"
    });
}

async function deleteProduct(id, button) {

    const product = allProducts.find(
        p => Number(p.id) === Number(id)
    );

    if (!product) return;

    if (!confirm(
        'متأكدة تبغين حذف المنتج "' +
        product.name +
        '"؟'
    )) {
        return;
    }

    button.disabled = true;

    try {

        const result = await sendRequest({
            action: "delete",
            id: Number(id)
        });

        if (editingId === Number(id)) {
            resetForm();
        }

        await loadProducts();

        showMessage(
            result.message || "تم حذف المنتج بنجاح."
        );

    } catch (error) {

        showMessage(error.message, true);
        button.disabled = false;
    }
}

$("cancelEdit").addEventListener(
    "click",
    () => {
        resetForm();
        showMessage("");
    }
);

$("search").addEventListener("input", render);

$("filterCategory").addEventListener(
    "change",
    render
);

$("filterStatus").addEventListener(
    "change",
    render
);

loadProducts().catch(error => {

    const rows = $("productRows");
    rows.replaceChildren();

    const tr = document.createElement("tr");
    const td = document.createElement("td");

    td.colSpan = 6;
    td.className = "empty";
    td.textContent = error.message;

    tr.appendChild(td);
    rows.appendChild(tr);

    showMessage(error.message, true);
});

</script>

</body>
</html>