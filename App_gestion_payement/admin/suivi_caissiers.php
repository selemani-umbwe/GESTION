<?php
$page_title = 'Suivi des Encaissements par Caissier';
require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
require_once '../db.php';

$message = '';
$message_type = '';

// --- LOGIQUE DE TRAITEMENT DES FORMULAIRES ---

// Traitement de l'enregistrement d'un dépôt
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['enregistrer_depot'])) {
    $id_caissier = $_POST['id_caissier'];
    $montant_depose = $_POST['montant_depose'];
    $date_du_depot = $_POST['date_du_depot'];
    $id_admin_validateur = $_SESSION['id_utilisateur']; // L'admin actuellement connecté

    $stmt = $conn->prepare("INSERT INTO Depots_Caissiers (id_caissier, id_admin_validateur, montant_depose, date_du_depot) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iids", $id_caissier, $id_admin_validateur, $montant_depose, $date_du_depot);
    
    if ($stmt->execute()) {
        // Optionnel : Envoyer une notification au caissier
        $notif_message = "Votre dépôt de $montant_depose $ pour la journée du " . date('d/m/Y', strtotime($date_du_depot)) . " a été confirmé.";
        $notif_stmt = $conn->prepare("INSERT INTO Notifications (id_utilisateur_destinataire, message, type_notification) VALUES (?, ?, 'DEPOT_RECU')");
        $notif_stmt->bind_param("is", $id_caissier, $notif_message);
        $notif_stmt->execute();

        $message = "Dépôt enregistré avec succès.";
        $message_type = 'success';
    } else {
        $message = "Erreur lors de l'enregistrement du dépôt : " . $stmt->error;
        $message_type = 'danger';
    }
}

// Traitement de l'envoi d'une alerte (simulation)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['envoyer_alerte'])) {
     $id_caissier = $_POST['id_caissier_alerte'];
     $montant_attendu = $_POST['montant_attendu_alerte'];
     $date_alerte = $_POST['date_alerte'];
     
     $notif_message = "ALERTE : Vous n'avez pas encore déposé vos encaissements du " . date('d/m/Y', strtotime($date_alerte)) . ". Montant attendu : $montant_attendu $.";
     $notif_stmt = $conn->prepare("INSERT INTO Notifications (id_utilisateur_destinataire, message, type_notification) VALUES (?, ?, 'DEPOT_OUBLIE')");
     $notif_stmt->bind_param("is", $id_caissier, $notif_message);
     $notif_stmt->execute();
     
     $message = "Alerte de dépôt manquant envoyée avec succès.";
     $message_type = 'info';
}


// --- RÉCUPÉRATION DES DONNÉES POUR L'AFFICHAGE ---

// Définir la date de travail (aujourd'hui par défaut, ou celle du filtre)
$date_filtre = $_GET['date_filtre'] ?? date('Y-m-d');

// 1. Récupérer tous les caissiers actifs
$caissiers = $conn->query("SELECT id_utilisateur, nom_complet FROM Utilisateurs WHERE role = 'caissier' AND est_actif = 1");

// 2. Pour chaque caissier, calculer le total encaissé et vérifier le dépôt pour la date choisie
$data_caissiers = [];
while ($caissier = $caissiers->fetch_assoc()) {
    $id_c = $caissier['id_utilisateur'];

    // Calculer le total encaissé pour la date
    $stmt_total = $conn->prepare("SELECT SUM(montant_paye) FROM Paiements WHERE id_caissier = ? AND DATE(date_paiement) = ?");
    $stmt_total->bind_param("is", $id_c, $date_filtre);
    $stmt_total->execute();
    $stmt_total->bind_result($total_encaisse);
    $stmt_total->fetch();
    $stmt_total->close();

    // Vérifier si un dépôt a été fait pour cette date
    $stmt_depot = $conn->prepare("SELECT id_depot FROM Depots_Caissiers WHERE id_caissier = ? AND date_du_depot = ?");
    $stmt_depot->bind_param("is", $id_c, $date_filtre);
    $stmt_depot->execute();
    $stmt_depot->store_result();
    $depot_effectue = $stmt_depot->num_rows > 0;
    $stmt_depot->close();

    $data_caissiers[] = [
        'id' => $id_c,
        'nom' => $caissier['nom_complet'],
        'total_encaisse' => $total_encaisse ?? 0,
        'depot_effectue' => $depot_effectue
    ];
}
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->

<?php if ($message): ?>
<div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
    <?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="card-custom no-print">
    <h5 class="card-title mb-4">Filtrer par Date</h5>
    <form method="GET" action="suivi_caissiers.php" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label for="date_filtre" class="form-label">Afficher les encaissements du</label>
            <input type="date" name="date_filtre" id="date_filtre" class="form-control" value="<?php echo htmlspecialchars($date_filtre); ?>">
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-2"></i>Afficher</button>
        </div>
    </form>
