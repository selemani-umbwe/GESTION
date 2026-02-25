<?php
$page_title = 'Mes Dépôts Validés';
require_once 'includes/caissier_sc_header.php';
require_once 'includes/caissier_sc_sidebar.php';
require_once '../db.php';

$id_caissier = $_SESSION['id_utilisateur'];

// --- LOGIQUE D'AFFICHAGE ---
// Définir les dates par défaut : le mois en cours
$date_debut_defaut = date('Y-m-01');
$date_fin_defaut = date('Y-m-t');

// Utiliser les dates du filtre si elles existent, sinon les dates par défaut
$filtre_date_debut = $_GET['date_debut'] ?? $date_debut_defaut;
$filtre_date_fin = $_GET['date_fin'] ?? $date_fin_defaut;

// Requête pour récupérer les dépôts du caissier connecté pour la période sélectionnée
$stmt = $conn->prepare("
    SELECT d.date_enregistrement, d.date_du_depot, d.montant_depose, ua.nom_complet as nom_admin
    FROM Depots_Caissiers d
    JOIN Utilisateurs ua ON d.id_admin_validateur = ua.id_utilisateur
    WHERE d.id_caissier = ? AND DATE(d.date_enregistrement) BETWEEN ? AND ?
    ORDER BY d.date_enregistrement DESC
");
$stmt->bind_param("iss", $id_caissier, $filtre_date_debut, $filtre_date_fin);
$stmt->execute();
$result_depots = $stmt->get_result();

// Calculer le total pour la période sélectionnée
$total_periode = 0;
$stmt_total = $conn->prepare("SELECT SUM(montant_depose) FROM Depots_Caissiers WHERE id_caissier = ? AND DATE(date_enregistrement) BETWEEN ? AND ?");
$stmt_total->bind_param("iss", $id_caissier, $filtre_date_debut, $filtre_date_fin);
$stmt_total->execute();
$stmt_total->bind_result($total_periode);
$stmt_total->fetch();
$stmt_total->close();
$total_periode = $total_periode ?? 0;

?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<div id="print-area">
    <div class="card-custom no-print">
        <h5 class="card-title mb-4">Rechercher dans mes dépôts</h5>
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="date_debut" class="form-label">Du</label>
                <input type="date" name="date_debut" id="date_debut" class="form-control" value="<?php echo htmlspecialchars($filtre_date_debut); ?>">
            </div>
            <div class="col-md-4">
                <label for="date_fin" class="form-label">Au</label>
                <input type="date" name="date_fin" id="date_fin" class="form-control" value="<?php echo htmlspecialchars($filtre_date_fin); ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-2"></i>Rechercher</button>
            </div>
        </form>
    </div>

    <div class="card-custom mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h5 class="card-title mb-0">Relevé de Dépôts</h5>
                <p class="text-muted mb-0">Période du <?php echo date("d/m/Y", strtotime($filtre_date_debut)); ?> au <?php echo date("d/m/Y", strtotime($filtre_date_fin)); ?></p>
            </div>
            <button onclick="window.print()" class="btn btn-outline-secondary no-print"><i class="fas fa-print me-2"></i>Imprimer le relevé</button>
        </div>
        
        <div class="alert alert-info d-flex justify-content-between align-items-center">
            <strong>Total déposé sur la période :</strong>
            <span class="fs-4 fw-bold"><?php echo number_format($total_periode, 2, ',', ' '); ?> $</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Date de Validation</th>
                        <th>Montant Déposé</th>
                        <th>Pour la Journée du</th>
                        <th>Validé par (Admin)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_depots->num_rows > 0): ?>
                        <?php while($depot = $result_depots->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date("d/m/Y H:i", strtotime($depot['date_enregistrement'])); ?></td>
                                <td class="fw-bold text-success"><?php echo number_format($depot['montant_depose'], 2, ',', ' '); ?> $</td>
                                <td><?php echo date("d/m/Y", strtotime($depot['date_du_depot'])); ?></td>
                                <td><strong><?php echo htmlspecialchars($depot['nom_admin']); ?></strong></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center">Aucun dépôt validé trouvé pour cette période.</td>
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