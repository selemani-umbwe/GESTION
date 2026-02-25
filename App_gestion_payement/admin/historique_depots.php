<?php
$page_title = 'Historique des Dépôts';
require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
require_once '../db.php';

// --- RÉCUPÉRATION DES DONNÉES POUR LES FILTRES ---
$caissiers = $conn->query("SELECT id_utilisateur, nom_complet FROM Utilisateurs WHERE role = 'caissier' ORDER BY nom_complet");

// --- INITIALISATION DES FILTRES ---
$filtre_caissier = $_GET['filtre_caissier'] ?? '';
$filtre_date_debut = $_GET['filtre_date_debut'] ?? '';
$filtre_date_fin = $_GET['filtre_date_fin'] ?? '';

// --- CONSTRUCTION DE LA REQUÊTE SQL DYNAMIQUE ---
$sql = "SELECT d.date_enregistrement, d.date_du_depot, d.montant_depose, 
               uc.nom_complet as nom_caissier, 
               ua.nom_complet as nom_admin
        FROM Depots_Caissiers d
        JOIN Utilisateurs uc ON d.id_caissier = uc.id_utilisateur
        JOIN Utilisateurs ua ON d.id_admin_validateur = ua.id_utilisateur
        WHERE 1=1";

$params = [];
$types = '';

if (!empty($filtre_caissier)) {
    $sql .= " AND d.id_caissier = ?";
    $types .= 'i';
    $params[] = $filtre_caissier;
}
if (!empty($filtre_date_debut)) {
    $sql .= " AND DATE(d.date_enregistrement) >= ?";
    $types .= 's';
    $params[] = $filtre_date_debut;
}
if (!empty($filtre_date_fin)) {
    $sql .= " AND DATE(d.date_enregistrement) <= ?";
    $types .= 's';
    $params[] = $filtre_date_fin;
}

$sql .= " ORDER BY d.date_enregistrement DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result_depots = $stmt->get_result();

// --- CALCUL DU TOTAL FILTRÉ ---
$total_depose = 0;
// Il faut une seconde requête pour le total car on ne peut pas le faire facilement avec la même requête paginée/limitée
// Ici, comme on n'a pas de pagination, on peut itérer, mais la bonne pratique serait une requête COUNT/SUM
$sql_total = "SELECT SUM(d.montant_depose) as total
              FROM Depots_Caissiers d
              WHERE 1=1";
if (!empty($filtre_caissier)) $sql_total .= " AND d.id_caissier = ?";
if (!empty($filtre_date_debut)) $sql_total .= " AND DATE(d.date_enregistrement) >= ?";
if (!empty($filtre_date_fin)) $sql_total .= " AND DATE(d.date_enregistrement) <= ?";

$stmt_total = $conn->prepare($sql_total);
if (!empty($params)) {
    $stmt_total->bind_param($types, ...$params);
}
$stmt_total->execute();
$stmt_total->bind_result($total_depose);
$stmt_total->fetch();
$stmt_total->close();

?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->

<div id="print-area">
    <div class="card-custom no-print">
        <h5 class="card-title mb-4">Filtrer l'Historique</h5>
        <form method="GET" action="historique_depots.php" class="row g-3">
            <div class="col-md-4">
                <label for="filtre_caissier" class="form-label">Caissier</label>
                <select name="filtre_caissier" id="filtre_caissier" class="form-select">
                    <option value="">Tous les caissiers</option>
                    <?php while ($caissier = $caissiers->fetch_assoc()): ?>
                        <option value="<?php echo $caissier['id_utilisateur']; ?>" <?php echo ($filtre_caissier == $caissier['id_utilisateur']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($caissier['nom_complet']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filtre_date_debut" class="form-label">Du</label>
                <input type="date" name="filtre_date_debut" id="filtre_date_debut" class="form-control" value="<?php echo htmlspecialchars($filtre_date_debut); ?>">
            </div>
            <div class="col-md-3">
                <label for="filtre_date_fin" class="form-label">Au</label>
                <input type="date" name="filtre_date_fin" id="filtre_date_fin" class="form-control" value="<?php echo htmlspecialchars($filtre_date_fin); ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-2"></i>Filtrer</button>
            </div>
        </form>
    </div>

    <div class="card-custom mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Historique des Dépôts Enregistrés</h5>
            <button onclick="window.print()" class="btn btn-outline-secondary no-print"><i class="fas fa-print me-2"></i>Imprimer</button>
        </div>
        
        <div class="alert alert-info d-flex justify-content-between align-items-center">
            <strong>Total des dépôts (filtré) :</strong>
            <span class="fs-4 fw-bold"><?php echo number_format($total_depose ?? 0, 2, ',', ' '); ?> $</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Date d'Enregistrement</th>
                        <th>Caissier</th>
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
                                <td><strong><?php echo htmlspecialchars($depot['nom_caissier']); ?></strong></td>
                                <td class="fw-bold text-success"><?php echo number_format($depot['montant_depose'], 2, ',', ' '); ?> $</td>
                                <td><?php echo date("d/m/Y", strtotime($depot['date_du_depot'])); ?></td>
                                <td><?php echo htmlspecialchars($depot['nom_admin']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">Aucun dépôt trouvé pour les critères sélectionnés.</td>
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
    #print-area { position: absolute; left: 0; top: 0; width: 100%; }
    .card-custom { box-shadow: none !important; border: 1px solid #dee2e6; }
}
</style>

<!-- === FIN DU CONTENU HTML DE LA PAGE === -->
<?php 
require_once '../includes/footer.php'; 
require_once '../includes/admin_notification_icon.php';
?>