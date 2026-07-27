<?php
session_start();
require_once __DIR__ . '/../db/db.php';

// Sécurité : Vérifier la session
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: login.php');
    exit;
}

// Déconnexion
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
    header('Location: login.php');
    exit;
}

// ==========================================
// ⚙️ GESTION DES ACTIONS (Corbeille & Suppression)
// ==========================================
$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // 1. Soft Delete (Mise en corbeille)
    if ($action === 'delete') {
        $stmt = $pdo->prepare("UPDATE poemes SET date_suppression = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: dashboard.php?view=poemes&msg=trashed');
        exit;
    }

    // 2. Restaurer un poème
    if ($action === 'restore') {
        $stmt = $pdo->prepare("UPDATE poemes SET date_suppression = NULL WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: dashboard.php?view=corbeille&msg=restored');
        exit;
    }

    // 3. Suppression définitive
    if ($action === 'force_delete') {
        $stmt = $pdo->prepare("DELETE FROM poemes WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: dashboard.php?view=corbeille&msg=deleted_forever');
        exit;
    }
}
// Traitement de la modification d'un poème
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_poem') {
    $id = intval($_POST['id'] ?? 0);
    $titre = trim($_POST['titre'] ?? '');
    $auteur = trim($_POST['auteur'] ?? '');
    $categorie = trim($_POST['categorie'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');

    if ($id > 0 && !empty($titre) && !empty($contenu)) {
        $stmt = $pdo->prepare("UPDATE poemes SET titre = ?, auteur = ?, categorie = ?, contenu = ? WHERE id = ?");
        $stmt->execute([$titre, $auteur, $categorie, $contenu, $id]);
        
        // Redirection pour rafraîchir la page proprement
        header('Location: dashboard.php?msg=updated');
        exit;
    }
}

// Traitement de l'ajout de poème
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_poeme'])) {
    $titre     = trim($_POST['titre'] ?? '');
    $auteur    = trim($_POST['auteur'] ?? '');
    $categorie = trim($_POST['categorie'] ?? 'Tous');
    $contenu   = trim($_POST['contenu'] ?? '');

    if (empty($auteur)) {
        $auteur = 'Anonyme';
    }

    if (!empty($titre) && !empty($contenu)) {
        $stmt = $pdo->prepare("INSERT INTO poemes (titre, auteur, categorie, contenu) VALUES (?, ?, ?, ?)");
        $stmt->execute([$titre, $auteur, $categorie, $contenu]);
        header('Location: dashboard.php?view=poemes&msg=created');
        exit;
    }
}

// Vue active (dashboard, poemes, publier, corbeille)
$view = $_GET['view'] ?? 'dashboard';

// ==========================================
// 📊 RECUPÉRATION DES STATISTIQUES RÉELLES BDD
// ==========================================

// 1. Nombre total de poèmes actifs (non supprimés)
$total_poemes = (int) $pdo->query("SELECT COUNT(*) FROM poemes WHERE date_suppression IS NULL")->fetchColumn();

// 2. Nombre total de poèmes dans la corbeille
$total_corbeille = (int) $pdo->query("SELECT COUNT(*) FROM poemes WHERE date_suppression IS NOT NULL")->fetchColumn();

// 3. Nombre total de vues
$total_vues = (int) $pdo->query("SELECT COUNT(*) FROM vues")->fetchColumn();

// 4. Nombre d'auteurs uniques
$total_auteurs = (int) $pdo->query("SELECT COUNT(DISTINCT auteur) FROM poemes WHERE date_suppression IS NULL AND auteur IS NOT NULL AND auteur != ''")->fetchColumn();

// 5. Somme des likes des poèmes actifs
$total_likes = (int) $pdo->query("SELECT COALESCE(SUM(likes), 0) FROM poemes WHERE date_suppression IS NULL")->fetchColumn();

// 6. Vues de la semaine
try {
    $vues_semaine = (int) $pdo->query("SELECT COUNT(*) FROM vues WHERE date_vue >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
} catch (PDOException $e) {
    $vues_semaine = $total_vues;
}

// Requêtes selon la vue active
if ($view === 'corbeille') {
    $poemes = $pdo->query("SELECT * FROM poemes WHERE date_suppression IS NOT NULL ORDER BY date_suppression DESC")->fetchAll();
} else {
    $poemes = $pdo->query("SELECT * FROM poemes WHERE date_suppression IS NULL ORDER BY date_creation DESC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr" class="h-full bg-[#1C1A17]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🪶</text></svg>">
    <title>Administration — Symphonie des Mots</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Polices Google Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap">

    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-serif { font-family: 'Playfair Display', serif; }
    </style>
</head>
<body class="min-h-full flex text-slate-800 bg-[#FAF8F5]">

    <!-- 1. SIDEBAR SOMBRE -->
    <aside class="w-64 bg-[#1A1917] text-slate-300 flex flex-col justify-between shrink-0 min-h-screen">
        <div>
            <!-- Header Sidebar -->
            <div class="p-6 flex items-center gap-3 border-b border-white/5">
                <div class="w-10 h-10 rounded-full bg-[#8C6D46]/20 text-[#C5A880] flex items-center justify-center font-serif text-lg font-bold border border-[#8C6D46]/30">
                    S
                </div>
                <div>
                    <h1 class="font-serif text-lg text-white font-medium tracking-tight">Symphonie</h1>
                    <p class="text-[10px] tracking-widest text-[#8C6D46] uppercase font-semibold">ESPACE ÉDITEUR</p>
                </div>
            </div>

            <!-- Menu Navigation -->
            <nav class="p-4 space-y-1 text-xs font-medium">
                <a href="dashboard.php?view=dashboard" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-colors <?= $view === 'dashboard' ? 'bg-[#8C6D46]/80 text-white shadow-sm' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    Tableau de bord
                </a>

                <a href="dashboard.php?view=poemes" class="flex items-center justify-between px-4 py-3 rounded-xl transition-colors <?= $view === 'poemes' ? 'bg-[#8C6D46]/80 text-white shadow-sm' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        Mes Poèmes
                    </div>
                    <span class="bg-white/10 text-slate-300 text-[10px] px-2 py-0.5 rounded-full font-bold"><?= $total_poemes ?></span>
                </a>

                <a href="dashboard.php?view=publier" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-colors <?= $view === 'publier' ? 'bg-[#8C6D46]/80 text-white shadow-sm' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Nouveau Poème
                </a>

                <!-- ONGLET CORBEILLE -->
                <a href="dashboard.php?view=corbeille" class="flex items-center justify-between px-4 py-3 rounded-xl transition-colors <?= $view === 'corbeille' ? 'bg-rose-950/40 text-rose-300 border border-rose-800/50' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        Corbeille
                    </div>
                    <?php if ($total_corbeille > 0): ?>
                        <span class="bg-rose-500/20 text-rose-300 text-[10px] px-2 py-0.5 rounded-full font-bold"><?= $total_corbeille ?></span>
                    <?php endif; ?>
                </a>
            </nav>
        </div>

        <!-- Déconnexion -->
        <div class="p-4 border-t border-white/5">
            <a href="dashboard.php?action=logout" class="flex items-center gap-2 px-4 py-2.5 text-xs text-rose-400 hover:bg-rose-500/10 rounded-xl transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                Déconnexion
            </a>
        </div>
    </aside>

    <!-- 2. CONTENU PRINCIPAL -->
    <main class="flex-1 p-8 md:p-12 overflow-y-auto max-w-6xl">

        <!-- HEADER -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-10">
            <div>
                <h1 class="font-serif text-3xl md:text-4xl text-[#1E1B18] font-normal tracking-tight">
                    <?php 
                        if ($view === 'poemes') echo 'Catalogue de Poèmes';
                        elseif ($view === 'publier') echo 'Publier un Poème';
                        elseif ($view === 'corbeille') echo 'Corbeille des Poèmes';
                        else echo 'Tableau de Bord Administration';
                    ?>
                </h1>
                <p class="text-xs text-slate-500 mt-1 font-light">
                    <?php 
                        if ($view === 'poemes') echo 'Gérez l\'ensemble des poèmes publiés sur l\'anthologie.';
                        elseif ($view === 'publier') echo 'Rédigez et intégrez un nouveau poème au catalogue.';
                        elseif ($view === 'corbeille') echo 'Poèmes supprimés. Restaurez-les ou effacez-les définitivement.';
                        else echo 'Statistiques réelles issues directement de la base de données.';
                    ?>
                </p>
            </div>

            <div class="flex items-center gap-3">
                <?php if ($view === 'poemes'): ?>
                    <a href="dashboard.php?view=publier" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#8C6D46] text-white text-xs font-semibold hover:bg-[#725736] shadow-sm transition-all">
                        <span>⊕</span> Publier un poème
                    </a>
                <?php endif; ?>

                <a href="../index.php" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50 shadow-sm transition-all">
                    🪶 Voir le site
                </a>
            </div>
        </div>

        <!-- MESSAGES D'ALERTE -->
        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] === 'created'): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs p-4 rounded-2xl mb-8 flex items-center justify-between">
                    <span>✨ Poème publié avec succès sur l'anthologie !</span>
                </div>
            <?php elseif ($_GET['msg'] === 'trashed'): ?>
                <div class="bg-amber-50 border border-amber-200 text-amber-800 text-xs p-4 rounded-2xl mb-8 flex items-center justify-between">
                    <span>🗑️ Le poème a été déplacé dans la corbeille.</span>
                </div>
            <?php elseif ($_GET['msg'] === 'restored'): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs p-4 rounded-2xl mb-8 flex items-center justify-between">
                    <span>♻️ Le poème a été restauré avec succès !</span>
                </div>
            <?php elseif ($_GET['msg'] === 'deleted_forever'): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-800 text-xs p-4 rounded-2xl mb-8 flex items-center justify-between">
                    <span>❌ Le poème a été supprimé définitivement.</span>
                </div>
            <?php endif; ?>
        <?php endif; ?>


        <!-- VUE 1 : DASHBOARD (STATISTIQUES RÉELLES BDD) -->
        <?php if ($view === 'dashboard'): ?>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
                <!-- 1. Vues Totales -->
                <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm flex flex-col justify-between">
                    <div class="flex justify-between items-start">
                        <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">VISITES TOTALES</span>
                        <span class="p-2 rounded-xl bg-blue-50 text-blue-600 text-xs">👁️</span>
                    </div>
                    <div class="mt-4">
                        <p class="font-serif text-3xl font-normal text-[#2C5282]">
                            <?= number_format($total_vues, 0, ',', ' ') ?>
                        </p>
                        <p class="text-[11px] text-slate-500 font-medium mt-1">
                            📊 <?= number_format($vues_semaine, 0, ',', ' ') ?> cette semaine
                        </p>
                    </div>
                </div>

                <!-- 2. Poèmes Actifs -->
                <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm flex flex-col justify-between">
                    <div class="flex justify-between items-start">
                        <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">POÈMES EN LIGNE</span>
                        <span class="p-2 rounded-xl bg-amber-50 text-amber-700 text-xs">📖</span>
                    </div>
                    <div class="mt-4">
                        <p class="font-serif text-3xl font-normal text-[#8C6D46]">
                            <?= number_format($total_poemes, 0, ',', ' ') ?>
                        </p>
                        <p class="text-[11px] text-slate-500 mt-1">Œuvres contemporaines</p>
                    </div>
                </div>

                <!-- 3. Total des Mentions J'aime -->
                <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm flex flex-col justify-between">
                    <div class="flex justify-between items-start">
                        <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">TOTAL J'AIME</span>
                        <span class="p-2 rounded-xl bg-rose-50 text-rose-600 text-xs">❤️</span>
                    </div>
                    <div class="mt-4">
                        <p class="font-serif text-3xl font-normal text-[#9B2C2C]">
                            <?= number_format($total_likes, 0, ',', ' ') ?>
                        </p>
                        <p class="text-[11px] text-slate-500 mt-1">Cœurs attribués par les lecteurs</p>
                    </div>
                </div>

                <!-- 4. Auteurs Référencés -->
                <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm flex flex-col justify-between">
                    <div class="flex justify-between items-start">
                        <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">AUTEURS</span>
                        <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600 text-xs">✍️</span>
                    </div>
                    <div class="mt-4">
                        <p class="font-serif text-3xl font-normal text-[#276749]">
                            <?= number_format($total_auteurs, 0, ',', ' ') ?>
                        </p>
                        <p class="text-[11px] text-slate-500 mt-1">Plumes uniques enregistrées</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>


        <!-- VUE 2 : MES POÈMES (AVEC COMPOSANT DE NAVIGATION IMAGE) -->
        <?php if ($view === 'poemes'): ?>
            <section class="space-y-6">

                <!-- 🔍 BARRE DE NAVIGATION & RECHERCHE (CONFORME À TON IMAGE) -->
                <div class="bg-white/90 border border-slate-200/80 rounded-full px-6 py-3 shadow-sm flex flex-col lg:flex-row items-center justify-between gap-4">
                    <!-- Catégories (Pills) -->
                    <div class="flex items-center gap-2 overflow-x-auto w-full lg:w-auto py-1 text-xs font-medium scrollbar-none">
                        <button onclick="setCategory('Tous', this)" class="cat-btn px-4 py-2 rounded-full bg-[#735238] text-white transition-all shrink-0">Tous</button>
                        <button onclick="setCategory('Amour', this)" class="cat-btn px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 transition-all shrink-0">Amour</button>
                        <button onclick="setCategory('Mélancolie', this)" class="cat-btn px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 transition-all shrink-0">Mélancolie</button>
                        <button onclick="setCategory('Nature', this)" class="cat-btn px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 transition-all shrink-0">Nature</button>
                        <button onclick="setCategory('Éphémère', this)" class="cat-btn px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 transition-all shrink-0">Éphémère</button>
                        <button onclick="setCategory('Rêveries', this)" class="cat-btn px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 transition-all shrink-0">Rêveries</button>
                        <button onclick="setCategory('Nuit', this)" class="cat-btn px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 transition-all shrink-0">Nuit</button>
                        <button onclick="setCategory('Espoir', this)" class="cat-btn px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 transition-all shrink-0">Espoir</button>
                    </div>

                    <!-- Champ Recherche (Arrondi Style Pill) -->
                    <div class="relative w-full lg:w-72 text-xs">
                        <span class="absolute left-4 top-2.5 text-slate-400">🔍</span>
                        <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Rechercher vers, poète..." 
                               class="w-full bg-[#FAF8F5] border border-slate-200 rounded-full pl-10 pr-4 py-2.5 text-slate-700 placeholder-slate-400 focus:outline-none focus:border-[#735238] transition-all">
                    </div>
                </div>

                <!-- TABLEAU DES POÈMES -->
                <div class="bg-white border border-slate-200/80 rounded-2xl p-8 shadow-sm">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="font-serif text-xl font-medium text-slate-900">
                            Liste des poèmes (<span id="poemesCount" class="text-[#8C6D46]"><?= count($poemes) ?></span>)
                        </h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs" id="poemesTable">
                            <thead>
                                <tr class="text-slate-400 font-bold uppercase tracking-wider border-b border-slate-100 pb-3">
                                    <th class="py-3 px-2">TITRE</th>
                                    <th class="py-3 px-2">AUTEUR</th>
                                    <th class="py-3 px-2">THÈME</th>
                                    <th class="py-3 px-2">LIKES</th>
                                    <th class="py-3 px-2 text-right">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($poemes as $p): ?>
                                    <tr class="hover:bg-slate-50/80 transition-colors poeme-row" data-category="<?= htmlspecialchars($p['categorie'] ?? 'Tous') ?>">
                                        <td class="py-4 px-2 font-serif text-slate-900 font-medium text-sm">
                                            <?= htmlspecialchars($p['titre']) ?>
                                        </td>
                                        <td class="py-4 px-2 uppercase tracking-wider text-slate-700 font-semibold text-[11px]">
                                            <?= htmlspecialchars($p['auteur'] ?? 'Anonyme') ?>
                                        </td>
                                        <td class="py-4 px-2">
                                            <span class="bg-[#F5F0EB] text-[#8C6D46] text-[10px] px-2.5 py-1 rounded-full font-medium">
                                                <?= htmlspecialchars($p['categorie'] ?? 'Tous') ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-2 text-slate-600 font-medium">
                                            ❤️ <?= (int)$p['likes'] ?>
                                        </td>
<td class="py-4 px-2 text-right flex items-center justify-end gap-2">
    <!-- Bouton Éditer (Crayon) -->
    <button onclick="openEditModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)" 
            class="text-amber-600 hover:text-amber-800 text-base p-1 transition-colors" 
            title="Modifier le poème">
        ✏️
    </button>

    <!-- Bouton Corbeille (Ton lien existant) -->
    <a href="dashboard.php?action=delete&id=<?= $p['id'] ?>" 
       onclick="return confirm('Déplacer ce poème dans la corbeille ?')" 
       class="text-rose-500 hover:text-rose-700 text-base p-1 transition-colors" 
       title="Mettre en corbeille">
        🗑️
    </a>
</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        <?php endif; ?>


        <!-- VUE : CORBEILLE -->
        <?php if ($view === 'corbeille'): ?>
            <section class="bg-white border border-slate-200/80 rounded-2xl p-8 shadow-sm">
                <h2 class="font-serif text-xl font-medium text-slate-900 mb-6">
                    Poèmes en corbeille (<?= count($poemes) ?>)
                </h2>

                <?php if (empty($poemes)): ?>
                    <p class="text-xs text-slate-400 py-8 text-center italic">La corbeille est vide.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="text-slate-400 font-bold uppercase tracking-wider border-b border-slate-100 pb-3">
                                    <th class="py-3 px-2">TITRE</th>
                                    <th class="py-3 px-2">AUTEUR</th>
                                    <th class="py-3 px-2">DATE SUPPRESSION</th>
                                    <th class="py-3 px-2 text-right">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($poemes as $p): ?>
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="py-4 px-2 font-serif text-slate-900 font-medium text-sm">
                                            <?= htmlspecialchars($p['titre']) ?>
                                        </td>
                                        <td class="py-4 px-2 uppercase tracking-wider text-slate-700 font-semibold text-[11px]">
                                            <?= htmlspecialchars($p['auteur'] ?? 'Anonyme') ?>
                                        </td>
                                        <td class="py-4 px-2 text-slate-400">
                                            <?= date('d/m/Y H:i', strtotime($p['date_suppression'])) ?>
                                        </td>
                                        <td class="py-4 px-2 text-right space-x-2">
                                            <!-- Restaurer -->
                                            <a href="dashboard.php?action=restore&id=<?= $p['id'] ?>" 
                                               class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 px-3 py-1.5 rounded-lg font-semibold transition-colors" title="Restaurer">
                                                ♻️ Restaurer
                                            </a>
                                            <!-- Supprimer définitivement -->
                                            <a href="dashboard.php?action=force_delete&id=<?= $p['id'] ?>" 
                                               onclick="return confirm('Attention : cette suppression est définitive !')" 
                                               class="inline-flex items-center gap-1 bg-rose-50 text-rose-700 hover:bg-rose-100 px-3 py-1.5 rounded-lg font-semibold transition-colors" title="Supprimer définitivement">
                                                ❌ Effacer
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>


        <!-- VUE 3 : PUBLIER UN POÈME -->
        <?php if ($view === 'publier'): ?>
            <section class="bg-white border border-slate-200/80 rounded-2xl p-8 shadow-sm">
                <div class="flex justify-between items-center mb-6 border-b border-slate-100 pb-4">
                    <h2 class="font-serif text-xl font-medium text-slate-900 flex items-center gap-2">
                        <span class="text-[#8C6D46] text-lg">⊕</span> Publier une nouvelle œuvre
                    </h2>
                    <span class="text-[11px] bg-[#F5F0EB] text-[#8C6D46] px-3 py-1 rounded-full font-medium">Espace Édition</span>
                </div>

                <form method="POST" action="" class="space-y-6 text-xs">
                    
                    <!-- Titre & Auteur -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block font-bold text-slate-600 uppercase tracking-wider mb-2">TITRE DU POÈME *</label>
                            <input type="text" name="titre" required placeholder="ex: Les Ombrages du Soir" 
                                   class="w-full bg-[#FAF8F5] border border-slate-200 rounded-xl p-3 text-slate-800 focus:outline-none focus:border-[#8C6D46]">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-600 uppercase tracking-wider mb-2">NOM DE L'AUTEUR *</label>
                            <input type="text" name="auteur" placeholder="ex: CLAIRE MOREAU" 
                                   class="w-full bg-[#FAF8F5] border border-slate-200 rounded-xl p-3 text-slate-800 focus:outline-none focus:border-[#8C6D46]">
                        </div>
                    </div>

                    <!-- Thématique -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block font-bold text-slate-600 uppercase tracking-wider mb-2">THÉMATIQUE / THÈME</label>
                            <select name="categorie" class="w-full bg-[#FAF8F5] border border-slate-200 rounded-xl p-3 text-slate-800 focus:outline-none focus:border-[#8C6D46]">
                                <option value="Amour">Amour</option>
                                <option value="Mélancolie">Mélancolie</option>
                                <option value="Nature">Nature</option>
                                <option value="Éphémère">Éphémère</option>
                                <option value="Rêveries">Rêveries</option>
                                <option value="Nuit">Nuit</option>
                                <option value="Espoir">Espoir</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-600 uppercase tracking-wider mb-2">TAGS</label>
                            <input type="text" placeholder="Poésie, Vers, Art" class="w-full bg-[#FAF8F5] border border-slate-200 rounded-xl p-3 text-slate-800 focus:outline-none focus:border-[#8C6D46]">
                        </div>
                    </div>

                    <!-- Texte Intégral -->
                    <div>
                        <label class="block font-bold text-slate-600 uppercase tracking-wider mb-2">TEXTE INTÉGRAL DU POÈME *</label>
                        <textarea name="contenu" rows="8" required placeholder="Rédigez ou collez l'intégralité du poème ici..." 
                                  class="w-full bg-[#FAF8F5] border border-slate-200 rounded-xl p-4 font-serif italic text-slate-800 text-sm focus:outline-none focus:border-[#8C6D46]"></textarea>
                    </div>

                    <!-- Bouton Soumettre -->
                    <div class="flex justify-end pt-2">
                        <button type="submit" name="add_poeme" 
                                class="bg-[#8C6D46] hover:bg-[#725736] text-white text-xs font-semibold px-6 py-3 rounded-xl transition-all shadow-sm flex items-center gap-2">
                            <span>⊕</span> PUBLIER SUR L'ANTHOLOGIE
                        </button>
                    </div>

                </form>
            </section>
        <?php endif; ?>

    </main>

    <!-- Script de filtrage JS (Affiche/Masque les poèmes selon catégorie + recherche) -->
    <script>
        let selectedCategory = 'Tous';

        function setCategory(category, element) {
            selectedCategory = category;
            
            // Mise à jour de l'apparence des boutons de catégorie
            document.querySelectorAll('.cat-btn').forEach(btn => {
                btn.className = 'cat-btn px-4 py-2 rounded-full text-slate-600 hover:text-slate-900 transition-all shrink-0';
            });
            
            // Style de la catégorie active (bouton marron foncé / bordure noire comme sur l'image)
            if (category === 'Tous') {
                element.className = 'cat-btn px-4 py-2 rounded-full bg-[#735238] text-white transition-all shrink-0 font-medium';
            } else {
                element.className = 'cat-btn px-4 py-2 rounded-full border-2 border-black font-semibold text-slate-900 transition-all shrink-0';
            }

            filterTable();
        }

        function filterTable() {
            let searchInput = document.getElementById("searchInput").value.toLowerCase();
            let rows = document.querySelectorAll(".poeme-row");
            let visibleCount = 0;

            rows.forEach(row => {
                let text = row.innerText.toLowerCase();
                let category = row.getAttribute("data-category");

                let matchesSearch = text.includes(searchInput);
                let matchesCategory = (selectedCategory === 'Tous' || category.toLowerCase() === selectedCategory.toLowerCase());

                if (matchesSearch && matchesCategory) {
                    row.style.display = "";
                    visibleCount++;
                } else {
                    row.style.display = "none";
                }
            });

            // Met à jour le compteur dynamique
            let countSpan = document.getElementById("poemesCount");
            if (countSpan) countSpan.innerText = visibleCount;
        }
    </script>
    <!-- MODALE DE MODIFICATION DU POÈME -->
<div id="editModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm hidden items-center justify-center p-4 z-50">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 md:p-8 shadow-2xl relative border border-slate-100">
        
        <div class="flex justify-between items-center mb-6">
            <h3 class="font-serif text-xl font-bold text-slate-800">Modifier le poème</h3>
            <button onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 text-2xl font-light">&times;</button>
        </div>

        <form action="dashboard.php" method="POST" class="space-y-4">
            <!-- Champs cachés pour l'action et l'ID -->
            <input type="hidden" name="action" value="update_poem">
            <input type="hidden" name="id" id="edit_id">

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Titre</label>
                <input type="text" name="titre" id="edit_titre" required 
                       class="w-full bg-[#FAF8F5] border border-slate-200 rounded-xl px-4 py-2 text-sm text-slate-800 focus:outline-none focus:border-amber-700">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Auteur</label>
                <input type="text" name="auteur" id="edit_auteur" 
                       class="w-full bg-[#FAF8F5] border border-slate-200 rounded-xl px-4 py-2 text-sm text-slate-800 focus:outline-none focus:border-amber-700">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Thème / Catégorie</label>
                <select name="categorie" id="edit_categorie" 
                        class="w-full bg-[#FAF8F5] border border-slate-200 rounded-xl px-4 py-2 text-sm text-slate-800 focus:outline-none focus:border-amber-700">
                    <option value="Amour">Amour</option>
                    <option value="Mélancolie">Mélancolie</option>
                    <option value="Nature">Nature</option>
                    <option value="Éphémère">Éphémère</option>
                    <option value="Rêveries">Rêveries</option>
                    <option value="Nuit">Nuit</option>
                    <option value="Espoir">Espoir</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Contenu (Vers)</label>
                <textarea name="contenu" id="edit_contenu" rows="6" required 
                          class="w-full bg-[#FAF8F5] border border-slate-200 rounded-xl p-4 text-sm font-serif italic text-slate-800 focus:outline-none focus:border-amber-700 leading-relaxed"></textarea>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeEditModal()" class="px-5 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800">
                    Annuler
                </button>
                <button type="submit" class="bg-[#735238] hover:bg-[#5b402b] text-white px-6 py-2 rounded-full text-xs font-medium shadow-sm transition-colors">
                    Enregistrer les modifications
                </button>
            </div>
        </form>

    </div>
</div>

<!-- SCRIPT JAVASCRIPT POÈME -->
<script>
function openEditModal(poeme) {
    document.getElementById('edit_id').value = poeme.id;
    document.getElementById('edit_titre').value = poeme.titre;
    document.getElementById('edit_auteur').value = poeme.auteur || '';
    document.getElementById('edit_categorie').value = poeme.categorie || 'Amour';
    document.getElementById('edit_contenu').value = poeme.contenu;

    const modal = document.getElementById('editModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEditModal() {
    const modal = document.getElementById('editModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
</body>
</html>