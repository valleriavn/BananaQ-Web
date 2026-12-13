<?php
$diseases = [
    [
        "Black Sigatoka",
        "Pseudocercospora fijiensis",
        "A serious fungal disease that affects banana leaves, reduces photosynthesis, lowers yield, and can produce smaller fruits. It spreads quickly in warm, humid, and rainy conditions.",
        "Yellowish spots, thin brown streaks along leaf veins, dark brown to black lesions, yellow halos, and large dried or dead areas of leaf tissue.",
        "Spores spread through wind and rain splash. Dense planting, poor drainage, weeds, wet leaves, and infected leaf material can increase disease pressure.",
        "Use appropriate fungicides as part of integrated disease management, avoid repeated use of one fungicide, remove severely diseased leaves, monitor plants regularly, and consider resistant varieties or biological control where appropriate.",
        "Inspect leaves regularly, practice field sanitation, use resistant planting materials, maintain healthy crop practices, monitor disease development, and rotate fungicides responsibly.",
        "assets/img/disease/black_sigatoka.jpg",
    ],
    [
        "Panama Disease",
        "Fusarium oxysporum f. sp. cubense",
        "Also called Fusarium wilt, Panama Disease attacks the banana plant’s vascular system and blocks water and nutrient movement. The fungus can remain in soil for many years, making infected plantations difficult to manage.",
        "Yellowing of older leaves, spreading chlorosis, wilting and collapse of leaves, leaves hanging around the pseudostem, splitting at the pseudostem base, malformed leaves, plant decline, and eventual death in severe cases.",
        "The fungus spreads through infected planting materials and contaminated soil, water, footwear, tools, machinery, animals, and vehicles.",
        "Prioritize containment and prevention, use resistant or tolerant varieties, manage severely infected plants properly, use disease-free planting materials, maintain sanitation and biosecurity, and monitor affected fields.",
        "Use healthy planting materials, prevent movement of contaminated soil and water, clean farm equipment, inspect plants regularly, use suitable resistant varieties, and apply integrated disease-management practices.",
        "assets/img/disease/panama_disease.jpg",
    ],
    [
        "Cordana Leaf Spot",
        "Neocordana musae",
        "A fungal disease that commonly affects older banana leaves. Although generally less destructive than Black Sigatoka, unmanaged infection can weaken plants, reduce photosynthesis, and affect growth and fruit production.",
        "Small dark spots that enlarge into brown lesions, yellow halos around lesions, light brown to white centers, oval or diamond-shaped spots, and extensive damaged leaf tissue in severe cases.",
        "Spores develop under leaf lesions and spread during wet and windy weather. The disease can enter damaged leaf tissue and becomes more severe with waterlogging, drought, poor nutrition, or weak airflow.",
        "Remove infected leaves, monitor symptoms, maintain plant health, improve drainage and cultural conditions, and use appropriate agricultural control measures when necessary.",
        "Inspect fields regularly, remove infected foliage, maintain good drainage and crop management, avoid leaving infected material in the farm, support plant health, and monitor for new symptoms.",
        "assets/img/disease/cordana_leaf_spot.jpg",
    ],
];

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Disease Library | BananaQ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include __DIR__ . "/includes/sidebar.php"; ?>

        <main class="main-content" id="main-content">
            <?php include __DIR__ . "/includes/topbar.php"; ?>

            <section class="dashboard-content">
                <header class="library-hero">
                    <div>
                        <span class="eyebrow">BANANAQ FIELD GUIDE</span>
                        <h1>Healthy leaves start<br>with a closer look.</h1>
                    </div>
                    <div class="hero-leaf" aria-hidden="true">
                        <i class="bi bi-journal-richtext"></i>
                    </div>
                </header>

                <div class="row g-4 mt-1">
                    <?php foreach ($diseases as $index => $disease): ?>
                        <div class="col-12">
                            <article class="content-card disease-card">
                                <header class="disease-title">
                                    <img
                                        class="disease-photo"
                                        src="<?= escapeHtml($disease[7]) ?>"
                                        alt="<?= escapeHtml($disease[0]) ?> leaf symptoms"
                                    >
                                    <div>
                                        <span class="eyebrow">DISEASE GUIDE · <?= str_pad((string) ($index + 1), 2, "0", STR_PAD_LEFT) ?></span>
                                        <h2><?= escapeHtml($disease[0]) ?></h2>
                                        <em><?= escapeHtml($disease[1]) ?></em>
                                    </div>
                                </header>

                                <div class="disease-grid">
                                    <section>
                                        <h3><i class="bi bi-info-circle" aria-hidden="true"></i> About</h3>
                                        <p><?= escapeHtml($disease[2]) ?></p>
                                    </section>
                                    <section>
                                        <h3><i class="bi bi-eye" aria-hidden="true"></i> Symptoms</h3>
                                        <p><?= escapeHtml($disease[3]) ?></p>
                                    </section>
                                    <section>
                                        <h3><i class="bi bi-wind" aria-hidden="true"></i> How it spreads</h3>
                                        <p><?= escapeHtml($disease[4]) ?></p>
                                    </section>
                                    <section class="guidance">
                                        <h3><i class="bi bi-bandaid" aria-hidden="true"></i> Treatment</h3>
                                        <p><?= escapeHtml($disease[5]) ?></p>
                                    </section>
                                    <section class="guidance">
                                        <h3><i class="bi bi-shield-check" aria-hidden="true"></i> Prevention</h3>
                                        <p><?= escapeHtml($disease[6]) ?></p>
                                    </section>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>

                    <div class="col-12">
                        <article class="healthy-card">
                            <div class="healthy-icon" aria-hidden="true">
                                <i class="bi bi-check2-circle"></i>
                            </div>
                            <div>
                                <span class="eyebrow">SCAN RESULT</span>
                                <h2>Healthy leaf</h2>
                                <p>The scanned image did not show a strong pattern of the three supported diseases. This does not confirm that the entire plant is disease-free.</p>
                                <strong>Recommended care</strong>
                                <p class="mb-0">Maintain approximately 8–15 functional leaves, remove old or diseased foliage, retain healthy leaves where possible, control weeds, provide adequate water and drainage, and inspect plants regularly for new symptoms.</p>
                            </div>
                        </article>
                    </div>
                </div>

                <footer class="dashboard-footer">Good field care begins with regular checks.</footer>
            </section>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>
