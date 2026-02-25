<?php
$page_title = 'Historique de mes Paiements';
require_once 'includes/eleve_header.php';
require_once 'includes/eleve_sidebar.php';
require_once '../db.php';

$id_eleve = $_SESSION['id_eleve'];

// --- LOGIQUE D'AFFICHAGE ET FILTRAGE ---
$filtre_date_debut = $_GET['date_debut'] ?? '';
$filtre_date_fin = $_GET['date_fin'] ?? '';

// Requête de base pour récupérer les paiements de l'élève connecté
// **MODIFICATION** : On s'assure de récupérer p.id_paiement
$sql = "
    SELECT 
        p.id_paiement, 
        p.date_paiement, 
        p.montant_paye, 
        p.reference_recu,
        f.libelle as nom_frais,
        u_caissier.nom_complet as nom_caissier
    FROM Paiements p
    JOIN Frais f ON p.id_frais = f.id_frais
    JOIN Utilisateurs u_caissier ON p.id_caissier = u_caissier.id_utilisateur
    WHERE p.id_eleve = ?
";

$params = [$id_eleve];
$types = 'i';

// Appliquer les filtres de date
if (!empty($filtre_date_debut)) {
    $sql .= " AND DATE(p.date_paiement) >= ?";
    $types .= 's';
    $params[] = $filtre_date_debut;
}
if (!empty($filtre_date_fin)) {
    $sql .= " AND DATE(p.date_paiement) <= ?";
    $types .= 's';
    $params[] = $filtre_date_fin;
}

$sql .= " ORDER BY p.date_paiement DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result_paiements = $stmt->get_result();

// --- CALCUL DU TOTAL FILTRÉ ---
$total_filtre = 0;
$sql_total = "SELECT SUM(p.montant_paye) FROM Paiements p WHERE p.id_eleve = ?";
$params_total = [$id_eleve];
$types_total = 'i';
if (!empty($filtre_date_debut)) {
    $sql_total .= " AND DATE(p.date_paiement) >= ?";
    $types_total .= 's';
    $params_total[] = $filtre_date_debut;
}
if (!empty($filtre_date_fin)) {
    $sql_total .= " AND DATE(p.date_paiement) <= ?";
    $types_total .= 's';
    $params_total[] = $filtre_date_fin;
}
$stmt_total = $conn->prepare($sql_total);
$stmt_total->bind_param($types_total, ...$params_total);
$stmt_total->execute();
$stmt_total->bind_result($total_filtre);
$stmt_total->fetch();
$stmt_total->close();
$total_filtre = $total_filtre ?? 0;
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<div id="print-area">
    <div class="card-custom no-print">
        <h5 class="card-title mb-4">Rechercher dans mon historique</h5>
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
                <h5 class="card-title mb-0">Relevé de Paiements</h5>
                <?php if($filtre_date_debut && $filtre_date_fin): ?>
                <p class="text-muted mb-0">Période du <?php echo date("d/m/Y", strtotime($filtre_date_debut)); ?> au <?php echo date("d/m/Y", strtotime($filtre_date_fin)); ?></p>
                <?php endif; ?>
            </div>
            <button onclick="window.print()" class="btn btn-outline-secondary no-print"><i class="fas fa-print me-2"></i>Imprimer le relevé</button>
        </div>
        
        <div class="alert alert-info d-flex justify-content-between align-items-center">
            <strong>Total payé sur la période sélectionnée :</strong>
            <span class="fs-4 fw-bold"><?php echo number_format($total_filtre, 2, ',', ' '); ?> $</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Date du Paiement</th>
                        <th>Référence Reçu</th>
                        <th>Frais Concerné</th>
                        <th>Enregistré par</th>
                        <th class="text-end">Montant Payé</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_paiements->num_rows > 0): ?>
                        <?php while($paiement = $result_paiements->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date("d/m/Y H:i", strtotime($paiement['date_paiement'])); ?></td>
                                <td>
                                    <!-- **MODIFICATION CLÉ** : La référence est maintenant un lien vers le reçu imprimable -->
                                    <a href="imprimer_recu.php?id=<?php echo $paiement['id_paiement']; ?>" target="_blank" title="Imprimer le reçu (Ouvrir dans un nouvel onglet)">
                                        <samp><?php echo htmlspecialchars($paiement['reference_recu']); ?></samp> <i class="fas fa-print fa-xs text-muted ms-1"></i>
                                    </a>
                                </td>
                                <td><strong><?php echo htmlspecialchars($paiement['nom_frais']); ?></strong></td>
                                <td><?php echo htmlspecialchars($paiement['nom_caissier']); ?></td>
                                <td class="text-end fw-bold text-success"><?php echo number_format($paiement['montant_paye'], 2, ',', ' '); ?> $</td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">Aucun paiement trouvé pour cette période.</td>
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
    a { text-decoration: none !important; color: black !important; }
    .alert { border: 1px solid #ccc; }
    .table a i { display: none; } /* Cacher l'icône d'imprimante sur le relevé imprimé */
}
</style>

<!-- === FIN DU CONTENU HTML DE LA PAGE === -->

<?php
require_once dirname(__DIR__) . '/includes/eleve_notification_icon.php';
require_once '../includes/footer.php';
?>