<?php
// db.php
// Configuration de la base de données
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Ex: root
define('DB_PASSWORD', ''); // Ex: '' ou votre mot de passe
define('DB_NAME', 'gestion_csc_mukuba_paie'); // Le nom de votre base de données

// Tente de se connecter à la base de données MySQL
try {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    // Définit le jeu de caractères en utf8mb4 pour une compatibilité complète
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    // Si la connexion échoue, affiche une erreur professionnelle et arrête le script.
    // Ne jamais afficher les détails de l'erreur en production.
    die("ERREUR : Impossible de se connecter à la base de données. " . $e->getMessage());
}
?>