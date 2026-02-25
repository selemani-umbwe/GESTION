<?php
$page_title = 'Centre de Notifications';
require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
require_once '../db.php';

$message = '';
$message_type = '';

// --- LOGIQUE D'ENVOI DE NOTIFICATION (COMPLÈTE) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['envoyer_notification'])) {
    $contenu_message = trim($_POST['contenu_message']);
    $type_notification = $_POST['type_notification'];
    $portee = $_POST['portee'];
    $user_ids = [];

    // --- 1. LOGIQUE POUR TROUVER LES IDs DES DESTINATAIRES ---
    $stmt = null;
    switch ($portee) {
        case 'role':
            $stmt = $conn->prepare("SELECT id_utilisateur FROM Utilisateurs WHERE role = ? AND est_actif = 1");
            $stmt->bind_param("s", $_POST['role_cible']);
            break;
        case 'classe':
            $stmt = $conn->prepare("SELECT u.id_utilisateur FROM Eleves e JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur WHERE e.id_classe = ? AND u.est_actif = 1");
            $stmt->bind_param("i", $_POST['id_classe_cible']);
            break;
        case 'option':
            $stmt = $conn->prepare("SELECT u.id_utilisateur FROM Eleves e JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur WHERE e.id_classe = ? AND e.id_option = ? AND u.est_actif = 1");
            $stmt->bind_param("ii", $_POST['id_classe_cible_option'], $_POST['id_option_cible']);
            break;
    }
    
    // Exécuter la requête de recherche si elle est définie
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        while($row = $result->fetch_assoc()) {
            $user_ids[] = $row['id_utilisateur'];
        }
        $stmt->close();
    }

    // --- 2. LOGIQUE D'ENVOI DANS LA BASE DE DONNÉES ---
    if (!empty($user_ids)) {
        $conn->begin_transaction();
        try {
            $stmt_insert = $conn->prepare("INSERT INTO Notifications (id_utilisateur_destinataire, message, type_notification) VALUES (?, ?, ?)");
            foreach ($user_ids as $user_id) {
                $stmt_insert->bind_param("iss", $user_id, $contenu_message, $type_notification);
                $stmt_insert->execute();
            }
            $conn->commit();
            $message = "Notification envoyée avec succès à " . count($user_ids) . " utilisateur(s).";
            $message_type = 'success';
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $message = "Erreur lors de l'envoi des notifications : " . $e->getMessage();
            $message_type = 'danger';
        }
    } else {
        $message = "Aucun utilisateur trouvé pour la cible sélectionnée.";
        $message_type = 'warning';
    }
}

// ACTION CLÉ : Marquer toutes les notifications de l'admin comme lues en arrivant sur la page
$conn->query("UPDATE Notifications SET est_lu = 1 WHERE id_utilisateur_destinataire = " . $_SESSION['id_utilisateur']);

// Récupérer toutes les notifications pour l'affichage
$my_notifications = $conn->query("SELECT * FROM Notifications WHERE id_utilisateur_destinataire = " . $_SESSION['id_utilisateur'] . " ORDER BY date_creation DESC LIMIT 50");
$classes = $conn->query("SELECT * FROM Classes ORDER BY nom_classe");
$options = $conn->query("SELECT * FROM Options ORDER BY nom_option");

