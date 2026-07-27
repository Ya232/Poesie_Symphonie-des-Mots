<?php
// On indique au navigateur que la réponse sera du JSON
header('Content-Type: application/json');

// Inclusion de la connexion BDD (remonte d'un dossier depuis api/)
require_once __DIR__ . '/../db/db.php';

// Vérification que la requête est envoyée en POST et contient un ID
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id'])) {
    $poeme_id = (int)$_POST['id'];

    if ($poeme_id > 0) {
        try {
            // 1. Incrémenter les likes
            $stmt = $pdo->prepare("UPDATE poemes SET likes = likes + 1 WHERE id = ?");
            $stmt->execute([$poeme_id]);

            // 2. Récupérer le nombre de likes mis à jour
            $stmt_count = $pdo->prepare("SELECT likes FROM poemes WHERE id = ?");
            $stmt_count->execute([$poeme_id]);
            $poeme = $stmt_count->fetch();

            if ($poeme) {
                echo json_encode([
                    'success' => true,
                    'likes' => $poeme['likes']
                ]);
                exit;
            }
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur de base de données : ' . $e->getMessage()
            ]);
            exit;
        }
    }
}

// Si la requête n'est pas valide
echo json_encode([
    'success' => false,
    'message' => 'Requête invalide'
]);
exit;