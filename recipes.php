<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="وصفات ذكية للاستفادة من الطعام وتقليل الهدر">
    <title>الوصفات | لا ترميها</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "IBM Plex Sans Arabic", Tahoma, Arial, sans-serif;
            background: #f8f7f1;
            color: #29352a;
        }

        .recipes-page {
            width: min(1120px, 92%);
            margin: 35px auto;
        }

        .recipe-hero {
            background: linear-gradient(135deg, #e8eddf, #f8f7f1);
            border: 1px solid #e6e5dc;
            border-radius: 24px;
            padding: 36px;
            margin-bottom: 28px;
        }

        .recipe-hero h1 {
            font-size: 30px;
            color: #304832;
            margin: 0 0 12px;
        }

        .recipe-hero p {
            line-height: 1.9;
            color: #687363;
            margin: 0 0 18px;
        }

        .recipe-button,
        .surprise-button {
            background: #526b43;
            color: white;
            border: 0;
            border-radius: 12px;
            padding: 12px 18px;
            font: inherit;
            font-weight: bold;
            cursor: pointer;
            transition: .2s;
        }

        .recipe-button:hover,
        .surprise-button:hover {
            background: #304832;
            transform: translateY(-2px);
        }

        .section-title {
            color: #304832;
            font-size: 22px;
            margin: 30px 0 15px;
        }

        .recipe-tools {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 12px;
            margin: 18px 0 28px;
        }

        .recipe-tools input,
        .recipe-tools select {
            width: 100%;
            min-width: 0;
            padding: 14px;
            border: 1px solid #dedfd5;
            border-radius: 12px;
            background: #fff;
            font: inherit;
            color: #29352a;
            outline: none;
        }

        .recipe-tools input:focus,
        .recipe-tools select:focus {
            border-color: #526b43;
        }

        .recipes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(245px, 1fr));
            gap: 19px;
        }

        .recipe-card {
            background: #fff;
            border: 1px solid #e6e5dc;
            border-radius: 19px;
            padding: 22px;
            box-shadow: 0 10px 30px rgba(48, 72, 50, .06);
            min-width: 0;
        }

        .recipe-card h3 {
            color: #304832;
            margin: 0 0 12px;
            font-size: 19px;
        }

        .recipe-category {
            display: inline-block;
            background: #e8eddf;
            color: #526b43;
            border-radius: 20px;
            padding: 6px 12px;
            font-size: 12px;
            margin-bottom: 10px;
        }

        .recipe-card p {
            color: #687363;
            line-height: 1.9;
            overflow-wrap: anywhere;
        }

        .recipe-details {
            background: #f8f7f1;
            border: 1px solid #e6e5dc;
            padding: 14px;
            border-radius: 12px;
            margin-top: 13px;
            line-height: 2;
        }

        .recipe-details ol {
            padding-right: 22px;
        }

        .hidden {
            display: none;
        }

        .recipe-empty {
            background: white;
            border: 1px solid #e6e5dc;
            border-radius: 15px;
            padding: 20px;
            color: #687363;
            line-height: 1.9;
            grid-column: 1 / -1;
        }

        .recipe-hint {
            color: #777f71;
            line-height: 1.9;
            margin: 0 0 15px;
        }

        .recipe-match {
            color: #416437;
            background: #edf5e8;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 12px;
            line-height: 1.8;
            margin-bottom: 15px;
        }

        .recipe-footer {
            text-align: center;
            padding: 25px 15px;
            background: #eee9dc;
            color: #687363;
            margin-top: 45px;
        }

        #surpriseResult {
            margin-top: 18px;
        }

        @media (max-width: 650px) {
            .recipes-page {
                width: 92%;
                margin: 22px auto;
            }

            .recipe-hero {
                padding: 24px 20px;
            }

            .recipe-hero h1 {
                font-size: 25px;
            }

            .recipe-tools {
                grid-template-columns: 1fr;
            }

            .recipes-grid {
                grid-template-columns: 1fr;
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
        <a href="recipes.php" class="active" aria-current="page">الوصفات</a>
        <a href="donations.php">التبرعات</a>
    </nav>

    <a href="account.php" class="header-button">
        حسابي ↗️
    </a>
</header>

<main class="recipes-page">

    <section class="recipe-hero">
        <h1>🍲 وش نطبخ اليوم؟</h1>

        <p>
            أفكار لذيذة وسهلة تساعدك تستفيدين من المكونات
            الموجودة عندك وتقللين هدر الطعام.
        </p>

        <button
            type="button"
            class="surprise-button"
            id="surpriseRecipe"
        >
            🎲 فاجئيني بوصفة
        </button>

        <div id="surpriseResult" aria-live="polite"></div>
    </section>

    <section>
        <h2 class="section-title">🔎 ابحثي عن وصفة</h2>

        <div class="recipe-tools">
            <input
                type="search"
                id="searchInput"
                placeholder="اكتبي اسم الوصفة أو أحد مكوناتها..."
            >

            <select id="categoryFilter">
                <option value="الكل">كل التصنيفات</option>
                <option value="فطور">فطور</option>
                <option value="غداء">غداء</option>
                <option value="عشاء">عشاء</option>
                <option value="حلى">حلى</option>
                <option value="مشروبات">مشروبات</option>
                <option value="سلطات">سلطات</option>
            </select>
        </div>
    </section>

    <section>
        <h2 class="section-title">✨ وصفات تناسب مكوناتك</h2>

        <p class="recipe-hint">
            نقترح لك وصفات تحتوي على مكونات قريبة من انتهاء
            الصلاحية والمسجلة في مخزونك، عشان تستفيدين منها قبل ما تنتهي.
        </p>

        <div class="recipes-grid" id="smartRecipes">
            <p class="recipe-empty">
                جاري تحميل منتجاتك من قاعدة البيانات...
            </p>
        </div>
    </section>

    <section>
        <h2 class="section-title">📖 جميع الوصفات</h2>

        <div class="recipes-grid" id="recipesList"></div>
    </section>

</main>

<footer class="recipe-footer">
    <p>لا ترميها 🌿 — نحفظ النعمة ونصنع أثرًا</p>
</footer>

<script>
"use strict";

const recipes = [
    {
        name: "توست الجبن",
        category: "فطور",
        time: "10 دقائق",
        ingredients: ["خبز", "جبن"],
        steps: [
            "ضعي الجبن بين شرائح الخبز.",
            "حمصي التوست في مقلاة حتى يذوب الجبن.",
            "قدميه ساخنًا."
        ]
    },
    {
        name: "بان كيك",
        category: "فطور",
        time: "15 دقيقة",
        ingredients: ["دقيق", "حليب", "سكر", "بيكنج باودر"],
        steps: [
            "اخلطي الدقيق والحليب والسكر والبيكنج باودر.",
            "اسكبي قليلًا من الخليط في مقلاة ساخنة.",
            "اقلبي البان كيك حتى ينضج من الجهتين."
        ]
    },
    {
        name: "شوفان بالحليب",
        category: "فطور",
        time: "7 دقائق",
        ingredients: ["شوفان", "حليب", "عسل"],
        steps: [
            "ضعي الشوفان والحليب في قدر.",
            "حركي على نار هادئة حتى يثخن.",
            "أضيفي العسل حسب الرغبة."
        ]
    },
    {
        name: "ساندويتش التونة",
        category: "فطور",
        time: "10 دقائق",
        ingredients: ["تونة", "خبز", "مايونيز"],
        steps: [
            "صفي التونة من السائل.",
            "اخلطيها مع المايونيز حسب الرغبة.",
            "ضعي الخليط داخل الخبز."
        ]
    },
    {
        name: "بيض بالطماطم",
        category: "فطور",
        time: "12 دقيقة",
        ingredients: ["بيض", "طماطم", "ملح"],
        steps: [
            "قطعي الطماطم واطهيها في مقلاة.",
            "أضيفي البيض والملح.",
            "اطهي حتى ينضج البيض."
        ]
    },
    {
        name: "فرنش توست",
        category: "فطور",
        time: "10 دقائق",
        ingredients: ["خبز", "حليب", "قرفة"],
        steps: [
            "اغمسي الخبز في الحليب.",
            "حمريه في مقلاة مدهونة بقليل من الزيت.",
            "أضيفي القرفة حسب الرغبة."
        ]
    },
    {
        name: "مكرونة بالصلصة",
        category: "غداء",
        time: "25 دقيقة",
        ingredients: ["مكرونة", "طماطم", "ثوم"],
        steps: [
            "اسلقي المكرونة حتى تنضج.",
            "اطهي الطماطم مع الثوم.",
            "أضيفي المكرونة وقلبيها مع الصلصة."
        ]
    },
    {
        name: "أرز بالخضار",
        category: "غداء",
        time: "30 دقيقة",
        ingredients: ["أرز", "خضار", "ماء"],
        steps: [
            "اغسلي الأرز وقطعي الخضار.",
            "اطهي الخضار قليلًا.",
            "أضيفي الأرز والماء واتركيه حتى ينضج."
        ]
    },
    {
        name: "بطاطس بالفرن",
        category: "غداء",
        time: "35 دقيقة",
        ingredients: ["بطاطس", "زيت", "بهارات"],
        steps: [
            "قطعي البطاطس إلى قطع مناسبة.",
            "أضيفي الزيت والبهارات.",
            "اخبزيها في فرن ساخن حتى تنضج."
        ]
    },
    {
        name: "دجاج بالخضار",
        category: "غداء",
        time: "35 دقيقة",
        ingredients: ["دجاج", "خضار", "بهارات"],
        steps: [
            "قطعي الخضار وجهزي الدجاج.",
            "اطهي الدجاج جيدًا مع البهارات.",
            "أضيفي الخضار واطهيها حتى تنضج."
        ]
    },
    {
        name: "كبسة الدجاج",
        category: "غداء",
        time: "50 دقيقة",
        ingredients: ["دجاج", "أرز", "طماطم", "بصل"],
        steps: [
            "حمري البصل وأضيفي الطماطم والبهارات.",
            "أضيفي الدجاج والماء واطهيه جيدًا.",
            "أضيفي الأرز واتركيه حتى ينضج."
        ]
    },
    {
        name: "شوربة الجزر",
        category: "عشاء",
        time: "25 دقيقة",
        ingredients: ["جزر", "بطاطس", "بصل", "ماء"],
        steps: [
            "قطعي الجزر والبطاطس والبصل.",
            "اطهي الخضار في الماء حتى تلين.",
            "اخلطيها بالخلاط وقدميها دافئة."
        ]
    },
    {
        name: "شوربة العدس",
        category: "عشاء",
        time: "30 دقيقة",
        ingredients: ["عدس", "بصل", "جزر"],
        steps: [
            "اغسلي العدس وقطعي الخضار.",
            "اطهي المكونات بالماء حتى تلين.",
            "اهرسي الشوربة حسب الرغبة."
        ]
    },
    {
        name: "بيتزا التوست",
        category: "عشاء",
        time: "12 دقيقة",
        ingredients: ["توست", "طماطم", "جبن"],
        steps: [
            "ادهني التوست بصلصة الطماطم.",
            "أضيفي الجبن والإضافات المتوفرة.",
            "أدخليه الفرن حتى يذوب الجبن."
        ]
    },
    {
        name: "ساندويتش الجبن",
        category: "عشاء",
        time: "5 دقائق",
        ingredients: ["خبز", "جبن", "زيتون"],
        steps: [
            "ضعي الجبن في الخبز.",
            "أضيفي الزيتون إذا رغبتِ.",
            "قدمي الساندويتش."
        ]
    },
    {
        name: "سلطة الذرة",
        category: "سلطات",
        time: "10 دقائق",
        ingredients: ["ذرة", "خيار", "طماطم"],
        steps: [
            "قطعي الخيار والطماطم.",
            "أضيفي الذرة.",
            "اخلطي المكونات وقدميها."
        ]
    },
    {
        name: "سلطة الزبادي",
        category: "سلطات",
        time: "5 دقائق",
        ingredients: ["زبادي", "خيار", "نعناع"],
        steps: [
            "قطعي الخيار إلى قطع صغيرة.",
            "اخلطيه مع الزبادي والنعناع.",
            "قدمي السلطة باردة."
        ]
    },
    {
        name: "سلطة المكرونة",
        category: "سلطات",
        time: "15 دقيقة",
        ingredients: ["مكرونة", "ذرة", "خيار"],
        steps: [
            "اتركي المكرونة المسلوقة حتى تبرد.",
            "أضيفي الذرة والخيار.",
            "اخلطي المكونات مع الصلصة المفضلة."
        ]
    },
    {
        name: "حلى البسكويت",
        category: "حلى",
        time: "15 دقيقة",
        ingredients: ["بسكويت", "حليب", "كاكاو"],
        steps: [
            "غمسي البسكويت في الحليب بسرعة.",
            "رتبيه في طبق على شكل طبقات.",
            "رشي الكاكاو وضعيه في الثلاجة."
        ]
    },
    {
        name: "كرات التمر",
        category: "حلى",
        time: "15 دقيقة",
        ingredients: ["تمر", "بسكويت", "جوز الهند"],
        steps: [
            "أزيلي النوى واهرسي التمر.",
            "اخلطيه مع البسكويت المطحون.",
            "شكلي كرات وغلفيها بجوز الهند."
        ]
    },
    {
        name: "مهلبية",
        category: "حلى",
        time: "15 دقيقة",
        ingredients: ["حليب", "نشا", "سكر"],
        steps: [
            "اخلطي الحليب والنشا والسكر.",
            "حركي على نار هادئة حتى يثخن الخليط.",
            "وزعيه في أطباق واتركيه يبرد."
        ]
    },
    {
        name: "سموثي الموز",
        category: "مشروبات",
        time: "5 دقائق",
        ingredients: ["موز", "حليب"],
        steps: [
            "قطعي الموز.",
            "اخلطيه مع الحليب في الخلاط.",
            "قدميه مباشرة."
        ]
    },
    {
        name: "حليب بالكاكاو",
        category: "مشروبات",
        time: "5 دقائق",
        ingredients: ["حليب", "كاكاو", "سكر"],
        steps: [
            "اخلطي الكاكاو مع قليل من الحليب.",
            "أضيفي بقية الحليب وحركي جيدًا.",
            "قدميه ساخنًا أو باردًا."
        ]
    },
    {
        name: "عصير الفراولة",
        category: "مشروبات",
        time: "5 دقائق",
        ingredients: ["فراولة", "ماء"],
        steps: [
            "اغسلي الفراولة جيدًا.",
            "اخلطيها مع الماء في الخلاط.",
            "قدمي العصير مباشرة."
        ]
    }
];

const recipesList = document.getElementById("recipesList");
const smartRecipes = document.getElementById("smartRecipes");
const searchInput = document.getElementById("searchInput");
const categoryFilter = document.getElementById("categoryFilter");
const surpriseButton = document.getElementById("surpriseRecipe");
const surpriseResult = document.getElementById("surpriseResult");

let databaseProducts = [];

function normalize(value) {
    return String(value || "")
        .toLowerCase()
        .replace(/[أإآ]/g, "ا")
        .replace(/ة/g, "ه")
        .replace(/ى/g, "ي")
        .trim();
}

function createRecipeCard(recipe, matchedIngredients = []) {
    const card = document.createElement("article");
    card.className = "recipe-card";

    const title = document.createElement("h3");
    title.textContent = recipe.name;

    const category = document.createElement("span");
    category.className = "recipe-category";
    category.textContent = recipe.category;

    const time = document.createElement("p");
    time.textContent = "⏱️ وقت التحضير: " + recipe.time;

    const ingredients = document.createElement("p");
    ingredients.textContent =
        "🥣 المكونات: " + recipe.ingredients.join("، ");

    card.append(title, category, time, ingredients);

    if (matchedIngredients.length) {
        const match = document.createElement("div");
        match.className = "recipe-match";
        match.textContent =
            "🌿 من مخزونك القريب من الانتهاء: " +
            matchedIngredients.join("، ");

        card.appendChild(match);
    }

    const button = document.createElement("button");
    button.type = "button";
    button.className = "recipe-button";
    button.textContent = "عرض طريقة التحضير";

    const details = document.createElement("div");
    details.className = "recipe-details hidden";

    const list = document.createElement("ol");

    recipe.steps.forEach(step => {
        const li = document.createElement("li");
        li.textContent = step;
        list.appendChild(li);
    });

    details.appendChild(list);

    button.addEventListener("click", () => {
        const isHidden = details.classList.toggle("hidden");

        button.textContent = isHidden
            ? "عرض طريقة التحضير"
            : "إخفاء طريقة التحضير";
    });

    card.append(button, details);

    return card;
}

function renderAllRecipes() {
    const search = normalize(searchInput.value);
    const category = categoryFilter.value;

    const filtered = recipes.filter(recipe => {
        const text = normalize(
            recipe.name + " " +
            recipe.category + " " +
            recipe.ingredients.join(" ")
        );

        return text.includes(search) &&
            (category === "الكل" || recipe.category === category);
    });

    recipesList.replaceChildren();

    if (!filtered.length) {
        const message = document.createElement("p");
        message.className = "recipe-empty";
        message.textContent =
            "ما لقينا وصفة مطابقة. جربي كلمة ثانية أو اختاري كل التصنيفات.";

        recipesList.appendChild(message);
        return;
    }

    filtered.forEach(recipe => {
        recipesList.appendChild(createRecipeCard(recipe));
    });
}

function productName(product) {
    if (typeof product === "string") {
        return product;
    }

    if (!product || typeof product !== "object") {
        return "";
    }

    return product.name ||
           product.productName ||
           product.title ||
           product.product ||
           "";
}

function isNearExpiry(product) {
    if (!product || typeof product !== "object") {
        return false;
    }

    const raw = product.expiry ||
                product.expiryDate ||
                product.expirationDate ||
                product.expiry_date;

    if (!raw) {
        return false;
    }

    const expiry = new Date(raw + "T00:00:00");

    if (Number.isNaN(expiry.getTime())) {
        return false;
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const days = Math.round(
        (expiry.getTime() - today.getTime()) / 86400000
    );

    return days >= 0 && days <= 30 &&
           Number(product.quantity) > 0;
}

async function loadSavedProducts() {
    try {
        const response = await fetch("products_api.php", {
            method: "GET",
            credentials: "same-origin",
            cache: "no-store"
        });

        if (response.status === 401) {
            window.location.href = "login.html";
            return;
        }

        const contentType =
            response.headers.get("content-type") || "";

        if (!contentType.includes("application/json")) {
            throw new Error("استجابة غير صحيحة من الخادم");
        }

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "تعذر تحميل المنتجات"
            );
        }

        databaseProducts = Array.isArray(result.products)
            ? result.products
            : [];

        renderSmartRecipes();

    } catch (error) {
        smartRecipes.replaceChildren();

        const message = document.createElement("p");
        message.className = "recipe-empty";
        message.textContent =
            "تعذر تحميل منتجات المخزون من قاعدة البيانات. حدثي الصفحة وحاولي مرة ثانية.";

        smartRecipes.appendChild(message);

        console.error("Recipes products error:", error);
    }
}

function getSavedProducts() {
    return databaseProducts;
}

function renderSmartRecipes() {
    smartRecipes.replaceChildren();

    const nearProducts = getSavedProducts().filter(isNearExpiry);

    const names = nearProducts
        .map(productName)
        .filter(Boolean)
        .map(normalize);

    const suggestions = recipes.map(recipe => {
        const matches = recipe.ingredients.filter(ingredient => {
            const normalizedIngredient = normalize(ingredient);

            return names.some(name =>
                name === normalizedIngredient ||
                name.includes(normalizedIngredient) ||
                normalizedIngredient.includes(name)
            );
        });

        return {
            recipe,
            matches
        };
    })
    .filter(item => item.matches.length > 0)
    .sort((a, b) => b.matches.length - a.matches.length);

    if (!suggestions.length) {
        const message = document.createElement("p");
        message.className = "recipe-empty";

        message.textContent = names.length
            ? "ما لقينا وصفة تطابق المكونات القريبة من الانتهاء. تصفحي جميع الوصفات أو ابحثي عن مكون معين."
            : "ما فيه منتجات قريبة من الانتهاء مسجلة حاليًا. أضيفي منتجاتك وتواريخ صلاحيتها في صفحة مخزون الطعام لعرض اقتراحات مناسبة.";

        smartRecipes.appendChild(message);
        return;
    }

    suggestions.forEach(item => {
        smartRecipes.appendChild(
            createRecipeCard(item.recipe, item.matches)
        );
    });
}

surpriseButton.addEventListener("click", () => {
    const recipe = recipes[
        Math.floor(Math.random() * recipes.length)
    ];

    surpriseResult.replaceChildren();

    const heading = document.createElement("h2");
    heading.textContent = "🎉 وصفة اليوم: " + recipe.name;
    heading.style.color = "#304832";

    surpriseResult.append(
        heading,
        createRecipeCard(recipe)
    );
});

searchInput.addEventListener("input", renderAllRecipes);
categoryFilter.addEventListener("change", renderAllRecipes);

renderAllRecipes();
loadSavedProducts();

window.addEventListener("pageshow", event => {
    if (event.persisted) {
        loadSavedProducts();
    }
});
</script>

</body>
</html>