</div>

<div class="mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>État des encaissements du <?php echo date("d/m/Y", strtotime($date_filtre)); ?></h4>
    </div>
    <div class="row g-4">
        <?php if (empty($data_caissiers)): ?>
            <div class="col-12">
                <p class="text-center">Aucun caissier actif trouvé.</p>
            </div>
        <?php else: ?>
            <?php foreach ($data_caissiers as $data): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card-custom h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start">
                            <h5 class="card-title mb-1"><?php echo htmlspecialchars($data['nom']); ?></h5>
                            <?php if ($data['depot_effectue']): ?>
                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Déposé</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><i class="fas fa-exclamation-circle me-1"></i> En attente</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-center my-4 flex-grow-1">
                            <p class="mb-1 text-muted">Total Encaissé</p>
                            <p class="fs-2 fw-bold text-primary"><?php echo number_format($data['total_encaisse'], 2, ',', ' '); ?> $</p>
                        </div>
                        <div class="mt-auto">
                            <?php if ($data['depot_effectue']): ?>
                                <button class="btn btn-success w-100" disabled>Dépôt déjà enregistré</button>
                            <?php elseif ($data['total_encaisse'] > 0): ?>
                                <button class="btn btn-primary w-100 btn-enregistrer-depot"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEnregistrerDepot"
                                        data-id_caissier="<?php echo $data['id']; ?>"
                                        data-nom_caissier="<?php echo htmlspecialchars($data['nom']); ?>"
                                        data-montant_depose="<?php echo $data['total_encaisse']; ?>"
                                        data-date_du_depot="<?php echo $date_filtre; ?>">
                                    <i class="fas fa-save me-2"></i> Enregistrer le Dépôt
                                </button>
                                <form method="POST" action="suivi_caissiers.php?date_filtre=<?php echo $date_filtre; ?>" class="d-inline">
                                    <input type="hidden" name="id_caissier_alerte" value="<?php echo $data['id']; ?>">
                                    <input type="hidden" name="montant_attendu_alerte" value="<?php echo $data['total_encaisse']; ?>">
                                    <input type="hidden" name="date_alerte" value="<?php echo $date_filtre; ?>">
                                    <button type="submit" name="envoyer_alerte" class="btn btn-sm btn-outline-warning w-100 mt-2">
                                        <i class="fas fa-bell me-1"></i> Envoyer une alerte
                                    </button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-secondary w-100" disabled>Aucun encaissement</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Enregistrer Dépôt -->
<div class="modal fade" id="modalEnregistrerDepot" tabindex="-1" aria-labelledby="modalEnregistrerDepotLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="suivi_caissiers.php?date_filtre=<?php echo $date_filtre; ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEnregistrerDepotLabel">Confirmer le Dépôt</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_caissier" id="id_caissier">
                    <input type="hidden" name="date_du_depot" id="date_du_depot">

                    <p>Vous êtes sur le point d'enregistrer la réception des fonds de <strong id="nom_caissier"></strong> pour la journée du <strong id="date_depot_text"></strong>.</p>
                    
                    <div class="mb-3">
                        <label for="montant_depose" class="form-label">Montant à déposer ($)</label>
                        <input type="number" step="0.01" class="form-control" id="montant_depose" name="montant_depose" readonly>
                    </div>
                     <p class="form-text">Ce montant est calculé automatiquement à partir des encaissements enregistrés.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="enregistrer_depot" class="btn btn-primary">Confirmer et Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- === FIN DU CONTENU HTML DE LA PAGE === -->
<?php 
require_once '../includes/footer.php'; 
require_once '../includes/admin_notification_icon.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEnregistrerDepot = document.getElementById('modalEnregistrerDepot');
    modalEnregistrerDepot.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        
        const idCaissier = button.dataset.id_caissier;
        const nomCaissier = button.dataset.nom_caissier;
        const montantDepose = button.dataset.montant_depose;
        const dateDuDepot = button.dataset.date_du_depot;
        
        const modal = this;
        modal.querySelector('#id_caissier').value = idCaissier;
        modal.querySelector('#nom_caissier').textContent = nomCaissier;
        modal.querySelector('#montant_depose').value = montantDepose;
        modal.querySelector('#date_du_depot').value = dateDuDepot;

        const dateObj = new Date(dateDuDepot + 'T00:00:00'); // Pour éviter les pbs de fuseau horaire
        modal.querySelector('#date_depot_text').textContent = dateObj.toLocaleDateString('fr-FR');
    });
});
</script>