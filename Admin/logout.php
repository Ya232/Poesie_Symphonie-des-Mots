<?php
session_start();
require_once __DIR__ . '/../db/db.php';

// Action de déconnexion
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    // Vider les variables de session
    $_SESSION = array();

    // Détruire le cookie de session si présent
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Détruire la session
    session_destroy();

    // Rediriger vers la page de connexion
    header('Location: login.php');
    exit;
}

// Sécurité : Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: login.php');
    exit;
}