function get_notification_icon($type) {
    switch ($type) {
        case 'PAIEMENT_RECU': return 'fa-receipt text-success';
        case 'NOUVEAU_FRAIS': return 'fa-file-invoice-dollar text-info';
        case 'DEPOT_RECU': return 'fa-check-circle text-success';
        case 'DEPOT_OUBLIE': return 'fa-exclamation-triangle text-danger';
        case 'PASSWORD_RESET': return 'fa-key text-warning';
        case 'MESSAGE_ADMIN': return 'fa-bullhorn text-primary';
        default: return 'fa-info-circle text-secondary';
    }
}
?>
<!-- Le reste de la page HTML est identique, car il était déjà correct -->
<?php if ($message): ?><div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert"><?php echo htmlspecialchars($message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card-custom h-100">
            <h5 class="card-title mb-4">Composer une Notification</h5>
            <form method="POST">
                <input type="hidden" name="envoyer_notification" value="1">
                <div class="mb-3"><label for="contenu_message" class="form-label">Message</label><textarea class="form-control" name="contenu_message" rows="3" required></textarea></div>
                <div class="mb-3"><label for="type_notification" class="form-label">Type de Message</label><select class="form-select" name="type_notification"><option value="MESSAGE_ADMIN">Message Général</option><option value="NOUVEAU_FRAIS">Alerte Nouveau Frais</option></select></div>
                <h6>Cibler</h6>
                <div class="form-check"><input class="form-check-input" type="radio" name="portee" id="portee_role" value="role" checked><label class="form-check-label" for="portee_role">Par rôle</label></div>
                <div class="form-check"><input class="form-check-input" type="radio" name="portee" id="portee_classe" value="classe"><label class="form-check-label" for="portee_classe">Par classe</label></div>
                <div class="form-check"><input class="form-check-input" type="radio" name="portee" id="portee_option" value="option"><label class="form-check-label" for="portee_option">Par classe et option</label></div>
                <div id="ciblage_role" class="mt-2"><select class="form-select" name="role_cible"><option value="eleve">Tous les Élèves</option><option value="caissier">Tous les Caissiers</option><option value="admin">Tous les Admins</option></select></div>
                <div id="ciblage_classe" class="mt-2" style="display:none;"><select class="form-select" name="id_classe_cible"><?php $classes->data_seek(0); while($c = $classes->fetch_assoc()) echo "<option value='{$c['id_classe']}'>".htmlspecialchars($c['nom_classe'])."</option>"; ?></select></div>
                <div id="ciblage_option" class="mt-2" style="display:none;"><div class="row"><div class="col-6"><select class="form-select" name="id_classe_cible_option"><?php $classes->data_seek(0); while($c = $classes->fetch_assoc()) echo "<option value='{$c['id_classe']}'>".htmlspecialchars($c['nom_classe'])."</option>"; ?></select></div><div class="col-6"><select class="form-select" name="id_option_cible"><?php $options->data_seek(0); while($o = $options->fetch_assoc()) echo "<option value='{$o['id_option']}'>".htmlspecialchars($o['nom_option'])."</option>"; ?></select></div></div></div>
                <button type="submit" class="btn btn-primary w-100 mt-3"><i class="fas fa-paper-plane me-2"></i>Envoyer</button>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card-custom h-100">
            <h5 class="card-title mb-4">Historique des notifications</h5>
            <div class="list-group list-group-flush">
                <?php if($my_notifications->num_rows > 0): while($notif = $my_notifications->fetch_assoc()): ?>
                <div class="list-group-item d-flex gap-3 py-3">
                    <i class="fas <?php echo get_notification_icon($notif['type_notification']); ?> fs-4 mt-1"></i>
                    <div class="d-flex gap-2 w-100 justify-content-between">
                        <div><p class="mb-0"><?php echo nl2br(htmlspecialchars($notif['message'])); ?></p></div>
                        <small class="opacity-50 text-nowrap"><?php echo date('d/m H:i', strtotime($notif['date_creation'])); ?></small>
                    </div>
                </div>
                <?php endwhile; else: ?><p class="text-center text-muted mt-3">Boîte de réception vide.</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php 
// Correction : Le footer doit être la dernière chose incluse, 
// et c'est lui qui appellera le composant de l'icône de notification.
require_once '../includes/footer.php'; 
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const radios = document.querySelectorAll('input[name="portee"]');
    const roleDiv = document.getElementById('ciblage_role');
    const classeDiv = document.getElementById('ciblage_classe');
    const optionDiv = document.getElementById('ciblage_option');

    function toggleCiblage() {
        const selected = document.querySelector('input[name="portee"]:checked').value;
        roleDiv.style.display = (selected === 'role') ? 'block' : 'none';
        classeDiv.style.display = (selected === 'classe') ? 'block' : 'none';
        optionDiv.style.display = (selected === 'option') ? 'block' : 'none';
    }

    radios.forEach(radio => radio.addEventListener('change', toggleCiblage));
    // Appel initial pour définir le bon état au chargement
    toggleCiblage();
});
</script>