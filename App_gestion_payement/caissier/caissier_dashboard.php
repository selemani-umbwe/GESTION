<?php
$page_title = 'Tableau de Bord Caissier';
require_once 'includes/caissier_sc_header.php';
require_once 'includes/caissier_sc_sidebar.php';
require_once '../db.php';

$id_caissier = $_SESSION['id_utilisateur'];

// --- STATISTIQUES DU JOUR ---
// 1. Total encaissé aujourd'hui par ce caissier
$stmt_total = $conn->prepare("SELECT SUM(montant_paye) FROM Paiements WHERE id_caissier = ? AND DATE(date_paiement) = CURDATE()");
$stmt_total->bind_param("i", $id_caissier);
$stmt_total->execute();
$stmt_total->bind_result($total_encaisse_jour);
$stmt_total->fetch();
$stmt_total->close();

// 2. Nombre de paiements enregistrés aujourd'hui
$stmt_count = $conn->prepare("SELECT COUNT(*) FROM Paiements WHERE id_caissier = ? AND DATE(date_paiement) = CURDATE()");
$stmt_count->bind_param("i", $id_caissier);
$stmt_count->execute();
$stmt_count->bind_result($nombre_paiements_jour);
$stmt_count->fetch();
$stmt_count->close();

// --- DERNIERS ENCAISSEMENTS ---
$recents_paiements_stmt = $conn->prepare("
    SELECT p.montant_paye, p.date_paiement, u.nom_complet, f.libelle
    FROM Paiements p
    JOIN Eleves e ON p.id_eleve = e.id_eleve
    JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur
    JOIN Frais f ON p.id_frais = f.id_frais
    WHERE p.id_caissier = ?
    ORDER BY p.date_paiement DESC
    LIMIT 5
");
$recents_paiements_stmt->bind_param("i", $id_caissier);
$recents_paiements_stmt->execute();
$result_recents = $recents_paiements_stmt->get_result();
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<div class="row g-4">
    <div class="col-lg-4 col-md-6">
        <div class="card-custom bg-success text-white h-100">
            <div class="d-flex align-items-center">
                <div class="fs-1 me-3"><i class="fas fa-dollar-sign"></i></div>
                <div>
                    <h5 class="card-title mb-1">Encaissé Aujourd'hui</h5>
                    <p class="card-text fs-2 fw-bold"><?php echo number_format($total_encaisse_jour ?? 0, 2, ',', ' '); ?> $</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-6">
        <div class="card-custom bg-info text-white h-100">
            <div class="d-flex align-items-center">
                <div class="fs-1 me-3"><i class="fas fa-receipt"></i></div>
                <div>
                    <h5 class="card-title mb-1">Transactions (Jour)</h5>
                    <p class="card-text fs-2 fw-bold"><?php echo $nombre_paiements_jour ?? 0; ?></p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-12">
        <div class="card-custom h-100 d-flex flex-column justify-content-center align-items-center">
            <h5 class="card-title">Action Rapide</h5>
            <a href="enregistrer_paiement.php" class="btn btn-primary btn-lg mt-2">
                <i class="fas fa-plus-circle me-2"></i>Enregistrer un Nouveau Paiement
            </a>
        </div>
    </div>
</div>

<div class="card-custom mt-4">
    <h5 class="card-title mb-3">Mes 5 Derniers Encaissements</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Élève</th>
                    <th>Frais Payé</th>
                    <th>Montant</th>
                    <th>Date et Heure</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_recents->num_rows > 0): ?>
                    <?php while($paiement = $result_recents->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($paiement['nom_complet']); ?></strong></td>
                        <td><?php echo htmlspecialchars($paiement['libelle']); ?></td>
                        <td class="fw-bold text-success"><?php echo number_format($paiement['montant_paye'], 2, ',', ' '); ?> $</td>
                        <td><?php echo date("d/m/Y H:i", strtotime($paiement['date_paiement'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center">Aucun paiement enregistré pour le moment.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- === FIN DU CONTENU HTML DE LA PAGE === -->

<?php
// On inclut le composant de notification dédié au caissier
require_once dirname(__DIR__) . '/includes/caissier_notification_icon.php';

// On inclut le footer général
require_once '../includes/footer.php';
?>