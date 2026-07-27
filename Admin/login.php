<?php
session_start();
require_once __DIR__ . '/../db/db.php';

// Rediriger si déjà connecté
if (isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true) {
    header('Location: dashboard.php');
    exit;
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($username) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        // Vérification du mot de passe haché
        if ($admin && password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_logged'] = true;
            $_SESSION['admin_user'] = $admin['username'];
            header('Location: dashboard.php');
            exit;
        } else {
            $erreur = "Identifiants incorrects.";
        }
    } else {
        $erreur = "Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr" class="bg-[#FAF8F5]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Administration — Symphonie des Mots</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="../assets/js/tailwind.config.js"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="bg-white border border-[#E2D9CD] rounded-2xl p-8 max-w-md w-full shadow-lg">
        <div class="text-center mb-6">
            <span class="text-3xl">🪶</span>
            <h1 class="font-serif text-2xl font-bold text-slate-900 mt-2">Espace Administration</h1>
            <p class="text-xs text-slate-500">Connectez-vous pour gérer les poèmes</p>
        </div>

        <?php if ($erreur): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-xs p-3 rounded-lg mb-4 text-center">
                <?= htmlspecialchars($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4 text-xs font-medium">
            <div>
                <label class="block text-slate-700 mb-1">Nom d'utilisateur</label>
                <input type="text" name="username" required 
                       class="w-full bg-[#FAF8F5] border border-slate-200 rounded-lg p-2.5 text-slate-800 focus:outline-none focus:border-[#8C6D46]">
            </div>

            <div>
                <label class="block text-slate-700 mb-1">Mot de passe</label>
                <input type="password" name="password" required 
                       class="w-full bg-[#FAF8F5] border border-slate-200 rounded-lg p-2.5 text-slate-800 focus:outline-none focus:border-[#8C6D46]">
            </div>

            <button type="submit" 
                    class="w-full bg-[#8C6D46] hover:bg-[#725736] text-white py-2.5 rounded-lg transition-colors font-semibold mt-2">
                Se connecter
            </button>
        </form>

        <div class="text-center mt-6">
            <a href="../index.php" class="text-xs text-slate-400 hover:text-slate-700">&larr; Retour au site</a>
        </div>
    </div>

</body>
</html>