<?php
// admin_header.php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header('location: ../login_register.php');
    exit;
}

// Définir le titre de la page (peut être changé sur chaque page principale)
if (!isset($page_title)) {
    $page_title = 'Espace Administrateur';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - C.S.C. MUKUBA</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.1/css/all.min.css">
    <!-- Le nouveau CSS amélioré -->
    <link rel="stylesheet" href="../css/style_enhanced.css">
</head>
<body>
<div class="d-flex" id="wrapper">