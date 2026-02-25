<?php
$page_title = 'Mes Encaissements';
require_once 'includes/caissier_sc_header.php';
require_once 'includes/caissier_sc_sidebar.php';
require_once '../db.php';

$id_caissier = $_SESSION['id_utilisateur'];

// --- LOGIQUE D'AFFICHAGE ---
// Définir la date de travail (aujourd'hui par défaut, ou celle du filtre)
$date_filtre = $_GET['date_filtre'] ?? date('Y-m-d');

// Requête pour récupérer les paiements du caissier connecté pour la date sélectionnée
$stmt = $conn->prepare("
    SELECT p.montant_paye, p.date_paiement, p.reference_recu, u.nom_complet as nom_eleve, f.libelle as nom_frais
    FROM Paiements p
    JOIN Eleves e ON p.id_eleve = e.id_eleve
    JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur
    JOIN Frais f ON p.id_frais = f.id_frais
    WHERE p.id_caissier = ? AND DATE(p.date_paiement) = ?
    ORDER BY p.date_paiement DESC
");
$stmt->bind_param("is", $id_caissier, $date_filtre);
$stmt->execute();
$result_paiements = $stmt->get_result();

// Calculer le total pour la journée sélectionnée
$total_jour = 0;
// Il est plus efficace de faire une requête SUM dédiée plutôt que de boucler en PHP
$stmt_total = $conn->prepare("SELECT SUM(montant_paye) FROM Paiements WHERE id_caissier = ? AND DATE(date_paiement) = ?");
$stmt_total->bind_param("is", $id_caissier, $date_filtre);
$stmt_total->execute();
$stmt_total->bind_result($total_jour);
$stmt_total->fetch();
$stmt_total->close();
$total_jour = $total_jour ?? 0; // S'assurer que ce n'est pas null si aucun paiement

?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<div id="print-area">
    <div class="card-custom no-print">
        <h5 class="card-title mb-4">Consulter mes encaissements</h5>
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="date_filtre" class="form-label">Afficher les transactions du</label>
                <input type="date" name="date_filtre" id="date_filtre" class="form-control" value="<?php echo htmlspecialchars($date_filtre); ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-2"></i>Afficher</button>
            </div>
        </form>
    </div>

    <div class="card-custom mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h5 class="card-title mb-0">Rapport du <?php echo date("d/m/Y", strtotime($date_filtre)); ?></h5>
                <p class="text-muted mb-0">Caissier : <?php echo htmlspecialchars($_SESSION['nom_complet']); ?></p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-secondary no-print"><i class="fas fa-print me-2"></i>Imprimer le rapport</button>
        </div>
        
        <div class="alert alert-success d-flex justify-content-between align-items-center">
            <strong>Total Encaissé pour cette journée :</strong>
            <span class="fs-4 fw-bold"><?php echo number_format($total_jour, 2, ',', ' '); ?> $</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Heure</th>
                        <th>Référence Reçu</th>
                        <th>Élève</th>
                        <th>Frais Payé</th>
                        <th class="text-end">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_paiements->num_rows > 0): ?>
                        <?php while($paiement = $result_paiements->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date("H:i:s", strtotime($paiement['date_paiement'])); ?></td>
                                <td><samp><?php echo htmlspecialchars($paiement['reference_recu']); ?></samp></td>
                                <td><strong><?php echo htmlspecialchars($paiement['nom_eleve']); ?></strong></td>
                                <td><?php echo htmlspecialchars($paiement['nom_frais']); ?></td>
                                <td class="text-end fw-bold"><?php echo number_format($paiement['montant_paye'], 2, ',', ' '); ?> $</td>
                                <!--
                                    // LOGIQUE POUR MODIFICATION DANS LES 5 MIN
                                    $time_diff = time() - strtotime($paiement['date_paiement']);
                                    if ($time_diff < 300) { // 300 secondes = 5 minutes
                                        echo '<td class="no-print"><button class="btn btn-sm btn-warning">Modifier</button></td>';
                                    } else {
                                        echo '<td></td>';
                                    }
                                -->
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">Aucun encaissement enregistré pour cette date.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
@media print {
    body * { visibility: hidden; }
    .no-print { display: none !important; }
    #print-area, #print-area * { visibility: visible; }
    #print-area { position: absolute; left: 0; top: 0; width: 100%; padding: 20px; }
    .card-custom { box-shadow: none !important; border: 1px solid #dee2e6; }
    a { text-decoration: none; color: black; }
    .alert { border: 1px solid #ccc; }
}
</style>

<!-- === FIN DU CONTENU HTML DE LA PAGE === -->

<?php
require_once dirname(__DIR__) . '/includes/caissier_notification_icon.php';
require_once '../includes/footer.php';
?>