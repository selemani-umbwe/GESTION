<?php
$page_title = 'Mes Notifications';
require_once 'includes/eleve_header.php'; // Utilise le header de l'élève
require_once 'includes/eleve_sidebar.php'; // Utilise la sidebar de l'élève
require_once '../db.php';

// ACTION CLÉ : Marquer les notifs comme lues
$conn->query("UPDATE Notifications SET est_lu = 1 WHERE id_utilisateur_destinataire = " . $_SESSION['id_utilisateur']);
$my_notifications = $conn->query("SELECT * FROM Notifications WHERE id_utilisateur_destinataire = " . $_SESSION['id_utilisateur'] . " ORDER BY date_creation DESC LIMIT 50");

// Fonction pour l'icône de notification (copiée de la page admin)
function get_notification_icon($type) {
    switch ($type) {
        case 'PAIEMENT_RECU': return 'fa-receipt text-success';
        case 'NOUVEAU_FRAIS': return 'fa-file-invoice-dollar text-info';
        case 'FRAIS_SUPPRIME': return 'fa-file-excel text-danger';
        case 'PASSWORD_RESET': return 'fa-key text-warning';
        case 'MESSAGE_ADMIN': return 'fa-bullhorn text-primary';
        default: return 'fa-info-circle text-secondary';
    }
}
?>
<div class="card-custom">
    <h5 class="card-title mb-4">Boîte de Réception</h5>
    <div class="list-group list-group-flush">
        <?php if($my_notifications->num_rows > 0): while($notif = $my_notifications->fetch_assoc()): ?>
        <div class="list-group-item d-flex gap-3 py-3">
            <i class="fas <?php echo get_notification_icon($notif['type_notification']); ?> fs-4 mt-1"></i>
            <div class="d-flex gap-2 w-100 justify-content-between">
                <div><p class="mb-0"><?php echo nl2br(htmlspecialchars($notif['message'])); ?></p></div>
                <small class="opacity-50 text-nowrap"><?php echo date('d/m/Y H:i', strtotime($notif['date_creation'])); ?></small>
            </div>
        </div>
        <?php endwhile; else: ?><p class="text-center text-muted mt-3">Vous n'avez aucune notification.</p><?php endif; ?>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>