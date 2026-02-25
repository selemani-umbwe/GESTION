<?php
$page_title = 'Détails de l\'Élève';
require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
require_once '../db.php';

// --- SÉCURITÉ ET VALIDATION DE L'INPUT ---
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    echo "<div class='alert alert-danger'>ID d'utilisateur non spécifié ou invalide.</div>";
    require_once '../includes/footer.php';
    exit;
}
$id_utilisateur = $_GET['id'];

// --- RÉCUPÉRATION DES DONNÉES DE L'ÉLÈVE ---
// 1. Informations d'identification
$stmt_info = $conn->prepare("
    SELECT u.nom_complet, e.id_eleve, e.matricule, c.id_classe, c.nom_classe, o.id_option, o.nom_option
    FROM Utilisateurs u
    JOIN Eleves e ON u.id_utilisateur = e.id_utilisateur
    JOIN Classes c ON e.id_classe = c.id_classe
    LEFT JOIN Options o ON e.id_option = o.id_option
    WHERE u.id_utilisateur = ? AND u.role = 'eleve'
");
$stmt_info->bind_param("i", $id_utilisateur);
$stmt_info->execute();
$student_info = $stmt_info->get_result()->fetch_assoc();

if (!$student_info) {
    echo "<div class='alert alert-danger'>Aucun élève trouvé pour cet ID.</div>";
    require_once '../includes/footer.php';
    exit;
}

// 2. Données financières (tous les frais applicables et leurs paiements)
$id_eleve = $student_info['id_eleve'];
$id_classe = $student_info['id_classe'];
$id_option = $student_info['id_option'];

$stmt_frais = $conn->prepare("
    SELECT f.libelle, f.montant, f.date_echeance, p.id_paiement, p.date_paiement, p.montant_paye
    FROM Frais f
    LEFT JOIN Paiements p ON f.id_frais = p.id_frais AND p.id_eleve = ?
    WHERE 
        (f.id_classe_cible IS NULL AND f.id_option_cible IS NULL)
        OR (f.id_classe_cible = ? AND f.id_option_cible IS NULL)
        OR (f.id_classe_cible = ? AND f.id_option_cible = ?)
    ORDER BY f.date_echeance DESC
");
$stmt_frais->bind_param("iiii", $id_eleve, $id_classe, $id_classe, $id_option);
$stmt_frais->execute();
$result_frais = $stmt_frais->get_result();

// 3. Calcul des totaux en bouclant sur les résultats
$total_du = 0;
$total_paye = 0;
$frais_details = [];
while ($frais = $result_frais->fetch_assoc()) {
    $total_du += $frais['montant'];
    $total_paye += $frais['montant_paye'] ?? 0;
    $frais_details[] = $frais;
}
$solde_restant = $total_du - $total_paye;
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<a href="gestion_utilisateurs.php" class="btn btn-secondary mb-3"><i class="fas fa-arrow-left me-2"></i>Retour à la liste des utilisateurs</a>

<div class="card-custom">
    <!-- Section d'en-tête -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-0">Profil Financier de <?php echo htmlspecialchars($student_info['nom_complet']); ?></h4>
            <span class="text-muted">Matricule : <?php echo htmlspecialchars($student_info['matricule']); ?> | </span>
            <span class="text-muted">Classe : <?php echo htmlspecialchars($student_info['nom_classe']); ?> <?php echo $student_info['nom_option'] ? ' - ' . htmlspecialchars($student_info['nom_option']) : ''; ?></span>
        </div>
    </div>
    
    <!-- Section résumé financier -->
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card-custom shadow-sm"><h6 class="text-muted">Total Dû</h6><p class="fs-4 fw-bold"><?php echo number_format($total_du, 2, ',', ' '); ?> $</p></div></div>
        <div class="col-md-4"><div class="card-custom shadow-sm"><h6 class="text-muted">Total Payé</h6><p class="fs-4 fw-bold text-success"><?php echo number_format($total_paye, 2, ',', ' '); ?> $</p></div></div>
        <div class="col-md-4"><div class="card-custom shadow-sm"><h6 class="text-muted">Solde Restant</h6><p class="fs-4 fw-bold text-danger"><?php echo number_format($solde_restant, 2, ',', ' '); ?> $</p></div></div>
    </div>

    <!-- Section tableau détaillé -->
    <h5 class="mt-4">Détail des Frais</h5>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Libellé du Frais</th>
                    <th class="text-center">Statut</th>
                    <th class="text-end">Montant Dû</th>
                    <th class="text-end">Montant Payé</th>
                    <th class="text-center">Date de Paiement</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($frais_details)): ?>
                    <tr><td colspan="5" class="text-center">Aucun frais n'est actuellement assigné à cet élève.</td></tr>
                <?php else: ?>
                    <?php foreach ($frais_details as $frais): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($frais['libelle']); ?></strong></td>
                        <td class="text-center">
                            <?php if ($frais['id_paiement'] !== null): ?>
                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Payé</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark"><i class="fas fa-hourglass-half me-1"></i>En attente</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><?php echo number_format($frais['montant'], 2, ',', ' '); ?> $</td>
                        <td class="text-end fw-bold text-success">
                            <?php echo $frais['montant_paye'] ? number_format($frais['montant_paye'], 2, ',', ' ') . ' $' : '-'; ?>
                        </td>
                        <td class="text-center">
                            <?php echo $frais['date_paiement'] ? date("d/m/Y H:i", strtotime($frais['date_paiement'])) : '-'; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- === FIN DU CONTENU HTML DE LA PAGE === -->
<?php
require_once dirname(__DIR__) . '/includes/admin_notification_icon.php';
require_once '../includes/footer.php';
?>