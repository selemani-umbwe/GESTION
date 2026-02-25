<?php
// caissier_sc/includes/caissier_sc_header.php
session_start();

// Sécurité : Vérifier si l'utilisateur est connecté et est un caissier
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'caissier') {
    header('location: ../login_register.php');
    exit;
}

// Récupérer l'email de l'utilisateur pour la page "Mon Compte"
if(!isset($_SESSION['email'])) {
    // Si l'email n'est pas en session, on le récupère
    require_once '../db.php'; // Remonter de 2 niveaux pour db.php
    $stmt = $conn->prepare("SELECT email FROM Utilisateurs WHERE id_utilisateur = ?");
    $stmt->bind_param("i", $_SESSION['id_utilisateur']);
    $stmt->execute();
    $stmt->bind_result($email);
    $stmt->fetch();
    $_SESSION['email'] = $email;
    $stmt->close();
}


$page_title = $page_title ?? 'Espace Caissier';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - C.S.C. MUKUBA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.1/css/all.min.css">
    <!-- Le chemin vers le CSS doit remonter d'un niveau -->
    <link rel="stylesheet" href="../css/style_enhanced.css">
</head>
<body>
<div class="d-flex" id="wrapper">