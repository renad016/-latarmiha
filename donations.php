<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}

if (empty($_SESSION["donations_csrf"])) {
    $_SESSION["donations_csrf"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["donations_csrf"];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التبرعات | لا ترميها</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f8f7f1;
            color: #29352a;
            font-family: "IBM Plex Sans Arabic", Tahoma, Arial, sans-serif;
        }

        .donation-hero {
            padding: 68px 22px;
            text-align: center;
            color: white;
            background: linear-gradient(135deg, #304832, #71885a);
            border-radius: 0 0 30px 30px;
        }

        .donation-hero-label {
            display: inline-block;
            padding: 8px 15px;
            border: 1px solid #ffffff55;
            border-radius: 30px;
            background: #ffffff18;
        }

        .donation-hero h1 {
            margin: 18px 0 12px;
            font-size: clamp(29px, 4vw, 44px);
            line-height: 1.6;
        }

        .donation-hero p {
            max-width: 650px;
            margin: auto;
            color: #f0f3e9;
            line-height: 2;
        }

        .donation-open-button {
            margin-top: 23px;
            padding: 14px 24px;
            border: 0;
            border-radius: 12px;
            background: #f3d59a;
            color: #304832;
            font: inherit;
            font-weight: bold;
            cursor: pointer;
            transition: .2s;
        }

        .donation-open-button:hover {
            background: white;
            transform: translateY(-2px);
        }

        .donation-section {
            width: min(1100px, 92%);
            margin: 45px auto;
        }

        .donation-heading {
            margin-bottom: 25px;
            text-align: center;
        }

        .donation-heading > span {
            color: #71885a;
            font-weight: bold;
        }

        .donation-heading h2 {
            margin: 10px 0;
            color: #304832;
            font-size: 27px;
        }

        .donation-heading p {
            color: #7c8176;
            line-height: 1.9;
        }

        .donation-benefits {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .donation-benefit {
            padding: 25px 20px;
            background: white;
            border: 1px solid #e6e5dc;
            border-radius: 18px;
            text-align: center;
            box-shadow: 0 10px 30px #3048320a;
        }

        .donation-benefit-icon {
            display: grid;
            place-items: center;
            width: 58px;
            height: 58px;
            margin: 0 auto 13px;
            border-radius: 16px;
            background: #e8eddf;
            font-size: 27px;
        }

        .donation-benefit h3 {
            color: #304832;
            margin: 8px 0;
        }

        .donation-benefit p {
            color: #7c8176;
            font-size: 14px;
            line-height: 1.9;
        }

        .donation-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 22px;
        }

        .donation-stat {
            padding: 22px;
            background: white;
            border: 1px solid #e6e5dc;
            border-radius: 17px;
            text-align: center;
        }

        .donation-stat span {
            color: #7c8176;
            font-size: 14px;
        }

        .donation-stat strong {
            display: block;
            color: #304832;
            font-size: 31px;
            margin-top: 8px;
        }

        .donation-panel {
            padding: 25px;
            background: white;
            border: 1px solid #e6e5dc;
            border-radius: 20px;
            box-shadow: 0 10px 30px #3048320a;
        }

        .donation-panel h2 {
            margin-top: 0;
            color: #304832;
        }

        .donation-description {
            color: #7c8176;
            font-size: 14px;
            line-height: 1.9;
        }

        .donation-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .donation-item {
            padding: 19px;
            border: 1px solid #e6e5dc;
            border-radius: 15px;
            background: #fff;
            overflow-wrap: anywhere;
        }

        .donation-item h3 {
            color: #304832;
            margin: 12px 0;
        }

        .donation-item p {
            color: #667060;
            font-size: 14px;
            line-height: 1.9;
            margin: 6px 0;
        }

        .donation-tag,
        .donation-status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            background: #e8eddf;
            color: #304832;
            font-size: 12px;
            margin-left: 5px;
        }

        .donation-status.completed {
            background: #e6f4e9;
            color: #277342;
        }

        .donation-actions {
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .donation-delete,
        .donation-complete {
            padding: 10px 13px;
            border: 0;
            border-radius: 9px;
            font: inherit;
            font-size: 13px;
            cursor: pointer;
        }

        .donation-delete {
            background: #f8e9e5;
            color: #963e32;
        }

        .donation-complete {
            background: #526b43;
            color: white;
        }

        .donation-delete:disabled,
        .donation-complete:disabled {
            opacity: .6;
            cursor: wait;
        }

        .donation-empty {
            grid-column: 1 / -1;
            padding: 28px 15px;
            border-radius: 14px;
            background: #f8f7f1;
            color: #7c8176;
            text-align: center;
            line-height: 2;
        }

        .donation-notice {
            margin-top: 20px;
            padding: 15px;
            border-radius: 12px;
            background: #e8eddf;
            color: #405538;
            font-size: 13px;
            line-height: 2;
        }

        .donation-impact {
            padding: 32px 24px;
            border-radius: 22px;
            background: #e8eddf;
            text-align: center;
        }

        .donation-impact h2 {
            color: #304832;
        }

        .donation-impact p {
            max-width: 700px;
            margin: 10px auto;
            color: #626f59;
            line-height: 2;
        }

        .donation-footer {
            margin-top: 50px;
            padding: 27px 15px;
            background: #304832;
            color: white;
            text-align: center;
            line-height: 1.9;
        }

        .donation-footer p {
            margin: 5px 0;
        }

        .donation-footer small {
            color: #d9e2d0;
        }

        .donation-modal[hidden] {
            display: none !important;
        }

        .donation-modal {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(26, 39, 27, .58);
            backdrop-filter: blur(4px);
        }

        .donation-modal-card {
            position: relative;
            width: min(520px, 100%);
            max-height: 90vh;
            overflow-y: auto;
            padding: 27px;
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 25px 80px #0003;
        }

        .donation-modal-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 20px;
        }

        .donation-modal-top h2 {
            margin: 0 0 8px;
            color: #304832;
        }

        .donation-modal-top p {
            margin: 0;
            color: #7c8176;
            font-size: 13px;
            line-height: 1.8;
        }

        .donation-close {
            flex-shrink: 0;
            width: 38px;
            height: 38px;
            border: 0;
            border-radius: 11px;
            background: #f1f2eb;
            color: #304832;
            font-size: 23px;
            cursor: pointer;
        }

        .donation-form-group {
            margin-bottom: 16px;
        }

        .donation-form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
        }

        .donation-form-group input,
        .donation-form-group select,
        .donation-form-group textarea {
            display: block;
            width: 100%;
            min-height: 45px;
            padding: 12px;
            border: 1px solid #e0e2d8;
            border-radius: 10px;
            background: #fdfdfb;
            color: #29352a;
            font: inherit;
            font-size: 14px;
        }

        .donation-form-group textarea {
            min-height: 80px;
            resize: vertical;
        }

        .donation-form-group input:focus,
        .donation-form-group select:focus,
        .donation-form-group textarea:focus {
            outline: 2px solid #aab995;
            border-color: #526b43;
        }

        .donation-submit {
            width: 100%;
            padding: 14px;
            border: 0;
            border-radius: 11px;
            background: #526b43;
            color: white;
            font: inherit;
            font-weight: bold;
            cursor: pointer;
        }

        .donation-submit:hover {
            background: #304832;
        }

        .donation-submit:disabled {
            opacity: .6;
            cursor: wait;
        }

        .donation-message {
            padding: 12px;
            border-radius: 10px;
            margin: 12px 0;
            background: #e8eddf;
            color: #304832;
            line-height: 1.8;
        }

        .donation-message.error {
            background: #fff0ed;
            color: #963e32;
        }

        @media (max-width: 650px) {
            .donation-hero {
                padding: 42px 18px;
            }

            .donation-benefits,
            .donation-list,
            .donation-stats {
                grid-template-columns: 1fr;
            }

            .donation-section {
                margin: 32px auto;
            }

            .donation-panel {
                padding: 19px;
            }

            .donation-modal-card {
                padding: 21px;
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
        <a href="donations.php" class="active" aria-current="page">التبرعات</a>
    </nav>

    <a href="account.php" class="header-button">حسابي ↗️</a>
</header>

<section class="donation-hero">
    <span class="donation-hero-label">🤍 عطاؤك يصنع فرقًا</span>

    <h1>فائض طعامك.. خير لغيرك</h1>

    <p>
        بدل ما ينتهي الطعام في سلة المهملات، أعطيه فرصة للاستفادة منه.
        ساهمي في تقليل الهدر وشاركي فائض الطعام الصالح والآمن للاستهلاك.
    </p>

    <button class="donation-open-button" id="openDonation" type="button">
        + ابدئي بالتبرع الآن
    </button>
</section>

<main>

    <section class="donation-section">
        <div class="donation-heading">
            <span>أثر بسيط، ونتيجة جميلة</span>
            <h2>ليش نتبرع بفائض الطعام؟</h2>
            <p>كل خطوة صغيرة تساعدنا في الاستفادة من النعمة وتقليل الهدر.</p>
        </div>

        <div class="donation-benefits">
            <article class="donation-benefit">
                <div class="donation-benefit-icon">🥗</div>
                <h3>نقلل هدر الطعام</h3>
                <p>نستفيد من الطعام الصالح بدل التخلص منه دون حاجة.</p>
            </article>

            <article class="donation-benefit">
                <div class="donation-benefit-icon">🤲</div>
                <h3>نعزز العطاء</h3>
                <p>نشارك الفائض بطريقة مسؤولة ونشجع ثقافة المشاركة.</p>
            </article>

            <article class="donation-benefit">
                <div class="donation-benefit-icon">🌍</div>
                <h3>نحافظ على البيئة</h3>
                <p>تقليل الهدر يساعد على الاستفادة الأفضل من مواردنا.</p>
            </article>
        </div>
    </section>

    <section class="donation-section" id="donationResults">

        <div class="donation-stats">
            <div class="donation-stat">
                <span>إجمالي تبرعاتي</span>
                <strong id="totalDonations">0</strong>
            </div>

            <div class="donation-stat">
                <span>التبرعات المتاحة</span>
                <strong id="availableDonations">0</strong>
            </div>

            <div class="donation-stat">
                <span>تم التبرع بها</span>
                <strong id="completedDonations">0</strong>
            </div>
        </div>

        <div class="donation-panel">
            <h2>💚 تبرعاتي</h2>

            <p class="donation-description">
                هنا تظهر التبرعات المسجلة في حسابك والمحفوظة في قاعدة البيانات.
                تقدرين تتابعين حالتها أو تحذفين التبرعات اللي ما عاد تحتاجينها.
            </p>

            <div id="pageMessage" role="status" aria-live="polite"></div>

            <div id="donationList" class="donation-list">
                <div class="donation-empty">
                    جاري تحميل تبرعاتك...
                </div>
            </div>

            <div class="donation-notice">
                🌿 تنبيه: التبرعات المسجلة هنا تجريبية ولا تُرسل تلقائيًا
                إلى أي جمعية أو جهة فعلية. تأكدي من صلاحية الطعام وسلامته
                وطريقة حفظه قبل مشاركته. لا تعرضي طعامًا فاسدًا أو غير آمن.
            </div>
        </div>
    </section>

    <section class="donation-section donation-impact">
        <h2>🌱 معًا نحو هدر أقل</h2>

        <p>
            هدف «لا ترميها» هو تشجيع الاستخدام المسؤول للطعام،
            والتخطيط الأفضل للمشتريات، والاستفادة من الفائض بطريقة آمنة.
            ابدئي بخطوة بسيطة اليوم.
        </p>
    </section>

</main>

<div class="donation-modal" id="donationModal" hidden>
    <section
        class="donation-modal-card"
        role="dialog"
        aria-modal="true"
        aria-labelledby="donationModalTitle"
    >
        <div class="donation-modal-top">
            <div>
                <h2 id="donationModalTitle">🧺 إضافة تبرع جديد</h2>
                <p>عبّي بيانات الطعام عشان ينحفظ التبرع في حسابك.</p>
            </div>

            <button
                type="button"
                class="donation-close"
                id="closeDonation"
                aria-label="إغلاق"
            >×</button>
        </div>

        <form id="donationForm">

            <div class="donation-form-group">
                <label for="foodName">اسم الطعام *</label>
                <input
                    id="foodName"
                    type="text"
                    placeholder="مثال: وجبات مغلفة"
                    maxlength="100"
                    required
                >
            </div>

            <div class="donation-form-group">
                <label for="foodQuantity">الكمية *</label>
                <input
                    id="foodQuantity"
                    type="text"
                    placeholder="مثال: 5 وجبات"
                    maxlength="80"
                    required
                >
            </div>

            <div class="donation-form-group">
                <label for="foodCategory">نوع الطعام *</label>
                <select id="foodCategory" required>
                    <option value="">اختاري النوع</option>
                    <option value="وجبات جاهزة">وجبات جاهزة</option>
                    <option value="مخبوزات">مخبوزات</option>
                    <option value="فواكه وخضار">فواكه وخضار</option>
                    <option value="مواد غذائية مغلفة">مواد غذائية مغلفة</option>
                    <option value="أخرى">أخرى</option>
                </select>
            </div>

            <div class="donation-form-group">
                <label for="foodExpiry">تاريخ انتهاء الصلاحية إن وجد</label>
                <input id="foodExpiry" type="date">
            </div>

            <div class="donation-form-group">
                <label for="foodCondition">حالة الطعام *</label>
                <select id="foodCondition" required>
                    <option value="">اختاري الحالة</option>
                    <option value="مغلف وغير مفتوح">مغلف وغير مفتوح</option>
                    <option value="طازج ومحفوظ بشكل مناسب">
                        طازج ومحفوظ بشكل مناسب
                    </option>
                </select>
            </div>

            <div class="donation-form-group">
                <label for="foodNotes">ملاحظات إضافية (اختياري)</label>
                <textarea
                    id="foodNotes"
                    placeholder="مثال: يحتاج إلى الحفظ في الثلاجة"
                    maxlength="500"
                ></textarea>
            </div>

            <div id="formMessage" role="alert"></div>

            <button
                class="donation-submit"
                id="saveDonation"
                type="submit"
            >
                حفظ التبرع 💚
            </button>

        </form>
    </section>
</div>

<footer class="donation-footer">
    <p><strong>🌿 لا ترميها</strong></p>
    <p>كل نعمة تستحق أن نحافظ عليها.</p>
    <small>مشروع توعوي للحد من هدر الطعام</small>
</footer>

<script>
"use strict";

const CSRF_TOKEN = <?php echo json_encode($csrfToken); ?>;

const form = document.getElementById("donationForm");
const list = document.getElementById("donationList");
const modal = document.getElementById("donationModal");
const openButton = document.getElementById("openDonation");
const closeButton = document.getElementById("closeDonation");
const saveButton = document.getElementById("saveDonation");
const pageMessage = document.getElementById("pageMessage");
const formMessage = document.getElementById("formMessage");

let databaseDonations = [];

function showMessage(target, message, error = false) {
    target.replaceChildren();

    if (!message) return;

    const box = document.createElement("div");
    box.className = "donation-message" + (error ? " error" : "");
    box.textContent = message;

    target.appendChild(box);
}

function openModal() {
    showMessage(formMessage, "");
    modal.hidden = false;
    document.body.style.overflow = "hidden";
    document.getElementById("foodName").focus();
}

function closeModal() {
    modal.hidden = true;
    document.body.style.overflow = "";
    openButton.focus();
}

openButton.addEventListener("click", openModal);
closeButton.addEventListener("click", closeModal);

modal.addEventListener("click", event => {
    if (event.target === modal) {
        closeModal();
    }
});

document.addEventListener("keydown", event => {
    if (event.key === "Escape" && !modal.hidden) {
        closeModal();
    }
});

function addText(parent, tag, value, className = "") {
    const element = document.createElement(tag);
    element.textContent = value ?? "";

    if (className) {
        element.className = className;
    }

    parent.appendChild(element);
    return element;
}

async function apiRequest(action, values = {}) {
    const body = new URLSearchParams();

    body.append("action", action);
    body.append("csrf", CSRF_TOKEN);

    Object.entries(values).forEach(([key, value]) => {
        body.append(key, String(value ?? ""));
    });

    const response = await fetch("donations_api.php", {
        method: "POST",
        credentials: "same-origin",
        cache: "no-store",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: body.toString()
    });

    if (response.status === 401) {
        window.location.href = "login.html";
        throw new Error("يرجى تسجيل الدخول");
    }

    const result = await response.json();

    if (!response.ok || !result.success) {
        throw new Error(
            result.message || "تعذر إكمال العملية"
        );
    }

    return result;
}

async function loadDonations() {
    try {
        const response = await fetch("donations_api.php", {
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
                result.message || "تعذر تحميل التبرعات"
            );
        }

        databaseDonations = Array.isArray(result.donations)
            ? result.donations
            : [];

        renderDonations();

    } catch (error) {
        list.replaceChildren();

        addText(
            list,
            "div",
            "تعذر تحميل التبرعات. حدثي الصفحة وحاولي مرة ثانية.",
            "donation-empty"
        );

        showMessage(pageMessage, error.message, true);
    }
}

function renderDonations() {
    list.replaceChildren();

    document.getElementById("totalDonations").textContent =
        databaseDonations.length;

    document.getElementById("availableDonations").textContent =
        databaseDonations.filter(item => item.status === "متاح").length;

    document.getElementById("completedDonations").textContent =
        databaseDonations.filter(item => item.status === "تم التبرع").length;

    if (!databaseDonations.length) {
        addText(
            list,
            "div",
            "🧺 ما أضفتِ أي تبرعات حتى الآن. ابدئي بأول تبرع لك!",
            "donation-empty"
        );
        return;
    }

    databaseDonations.forEach(donation => {
        const card = document.createElement("article");
        card.className = "donation-item";

        addText(card, "span", donation.category, "donation-tag");

        addText(
            card,
            "span",
            donation.status,
            donation.status === "تم التبرع"
                ? "donation-status completed"
                : "donation-status"
        );

        addText(card, "h3", "🥗 " + donation.name);
        addText(card, "p", "الكمية: " + donation.quantity);
        addText(card, "p", "الحالة: " + donation.condition);

        if (donation.expiry) {
            addText(
                card,
                "p",
                "تاريخ الانتهاء: " + donation.expiry
            );
        }

        if (donation.notes) {
            addText(
                card,
                "p",
                "ملاحظات: " + donation.notes
            );
        }

        const actions = document.createElement("div");
        actions.className = "donation-actions";

        if (donation.status === "متاح") {
            const completeButton = document.createElement("button");
            completeButton.type = "button";
            completeButton.className = "donation-complete";
            completeButton.textContent = "✓ تم التبرع";

            completeButton.addEventListener("click", async () => {
                if (!confirm("هل تم تسليم هذا التبرع فعلًا؟")) {
                    return;
                }

                completeButton.disabled = true;

                try {
                    const result = await apiRequest("complete", {
                        id: donation.id
                    });

                    showMessage(pageMessage, result.message);
                    await loadDonations();

                } catch (error) {
                    showMessage(pageMessage, error.message, true);
                    completeButton.disabled = false;
                }
            });

            actions.appendChild(completeButton);
        }

        const deleteButton = document.createElement("button");
        deleteButton.type = "button";
        deleteButton.className = "donation-delete";
        deleteButton.textContent = "حذف التبرع";

        deleteButton.addEventListener("click", async () => {
            if (!confirm("متأكدة تبين تحذفين هذا التبرع؟")) {
                return;
            }

            deleteButton.disabled = true;

            try {
                const result = await apiRequest("delete", {
                    id: donation.id
                });

                showMessage(pageMessage, result.message);
                await loadDonations();

            } catch (error) {
                showMessage(pageMessage, error.message, true);
                deleteButton.disabled = false;
            }
        });

        actions.appendChild(deleteButton);
        card.appendChild(actions);
        list.appendChild(card);
    });
}

form.addEventListener("submit", async event => {
    event.preventDefault();

    const name = document.getElementById("foodName").value.trim();
    const quantity = document.getElementById("foodQuantity").value.trim();
    const category = document.getElementById("foodCategory").value;
    const expiry = document.getElementById("foodExpiry").value;
    const condition = document.getElementById("foodCondition").value;
    const notes = document.getElementById("foodNotes").value.trim();

    if (!name || !quantity || !category || !condition) {
        showMessage(
            formMessage,
            "فضلاً عبّي جميع الحقول المطلوبة",
            true
        );
        return;
    }

    const now = new Date();
    const today = new Date(
        now.getTime() - now.getTimezoneOffset() * 60000
    ).toISOString().slice(0, 10);

    if (expiry && expiry < today) {
        showMessage(
            formMessage,
            "لا يمكن التبرع بطعام منتهي الصلاحية",
            true
        );
        return;
    }

    saveButton.disabled = true;
    saveButton.textContent = "جاري حفظ التبرع...";

    try {
        const result = await apiRequest("add", {
            name,
            quantity,
            category,
            expiry,
            condition,
            notes
        });

        form.reset();
        closeModal();

        showMessage(pageMessage, "💚 " + result.message);
        await loadDonations();

        document.getElementById("donationResults").scrollIntoView({
            behavior: "smooth",
            block: "start"
        });

    } catch (error) {
        showMessage(formMessage, error.message, true);

    } finally {
        saveButton.disabled = false;
        saveButton.textContent = "حفظ التبرع 💚";
    }
});

loadDonations();

window.addEventListener("pageshow", event => {
    if (event.persisted) {
        loadDonations();
    }
});
</script>

</body>
</html>