<?php
$page_title = 'Mon Tableau de Bord';
require_once 'includes/eleve_header.php';
require_once 'includes/eleve_sidebar.php';
require_once '../db.php';

// --- RÉCUPÉRATION DES DONNÉES FINANCIÈRES ---
$id_eleve = $_SESSION['id_eleve'];
$id_classe = $_SESSION['id_classe'];
$id_option = $_SESSION['id_option'];

// 1. Total payé par l'élève
$stmt_total_paye = $conn->prepare("SELECT SUM(montant_paye) FROM Paiements WHERE id_eleve = ?");
$stmt_total_paye->bind_param("i", $id_eleve);
$stmt_total_paye->execute();
$stmt_total_paye->bind_result($total_paye);
$stmt_total_paye->fetch();
$stmt_total_paye->close();
$total_paye = $total_paye ?? 0;

// 2. Frais applicables à l'élève (payés ou non)
$stmt_frais_applicables = $conn->prepare("
    SELECT f.id_frais, f.libelle, f.montant, p.id_paiement
    FROM Frais f
    LEFT JOIN Paiements p ON f.id_frais = p.id_frais AND p.id_eleve = ?
    WHERE 
        (f.id_classe_cible IS NULL AND f.id_option_cible IS NULL)
        OR (f.id_classe_cible = ? AND f.id_option_cible IS NULL)
        OR (f.id_classe_cible = ? AND f.id_option_cible = ?)
");
$stmt_frais_applicables->bind_param("iiii", $id_eleve, $id_classe, $id_classe, $id_option);
$stmt_frais_applicables->execute();
$result_frais = $stmt_frais_applicables->get_result();

$frais_en_attente = [];
$frais_payes_count = 0;
$total_a_payer = 0;

while ($frais = $result_frais->fetch_assoc()) {
    $total_a_payer += $frais['montant'];
    if ($frais['id_paiement'] === null) {
        $frais_en_attente[] = $frais;
    } else {
        $frais_payes_count++;
    }
}
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<h4 class="mb-4">Bonjour, <?php echo htmlspecialchars(explode(' ', $_SESSION['nom_complet'])[0]); ?> !</h4>
<div class="row g-4">
    <div class="col-lg-4 col-md-6">
        <div class="card-custom bg-success text-white h-100">
            <div class="d-flex align-items-center">
                <div class="fs-1 me-3"><i class="fas fa-dollar-sign"></i></div>
                <div>
                    <h5 class="card-title mb-1">Total Payé</h5>
                    <p class="card-text fs-2 fw-bold"><?php echo number_format($total_paye, 2, ',', ' '); ?> $</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-6">
        <div class="card-custom bg-warning text-dark h-100">
            <div class="d-flex align-items-center">
                <div class="fs-1 me-3"><i class="fas fa-exclamation-circle"></i></div>
                <div>
                    <h5 class="card-title mb-1">Frais en Attente</h5>
                    <p class="card-text fs-2 fw-bold"><?php echo count($frais_en_attente); ?></p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-12">
        <div class="card-custom h-100">
            <div class="d-flex align-items-center">
                <div class="fs-1 text-primary me-3"><i class="fas fa-check-circle"></i></div>
                <div>
                    <h5 class="card-title mb-1">Frais Acquittés</h5>
                    <p class="card-text fs-2 fw-bold"><?php echo $frais_payes_count; ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card-custom mt-4">
    <h5 class="card-title mb-3">Mes Frais en Attente de Paiement</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr><th>Libellé du Frais</th><th class="text-end">Montant à Payer</th></tr>
            </thead>
            <tbody>
                <?php if (!empty($frais_en_attente)): ?>
                    <?php foreach ($frais_en_attente as $frais): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($frais['libelle']); ?></strong></td>
                        <td class="text-end fw-bold text-danger"><?php echo number_format($frais['montant'], 2, ',', ' '); ?> $</td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="2" class="text-center text-success">Félicitations, vous êtes en ordre de paiement !</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- === FIN DU CONTENU HTML DE LA PAGE === -->

<?php
// On inclut le composant de notification dédié à l'élève
require_once dirname(__DIR__) . '/includes/eleve_notification_icon.php';
require_once '../includes/footer.php';
?>