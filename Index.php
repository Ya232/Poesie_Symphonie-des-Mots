<?php
// Inclusion de la connexion BDD
require_once 'db/db.php';

// 1. Enregistrer la visite pour les statistiques
try {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt_vue = $pdo->prepare("INSERT INTO vues (ip_visiteur) VALUES (?)");
    $stmt_vue->execute([$ip]);
} catch (Exception $e) {
    // Silencieux en cas d'erreur de log
}

// 2. Récupérer le poème du jour (non supprimé)
$stmt_jour = $pdo->query("SELECT * FROM poemes WHERE est_poeme_du_jour = 1 AND date_suppression IS NULL LIMIT 1");
$poeme_du_jour = $stmt_jour->fetch();

// 3. Récupérer tous les poèmes non supprimés (du plus récent au plus ancien)
$stmt_tous = $pdo->query("SELECT * FROM poemes WHERE date_suppression IS NULL ORDER BY date_creation DESC");
$poemes = $stmt_tous->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr" class="bg-[#FAF8F5] text-slate-800 font-sans antialiased">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🪶</text></svg>">
    <title>Symphonie des Mots</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Config Tailwind externe -->
    <script src="assets/js/tailwind.config.js"></script>

    <!-- CSS externe -->
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        /* Style utilitaire pour masquer la barre de défilement tout en gardant le scroll */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="min-h-screen bg-[#FAF8F5] px-4 md:px-8 py-4 max-w-[1400px] mx-auto flex flex-col justify-between">

    <!-- 1. BARRE DE NAVIGATION (NAVBAR) -->
    <nav class="flex items-center justify-between py-4 mb-8 md:mb-12">
        <!-- Logo & Badge -->
        <div class="flex items-center gap-2.5 md:gap-3">
            <span class="text-xl">🪶</span>
            <span class="font-serif text-lg md:text-xl font-medium tracking-tight text-[#1E1B18]">Symphonie des Mots</span>
            <span class="bg-[#F0EAE1] text-[#8C6D46] text-[10px] md:text-[11px] font-medium px-2.5 py-0.5 rounded-full border border-[#E5DACD]">
                Anthologie Officielle
            </span>
        </div>

        <!-- Bouton Ambiance Sonore -->
        <button id="music-toggle" onclick="toggleMusic()" 
                class="flex items-center gap-2 px-4 py-2 rounded-full border border-[#E5DACD] bg-white/80 hover:bg-white transition-all text-xs font-medium text-slate-700 shadow-sm active:scale-95">
            <span id="music-icon" class="text-sm">🔇</span> 
            <span id="music-text">Ambiance Sonore</span>
        </button>
    </nav>

    <!-- Lecteur audio en arrière-plan (Masqué) -->
    <audio id="bg-music" loop preload="auto">
        <source src="audio/piste1.mp3" type="audio/mpeg">
        Votre navigateur ne supporte pas l'élément audio.
    </audio>

    <!-- 2. EN-TÊTE PRINCIPAL (HERO SECTION) -->
    <section class="text-center max-w-3xl mx-auto my-6 md:my-8 px-2">
        <h1 class="font-serif text-4xl sm:text-6xl md:text-7xl text-[#1E1B18] tracking-tight mb-4 font-normal">
            Symphonie des Mots
        </h1>
        <p class="font-serif italic text-base sm:text-lg md:text-xl text-slate-500 font-light leading-relaxed">
            Vers contemporains, fragments d'émotions et murmures de l'âme gravés sur papier d'exception.
        </p>
    </section>

    <!-- 3. CARTE POÈME DU JOUR -->
    <?php if ($poeme_du_jour): ?>
    <section class="max-w-3xl mx-auto my-6 md:my-10 w-full">
        <div class="bg-[#F5F0EB]/70 border border-[#EAE1D5] rounded-2xl p-5 md:p-8 relative shadow-sm">
            
            <div class="flex justify-between items-center mb-4">
                <span class="inline-flex items-center gap-1 text-[10px] md:text-[11px] font-semibold tracking-wider text-[#8C6D46] uppercase bg-white/80 px-3 py-1 rounded-full border border-[#E5DACD]">
                    🔥 POÈME DU JOUR
                </span>
            </div>

            <h2 class="font-serif text-xl sm:text-2xl md:text-3xl font-medium text-slate-900 mb-2">
                <?= htmlspecialchars($poeme_du_jour['titre']) ?>
            </h2>
            <p class="font-serif italic text-slate-600 text-base md:text-lg mb-6 line-clamp-2">
                "<?= htmlspecialchars(mb_strimwidth($poeme_du_jour['contenu'], 0, 90, '...')) ?>"
            </p>

            <div class="pt-4 border-t border-[#E5DACD]/60 flex justify-between items-center text-xs">
                <span class="font-semibold tracking-widest text-slate-600 uppercase">
                    <?= htmlspecialchars($poeme_du_jour['auteur'] ?? 'Anonyme') ?>
                </span>
                <button onclick="openModal(<?= htmlspecialchars(json_encode($poeme_du_jour), ENT_QUOTES, 'UTF-8') ?>)" 
                        class="font-medium text-slate-800 hover:text-black flex items-center gap-1 transition-colors">
                    Découvrir l'œuvre &rarr;
                </button>
            </div>

        </div>
    </section>
    <?php endif; ?>

    <!-- 4. BARRE DE FILTRES ET RECHERCHE -->
    <section class="max-w-6xl mx-auto w-full my-6 md:my-8">
        <div class="bg-white border border-slate-100 rounded-[2.5rem] p-3 md:px-6 md:py-3 flex flex-col lg:flex-row items-center justify-between gap-4 shadow-sm">
            
            <!-- Tags filtrables style pilules -->
            <div class="flex items-center gap-2 overflow-x-auto w-full lg:w-auto py-1 no-scrollbar text-xs font-medium">
                <button onclick="filtrerCategorie('Tous', this)" class="cat-pill bg-[#6D4C33] text-white px-5 py-2 rounded-full transition-all shrink-0">Tous</button>
                <button onclick="filtrerCategorie('Amour', this)" class="cat-pill text-slate-600 hover:text-slate-900 px-5 py-2 rounded-full transition-all shrink-0">Amour</button>
                <button onclick="filtrerCategorie('Mélancolie', this)" class="cat-pill text-slate-600 hover:text-slate-900 px-5 py-2 rounded-full transition-all shrink-0">Mélancolie</button>
                <button onclick="filtrerCategorie('Nature', this)" class="cat-pill text-slate-600 hover:text-slate-900 px-5 py-2 rounded-full transition-all shrink-0">Nature</button>
                <button onclick="filtrerCategorie('Éphémère', this)" class="cat-pill text-slate-600 hover:text-slate-900 px-5 py-2 rounded-full transition-all shrink-0">Éphémère</button>
                <button onclick="filtrerCategorie('Rêveries', this)" class="cat-pill text-slate-600 hover:text-slate-900 px-5 py-2 rounded-full transition-all shrink-0">Rêveries</button>
                <button onclick="filtrerCategorie('Nuit', this)" class="cat-pill text-slate-600 hover:text-slate-900 px-5 py-2 rounded-full transition-all shrink-0">Nuit</button>
                <button onclick="filtrerCategorie('Espoir', this)" class="cat-pill text-slate-600 hover:text-slate-900 px-5 py-2 rounded-full transition-all shrink-0">Espoir</button>
            </div>

            <!-- Input Recherche -->
            <div class="relative w-full lg:w-80">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-cyan-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="text" id="search-input" onkeyup="rechercherPoeme()" placeholder="Rechercher vers, poète..." 
                       class="w-full bg-[#FAF8F5] border border-slate-100 focus:border-slate-300 rounded-full pl-11 pr-5 py-2.5 text-xs text-slate-700 placeholder-slate-400 focus:outline-none transition-all">
            </div>

        </div>
    </section>

    <!-- 5. TITRE SECTION GALERIE -->
    <section class="max-w-6xl mx-auto w-full mt-10 mb-6 flex justify-between items-center text-xs text-slate-400 tracking-wider">
        <div class="flex items-center gap-2 font-semibold uppercase text-slate-600">
            <span>🪶</span> TOUTES LES ŒUVRES (<span id="total-count"><?= count($poemes) ?></span>)
        </div>
        <div class="font-serif italic hidden md:block text-slate-400">
            « La poésie est la musique du cœur écrite avec la plume de l'âme. »
        </div>
    </section>

    <!-- 6. GRILLE DES POÈMES -->
    <main class="max-w-6xl mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-24 w-full" id="poemes-grid">
        <?php if (empty($poemes)): ?>
            <div class="col-span-full text-center py-16 text-slate-400 font-serif text-lg">
                Aucun poème n'a encore été publié.
            </div>
        <?php else: ?>
            <?php foreach ($poemes as $poeme): ?>
                <article class="poeme-card bg-white border border-slate-200/60 rounded-2xl p-6 md:p-8 shadow-sm hover:shadow-md transition-all duration-300 flex flex-col justify-between group"
                         data-categorie="<?= htmlspecialchars($poeme['categorie'] ?? 'Tous') ?>"
                         data-titre="<?= strtolower(htmlspecialchars($poeme['titre'])) ?>"
                         data-auteur="<?= strtolower(htmlspecialchars($poeme['auteur'] ?? '')) ?>"
                         data-contenu="<?= strtolower(htmlspecialchars($poeme['contenu'])) ?>">
                    <div>
                        <h2 class="font-serif text-2xl font-medium text-slate-900 mb-3 group-hover:text-[#8C6D46] transition-colors">
                            <?= htmlspecialchars($poeme['titre']) ?>
                        </h2>
                        
                        <p class="font-serif text-base italic text-slate-700 whitespace-pre-line leading-relaxed mb-6 line-clamp-5">
                            <?= htmlspecialchars($poeme['contenu']) ?>
                        </p>
                    </div>

                    <div>
                        <span class="block text-xs font-semibold tracking-widest text-[#8C6D46] uppercase mb-6">
                            — <?= htmlspecialchars($poeme['auteur'] ?? 'Anonyme') ?>
                        </span>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                            <button onclick="openModal(<?= htmlspecialchars(json_encode($poeme), ENT_QUOTES, 'UTF-8') ?>)" 
                                    class="text-xs font-semibold text-slate-500 hover:text-slate-900 transition-colors flex items-center gap-1">
                                📖 <span class="underline underline-offset-4 decoration-slate-200">Lire tout</span>
                            </button>

                            <div class="flex items-center gap-2">
                                <button onclick="likePoeme(<?= $poeme['id'] ?>, this)" 
                                        class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-rose-500 bg-slate-50 hover:bg-rose-50 px-3 py-1.5 rounded-full transition-all">
                                    ❤️ <span class="like-count"><?= $poeme['likes'] ?></span>
                                </button>

                                <a href="carte.php?id=<?= $poeme['id'] ?>" 
                                   class="text-xs font-medium text-[#8C6D46] border border-[#8C6D46]/30 hover:bg-[#8C6D46] hover:text-white px-3 py-1.5 rounded-full transition-all">
                                    📷 Carte
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <!-- MODALE DE LECTURE COMPLÈTE -->
    <div id="reader-modal" class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm hidden items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 md:p-10 shadow-2xl relative max-h-[90vh] flex flex-col justify-between">
            <button onclick="closeModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-700 text-2xl font-light transition-colors">&times;</button>

            <div class="overflow-y-auto pr-2">
                <h2 id="modal-title" class="font-serif text-2xl md:text-3xl font-bold text-slate-900 mb-1"></h2>
                <p id="modal-author" class="text-xs font-semibold tracking-widest text-[#8C6D46] uppercase mb-4"></p>
                <div id="modal-content" class="font-serif text-lg md:text-xl italic text-slate-800 whitespace-pre-line leading-relaxed border-t border-b border-slate-100 py-6 my-2"></div>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button onclick="closeModal()" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors">Fermer</button>
                <a id="modal-download" href="#" class="bg-[#8C6D46] hover:bg-[#725736] text-white px-5 py-2 rounded-full text-xs font-medium transition-colors">
                    Télécharger la carte
                </a>
            </div>
        </div>
    </div>

    <!-- 7. PIED DE PAGE (FOOTER) -->
    <footer class="max-w-6xl mx-auto w-full mt-16 pt-8 pb-12 border-t border-[#EAE1D5] text-slate-500">
        <div class="flex flex-col md:flex-row items-center justify-between gap-4 text-xs font-serif">
            
            <!-- Citation & Branding -->
            <div class="flex items-center gap-2">
                <span class="text-base">🪶</span>
                <span class="font-medium text-slate-800">Symphonie des Mots</span>
                <span class="text-slate-400">— Anthologie de poésie contemporaine</span>
            </div>

            <!-- Liens d'accès discret -->
            <!-- <div class="flex items-center gap-6 text-slate-500 font-sans text-[11px]">
                <a href="#top" class="hover:text-slate-900 transition-colors">↑ Haut de page</a>
                <a href="admin/login.php" class="hover:text-[#8C6D46] transition-colors">Administration</a>
            </div> -->

        </div>

        <!-- Copyright -->
        <div class="mt-6 text-center md:text-left text-[11px] text-slate-400 font-sans">
            &copy; <?= date('Y') ?> Symphonie des Mots. Tous droits réservés.
        </div>
    </footer>

    <!-- SCRIPT JS AVEC GESTION DE LA MUSIQUE -->
    <script>
        // 1. GESTION DE LA MUSIQUE D'AMBIANCE
        function toggleMusic() {
            const music = document.getElementById('bg-music');
            const icon = document.getElementById('music-icon');
            const text = document.getElementById('music-text');

            if (music.paused) {
                music.play().then(() => {
                    icon.textContent = '🔊';
                    text.textContent = 'Pause Ambiance';
                }).catch(error => {
                    console.log("Erreur lors de la lecture audio :", error);
                });
            } else {
                music.pause();
                icon.textContent = '🔇';
                text.textContent = 'Ambiance Sonore';
            }
        }

        // 2. GESTION DES FILTRES ET DE LA RECHERCHE
        let currentCategorie = 'Tous';

        function filtrerCategorie(categorie, el) {
            currentCategorie = categorie;

            document.querySelectorAll('.cat-pill').forEach(btn => {
                btn.className = 'cat-pill text-slate-600 hover:text-slate-900 px-5 py-2 rounded-full transition-all shrink-0';
            });

            if (categorie === 'Tous') {
                el.className = 'cat-pill bg-[#6D4C33] text-white px-5 py-2 rounded-full transition-all shrink-0';
            } else {
                el.className = 'cat-pill border-2 border-slate-900 text-slate-900 font-semibold px-5 py-2 rounded-full transition-all shrink-0';
            }

            rechercherPoeme();
        }

        function rechercherPoeme() {
            const query = document.getElementById('search-input').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.poeme-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const categorie = card.getAttribute('data-categorie');
                const titre = card.getAttribute('data-titre');
                const auteur = card.getAttribute('data-auteur');
                const contenu = card.getAttribute('data-contenu');

                const matchesCat = (currentCategorie === 'Tous' || categorie.toLowerCase() === currentCategorie.toLowerCase());
                const matchesSearch = query === '' || titre.includes(query) || auteur.includes(query) || contenu.includes(query);

                if (matchesCat && matchesSearch) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            const totalCountEl = document.getElementById('total-count');
            if (totalCountEl) totalCountEl.innerText = visibleCount;
        }
    </script>

    <!-- JS Externe -->
    <script src="assets/js/main.js"></script>
</body>
</html>