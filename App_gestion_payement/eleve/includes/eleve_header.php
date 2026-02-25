<?php
// eleve/includes/eleve_header.php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'eleve') {
    header('location: ../login_register.php');
    exit;
}

// Assurer que les infos de l'élève sont en session pour éviter des requêtes répétées
if (!isset($_SESSION['id_eleve'])) {
    require_once '../db.php';
    $stmt = $conn->prepare("SELECT id_eleve, id_classe, id_option, email FROM Eleves e JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur WHERE e.id_utilisateur = ?");
    $stmt->bind_param("i", $_SESSION['id_utilisateur']);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    if ($result) {
        $_SESSION['id_eleve'] = $result['id_eleve'];
        $_SESSION['id_classe'] = $result['id_classe'];
        $_SESSION['id_option'] = $result['id_option'];
        $_SESSION['email'] = $result['email'];
    }
    $stmt->close();
}

$page_title = $page_title ?? 'Espace Élève';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - C.S.C. MUKUBA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.1/css/all.min.css">
    <link rel="stylesheet" href="../css/style_enhanced.css">
</head>
<body>
<div class="d-flex" id="wrapper">