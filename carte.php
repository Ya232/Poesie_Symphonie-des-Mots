<?php
require_once 'db/db.php';

// Récupération de l'ID du poème
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Récupération des détails du poème
$stmt = $pdo->prepare("SELECT * FROM poemes WHERE id = ?");
$stmt->execute([$id]);
$poeme = $stmt->fetch();

if (!$poeme) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr" class="bg-[#FAF8F5]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($poeme['titre']) ?> — Carte Poétique</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/js/tailwind.config.js"></script>

    <!-- Google Fonts & Style -->
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        /* Optimisation pour l'impression en Carte PDF / Image */
        @media print {
            body {
                background: white !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .card-container {
                box-shadow: none !important;
                border: 1px solid #E5DACD !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-[#FAF8F5] flex flex-col justify-between items-center p-4 md:p-8">

    <!-- BARRE D'ACTIONS DU HAUT (Ignorée à l'impression) -->
    <div class="w-full max-w-2xl flex justify-between items-center mb-6 no-print">
        <a href="index.php" class="text-xs font-medium text-slate-600 hover:text-slate-900 flex items-center gap-1 transition-colors">
            &larr; Retour à l'anthologie
        </a>

        <button onclick="window.print()" class="bg-[#8C6D46] hover:bg-[#725736] text-white text-xs font-medium px-4 py-2 rounded-full transition-all shadow-sm flex items-center gap-1.5">
            🖨️ Imprimer / Sauvegarder en PDF
        </button>
    </div>

    <!-- CARTE POÉTIQUE IMPRIMABLE -->
    <div class="card-container w-full max-w-2xl bg-white border border-[#E2D9CD] rounded-2xl p-8 md:p-14 shadow-lg my-auto text-center flex flex-col justify-between min-h-[500px]">
        
        <!-- En-tête de carte -->
        <div class="border-b border-[#F0EAE1] pb-6">
            <span class="text-2xl">🪶</span>
            <p class="text-[11px] font-semibold uppercase tracking-widest text-[#8C6D46] mt-2">Symphonie des Mots</p>
        </div>

        <!-- Titre et Contenu du poème -->
        <div class="my-8">
            <h1 class="font-serif text-3xl md:text-4xl font-semibold text-slate-900 mb-6 tracking-tight">
                <?= htmlspecialchars($poeme['titre']) ?>
            </h1>

            <p class="font-serif text-lg md:text-xl italic text-slate-800 leading-relaxed whitespace-pre-line max-w-lg mx-auto">
                <?= htmlspecialchars($poeme['contenu']) ?>
            </p>
        </div>

        <!-- Pied de carte (Auteur & Catégorie) -->
        <div class="border-t border-[#F0EAE1] pt-6 flex flex-col sm:flex-row justify-between items-center gap-2 text-xs text-slate-500">
            <span class="font-semibold tracking-widest uppercase text-slate-700">
                — <?= htmlspecialchars($poeme['auteur'] ?? 'Anonyme') ?>
            </span>
            <span class="italic text-slate-400">
                Collection « <?= htmlspecialchars($poeme['categorie'] ?? 'Tous') ?> »
            </span>
        </div>

    </div>

    <!-- FOOTER SIMPLE (Ignoré à l'impression) -->
    <div class="text-xs text-slate-400 mt-6 no-print">
        UI UX Poésie Moderne — Extrait de la BDD
    </div>

</body>
</html>