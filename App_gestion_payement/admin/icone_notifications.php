<?php
// includes/icone_notifications.php
// Ce composant est conçu pour être inclus dans d'autres pages.
// Il a besoin que la session soit démarrée et que la connexion $conn soit disponible.

// Vérification de sécurité pour s'assurer que le composant n'est pas appelé dans un contexte invalide
if (isset($conn) && isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    
    $id_utilisateur_connecte = $_SESSION['id_utilisateur'];
    $role_utilisateur_connecte = $_SESSION['role'];
    $nombre_notifications_non_lues = 0;

    // 1. Compter les notifications non lues pour l'utilisateur actuel
    $stmt_count = $conn->prepare("SELECT COUNT(*) FROM Notifications WHERE id_utilisateur_destinataire = ? AND est_lu = 0");
    $stmt_count->bind_param("i", $id_utilisateur_connecte);
    $stmt_count->execute();
    $stmt_count->bind_result($nombre_notifications_non_lues);
    $stmt_count->fetch();
    $stmt_count->close();

    // 2. Déterminer le chemin correct vers la page de notifications
    // Ce dictionnaire permet de mapper un rôle à son dossier correspondant
    $dossier_par_role = [
        'admin' => 'admin',
        'caissier' => 'caissier_sc',
        'eleve' => 'eleve'
    ];
    $url_page_notifications = $dossier_par_role[$role_utilisateur_connecte] . 'notifications.php';
    
?>
    <!-- HTML du composant : Icône flottante -->
    <a href="<?php echo $url_page_notifications; ?>" id="notification-fab" data-bs-toggle="tooltip" data-bs-placement="left" title="Centre de Notifications">
        <i class="fas fa-bell"></i>
        
        <?php if ($nombre_notifications_non_lues > 0): ?>
            <span class="notification-badge"><?php echo $nombre_notifications_non_lues; ?></span>
        <?php endif; ?>
    </a>
<?php
} // Fin de la vérification de sécurité
?>