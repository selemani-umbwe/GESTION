<?php
$page_title = 'Mes Frais Scolaires';
require_once 'includes/eleve_header.php';
require_once 'includes/eleve_sidebar.php';
require_once '../db.php';

// Récupérer les informations de l'élève depuis la session
$id_eleve = $_SESSION['id_eleve'];
$id_classe = $_SESSION['id_classe'];
$id_option = $_SESSION['id_option'];

// --- LOGIQUE D'AFFICHAGE ---
$filtre_statut = $_GET['statut'] ?? 'tous'; // 'tous', 'paye', 'attente'

// Requête de base pour récupérer tous les frais applicables à l'élève,
// avec les informations de paiement si elles existent.
$sql = "
    SELECT 
        f.libelle, f.montant, f.date_echeance,
        p.id_paiement, p.date_paiement, p.montant_paye
    FROM Frais f
    LEFT JOIN Paiements p ON f.id_frais = p.id_frais AND p.id_eleve = ?
    WHERE 
        (f.id_classe_cible IS NULL AND f.id_option_cible IS NULL) -- Pour tout le monde
        OR (f.id_classe_cible = ? AND f.id_option_cible IS NULL) -- Pour sa classe
        OR (f.id_classe_cible = ? AND f.id_option_cible = ?)     -- Pour son option
";

// Appliquer le filtre de statut
if ($filtre_statut === 'paye') {
    $sql .= " AND p.id_paiement IS NOT NULL";
} elseif ($filtre_statut === 'attente') {
    $sql .= " AND p.id_paiement IS NULL";
}

$sql .= " ORDER BY f.date_echeance DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $id_eleve, $id_classe, $id_classe, $id_option);
$stmt->execute();
$result_frais = $stmt->get_result();

// --- CALCUL DES TOTAUX POUR LE RÉSUMÉ ---
// Total Dû (somme de tous les frais applicables)
$stmt_total_du = $conn->prepare("SELECT SUM(f.montant) FROM Frais f WHERE (f.id_classe_cible IS NULL AND f.id_option_cible IS NULL) OR (f.id_classe_cible = ? AND f.id_option_cible IS NULL) OR (f.id_classe_cible = ? AND f.id_option_cible = ?)");
$stmt_total_du->bind_param("iii", $id_classe, $id_classe, $id_option);
$stmt_total_du->execute();
$stmt_total_du->bind_result($total_du);
$stmt_total_du->fetch();
$stmt_total_du->close();
$total_du = $total_du ?? 0;

// Total Déjà Payé
$stmt_total_paye = $conn->prepare("SELECT SUM(montant_paye) FROM Paiements WHERE id_eleve = ?");
$stmt_total_paye->bind_param("i", $id_eleve);
$stmt_total_paye->execute();
$stmt_total_paye->bind_result($total_paye);
$stmt_total_paye->fetch();
$stmt_total_paye->close();
$total_paye = $total_paye ?? 0;

// Solde Restant
$solde_restant = $total_du - $total_paye;

?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<!-- Résumé Financier -->
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card-custom">
            <h6 class="text-muted">Total Dû</h6>
            <p class="fs-4 fw-bold"><?php echo number_format($total_du, 2, ',', ' '); ?> $</p>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-custom">
            <h6 class="text-muted">Total Payé</h6>
            <p class="fs-4 fw-bold text-success"><?php echo number_format($total_paye, 2, ',', ' '); ?> $</p>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-custom">
            <h6 class="text-muted">Solde Restant</h6>
            <p class="fs-4 fw-bold text-danger"><?php echo number_format($solde_restant, 2, ',', ' '); ?> $</p>
        </div>
    </div>
</div>


<div class="card-custom">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="card-title">Détail de mes Frais</h5>
        <!-- Filtres -->
        <div class="btn-group" role="group">
            <a href="mes_frais.php?statut=tous" class="btn <?php echo ($filtre_statut === 'tous') ? 'btn-primary' : 'btn-outline-primary'; ?>">Tous</a>
            <a href="mes_frais.php?statut=attente" class="btn <?php echo ($filtre_statut === 'attente') ? 'btn-primary' : 'btn-outline-primary'; ?>">En attente</a>
            <a href="mes_frais.php?statut=paye" class="btn <?php echo ($filtre_statut === 'paye') ? 'btn-primary' : 'btn-outline-primary'; ?>">Payés</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Libellé du Frais</th>
                    <th class="text-center">Statut</th>
                    <th>Date d'Échéance</th>
                    <th class="text-end">Montant</th>
                    <th class="text-end">Date de Paiement</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_frais->num_rows > 0): ?>
                    <?php while($frais = $result_frais->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($frais['libelle']); ?></strong></td>
                            <td class="text-center">
                                <?php if ($frais['id_paiement'] !== null): ?>
                                    <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Payé</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><i class="fas fa-hourglass-half me-1"></i> En attente</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $frais['date_echeance'] ? date("d/m/Y", strtotime($frais['date_echeance'])) : 'N/A'; ?></td>
                            <td class="text-end fw-bold"><?php echo number_format($frais['montant'], 2, ',', ' '); ?> $</td>
                            <td class="text-end">
                                <?php echo $frais['date_paiement'] ? date("d/m/Y", strtotime($frais['date_paiement'])) : '-'; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">
                            <?php 
                                if ($filtre_statut === 'attente') echo "Vous n'avez aucun frais en attente. Félicitations !";
                                elseif ($filtre_statut === 'paye') echo "Vous n'avez encore payé aucun frais.";
                                else echo "Aucun frais n'a été défini pour votre classe pour le moment.";
                            ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- === FIN DU CONTENU HTML DE LA PAGE === -->

<?php
require_once dirname(__DIR__) . '/includes/eleve_notification_icon.php';
require_once '../includes/footer.php';
?>