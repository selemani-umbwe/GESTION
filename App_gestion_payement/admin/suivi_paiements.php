<?php
$page_title = 'Suivi des Paiements';
require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
require_once '../db.php';

// --- RÉCUPÉRATION DES DONNÉES POUR LES FILTRES ---
$classes = $conn->query("SELECT id_classe, nom_classe FROM Classes ORDER BY nom_classe");
$options = $conn->query("SELECT id_option, nom_option FROM Options ORDER BY nom_option");
$frais_list = $conn->query("SELECT id_frais, libelle FROM Frais ORDER BY libelle");

// --- INITIALISATION DES FILTRES ---
$filtre_frais = $_GET['filtre_frais'] ?? '';
$filtre_statut_paiement = $_GET['filtre_statut_paiement'] ?? 'tous';
$filtre_classe = $_GET['filtre_classe'] ?? '';
$filtre_option = $_GET['filtre_option'] ?? '';
$filtre_nom = $_GET['filtre_nom'] ?? '';
$filtre_date_debut = $_GET['filtre_date_debut'] ?? '';
$filtre_date_fin = $_GET['filtre_date_fin'] ?? '';

// --- LOGIQUE SQL DYNAMIQUE ---
$params = [];
$types = '';
$where_clauses = [];
$is_unpaid_search = ($filtre_statut_paiement === 'non_paye' && !empty($filtre_frais));
$fee_details = null; // Initialiser la variable

// ======================= CORRECTION APPLIQUÉE ICI =======================
// On récupère les détails du frais si un filtre de frais est actif,
// peu importe le statut (payé, non payé, tous).
// Cela rend $fee_details disponible pour tout le reste du script.
if (!empty($filtre_frais)) {
    $fee_details_stmt = $conn->prepare("SELECT id_classe_cible, id_option_cible FROM Frais WHERE id_frais = ?");
    $fee_details_stmt->bind_param("i", $filtre_frais);
    $fee_details_stmt->execute();
    $fee_details = $fee_details_stmt->get_result()->fetch_assoc();
    $fee_details_stmt->close();
}
// =======================================================================

if ($is_unpaid_search) {
    // Requête spécifique pour trouver les non-payeurs
    $sql = "SELECT e.id_eleve, e.matricule, u.nom_complet, u.email, c.nom_classe, o.nom_option, NULL as date_paiement, NULL as montant_paye
            FROM Eleves e
            JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur
            JOIN Classes c ON e.id_classe = c.id_classe
            LEFT JOIN Options o ON e.id_option = o.id_option
            WHERE NOT EXISTS (
                SELECT 1 FROM Paiements p WHERE p.id_eleve = e.id_eleve AND p.id_frais = ?
            )";
    $types .= 'i';
    $params[] = $filtre_frais;
    
    // Déterminer les élèves concernés par le frais en utilisant $fee_details qui est maintenant disponible
    if ($fee_details && $fee_details['id_classe_cible']) {
        $sql .= " AND e.id_classe = ?";
        $types .= 'i';
        $params[] = $fee_details['id_classe_cible'];
    }
    if ($fee_details && $fee_details['id_option_cible']) {
        $sql .= " AND e.id_option = ?";
        $types .= 'i';
        $params[] = $fee_details['id_option_cible'];
    }
} else {
    // Requête standard pour voir les paiements effectués
    $sql = "SELECT p.date_paiement, p.montant_paye, e.matricule, u.nom_complet, u.email, f.libelle as nom_frais, c.nom_classe, o.nom_option
            FROM Paiements p
            JOIN Eleves e ON p.id_eleve = e.id_eleve
            JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur
            JOIN Frais f ON p.id_frais = f.id_frais
            JOIN Classes c ON e.id_classe = c.id_classe
            LEFT JOIN Options o ON e.id_option = o.id_option
            WHERE 1=1";
            
    // Appliquer le filtre de statut "payé"
    if ($filtre_statut_paiement === 'paye') {
        if (!empty($filtre_frais)) {
            $where_clauses[] = "p.id_frais = ?";
            $types .= 'i';
            $params[] = $filtre_frais;
        }
    }

    if (!empty($filtre_date_debut)) {
        $where_clauses[] = "DATE(p.date_paiement) >= ?";
        $types .= 's';
        $params[] = $filtre_date_debut;
    }
    if (!empty($filtre_date_fin)) {
        $where_clauses[] = "DATE(p.date_paiement) <= ?";
        $types .= 's';
        $params[] = $filtre_date_fin;
    }
}

// Filtres communs aux deux types de recherche
if (!empty($filtre_classe)) { $where_clauses[] = "e.id_classe = ?"; $types .= 'i'; $params[] = $filtre_classe; }
if (!empty($filtre_option)) { $where_clauses[] = "e.id_option = ?"; $types .= 'i'; $params[] = $filtre_option; }
if (!empty($filtre_nom)) { $where_clauses[] = "u.nom_complet LIKE ?"; $types .= 's'; $params[] = "%" . $filtre_nom . "%"; }

if (!empty($where_clauses)) {
    $sql .= ($is_unpaid_search ? " AND " : " AND ") . implode(" AND ", $where_clauses);
}
$sql .= " ORDER BY u.nom_complet ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// --- CALCUL DES STATISTIQUES SI UN FRAIS EST SÉLECTIONNÉ ---
$stats = null;
if (!empty($filtre_frais)) {
    // 1. Payeurs et montant
    $stmt_payers = $conn->prepare("SELECT COUNT(DISTINCT id_eleve), SUM(montant_paye) FROM Paiements WHERE id_frais = ?");
    $stmt_payers->bind_param("i", $filtre_frais);
    $stmt_payers->execute();
    $stmt_payers->bind_result($nombre_payeurs, $total_paye);
    $stmt_payers->fetch();
    $stmt_payers->close();
    
    // 2. Total concerné (utilise $fee_details qui est maintenant toujours disponible)
    $sql_total = "SELECT COUNT(*) FROM Eleves";
    $params_total = [];
    $types_total = '';
    if ($fee_details && $fee_details['id_classe_cible']) {
        $sql_total .= " WHERE id_classe = ?";
        $types_total .= 'i';
        $params_total[] = $fee_details['id_classe_cible'];
    }
    if ($fee_details && $fee_details['id_option_cible']) {
        $sql_total .= (empty($params_total) ? ' WHERE' : ' AND') . " id_option = ?";
        $types_total .= 'i';
        $params_total[] = $fee_details['id_option_cible'];
    }
    $stmt_total = $conn->prepare($sql_total);
    if (!empty($params_total)) {
        $stmt_total->bind_param($types_total, ...$params_total);
    }
    $stmt_total->execute();
    $stmt_total->bind_result($total_concernes);
    $stmt_total->fetch();
    $stmt_total->close();
    
    $stats = [
        'payeurs' => $nombre_payeurs,
        'total_paye' => $total_paye ?? 0,
        'non_payeurs' => $total_concernes - $nombre_payeurs,
    ];
}
?>


<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<div id="print-area">
    <div class="card-custom no-print">
        <h5 class="card-title mb-4">Filtrer les Paiements</h5>
        <form method="GET" action="suivi_paiements.php" class="row g-3">
            <div class="col-md-4">
                <label for="filtre_frais" class="form-label">Type de Frais</label>
                <select name="filtre_frais" id="filtre_frais" class="form-select" required>
                    <option value="">-- Sélectionner un frais --</option>
                    <?php while ($frais = $frais_list->fetch_assoc()): ?>
                        <option value="<?php echo $frais['id_frais']; ?>" <?php echo ($filtre_frais == $frais['id_frais']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($frais['libelle']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="filtre_statut_paiement" class="form-label">Statut du Paiement</label>
                <select name="filtre_statut_paiement" id="filtre_statut_paiement" class="form-select" <?php echo empty($filtre_frais) ? 'disabled' : '' ?>>
                    <option value="tous" <?php echo ($filtre_statut_paiement == 'tous') ? 'selected' : ''; ?>>Tous</option>
                    <option value="paye" <?php echo ($filtre_statut_paiement == 'paye') ? 'selected' : ''; ?>>Payé</option>
                    <option value="non_paye" <?php echo ($filtre_statut_paiement == 'non_paye') ? 'selected' : ''; ?>>Non Payé</option>
                </select>
            </div>
             <div class="col-md-4">
                <label for="filtre_nom" class="form-label">Nom de l'élève</label>
                <input type="text" name="filtre_nom" id="filtre_nom" class="form-control" value="<?php echo htmlspecialchars($filtre_nom); ?>" placeholder="Rechercher un nom...">
            </div>
            <div class="col-md-3">
                <label for="filtre_classe" class="form-label">Classe</label>
                <select name="filtre_classe" id="filtre_classe" class="form-select">
                    <option value="">Toutes</option>
                    <?php while ($classe = $classes->fetch_assoc()): ?>
                        <option value="<?php echo $classe['id_classe']; ?>" <?php echo ($filtre_classe == $classe['id_classe']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($classe['nom_classe']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filtre_option" class="form-label">Option</label>
                <select name="filtre_option" id="filtre_option" class="form-select">
                    <option value="">Toutes</option>
                     <?php while ($option = $options->fetch_assoc()): ?>
                        <option value="<?php echo $option['id_option']; ?>" <?php echo ($filtre_option == $option['id_option']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($option['nom_option']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filtre_date_debut" class="form-label">Payé du</label>
                <input type="date" name="filtre_date_debut" id="filtre_date_debut" class="form-control" value="<?php echo $filtre_date_debut; ?>">
            </div>
            <div class="col-md-3">
                <label for="filtre_date_fin" class="form-label">Au</label>
                <input type="date" name="filtre_date_fin" id="filtre_date_fin" class="form-control" value="<?php echo $filtre_date_fin; ?>">
            </div>
            <div class="col-12 text-end">
                <a href="suivi_paiements.php" class="btn btn-secondary">Réinitialiser</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-2"></i>Rechercher</button>
            </div>
        </form>
    </div>

    <?php if ($stats): ?>
    <div class="row g-4 my-4">
        <div class="col-lg-4 col-md-6">
            <div class="card-custom shadow-sm">
                <div class="d-flex align-items-center">
                    <div class="fs-1 text-success me-3"><i class="fas fa-check-circle"></i></div>
                    <div>
                        <h5 class="card-title mb-1">Payeurs</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo $stats['payeurs']; ?></p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="card-custom shadow-sm">
                <div class="d-flex align-items-center">
                    <div class="fs-1 text-danger me-3"><i class="fas fa-times-circle"></i></div>
                    <div>
                        <h5 class="card-title mb-1">Non-Payeurs</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo $stats['non_payeurs']; ?></p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-12">
            <div class="card-custom shadow-sm">
                <div class="d-flex align-items-center">
                    <div class="fs-1 text-primary me-3"><i class="fas fa-dollar-sign"></i></div>
                    <div>
                        <h5 class="card-title mb-1">Total Encaissé</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo number_format($stats['total_paye'], 2, ',', ' '); ?> $</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="card-custom mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Résultats de la recherche</h5>
            <button onclick="window.print()" class="btn btn-outline-secondary no-print"><i class="fas fa-print me-2"></i>Imprimer</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Élève</th>
                        <th>Matricule</th>
                        <th>Classe</th>
                        <th>Option</th>
                        <?php if (!$is_unpaid_search): ?>
                        <th>Frais Payé</th>
                        <th>Montant</th>
                        <th>Date de Paiement</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($row['nom_complet']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['matricule']); ?></td>
                                <td><?php echo htmlspecialchars($row['nom_classe']); ?></td>
                                <td><?php echo $row['nom_option'] ? htmlspecialchars($row['nom_option']) : 'N/A'; ?></td>
                                <?php if (!$is_unpaid_search): ?>
                                <td><?php echo htmlspecialchars($row['nom_frais']); ?></td>
                                <td><?php echo number_format($row['montant_paye'], 2, ',', ' '); ?> $</td>
                                <td><?php echo date("d/m/Y H:i", strtotime($row['date_paiement'])); ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo $is_unpaid_search ? '4' : '7'; ?>" class="text-center">Aucun résultat trouvé pour les critères sélectionnés.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    .no-print {
        display: none !important;
    }
    #print-area, #print-area * {
        visibility: visible;
    }
    #print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    .card-custom {
        box-shadow: none !important;
        border: 1px solid #dee2e6;
    }
}
</style>

<!-- === FIN DU CONTENU HTML DE LA PAGE === -->

<?php 
require_once '../includes/footer.php'; 
require_once '../includes/admin_notification_icon.php';
?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filtreFrais = document.getElementById('filtre_frais');
    const filtreStatut = document.getElementById('filtre_statut_paiement');
    const dateDebut = document.getElementById('filtre_date_debut');
    const dateFin = document.getElementById('filtre_date_fin');

    // Activer/désactiver le filtre de statut si un frais est choisi
    filtreFrais.addEventListener('change', function() {
        if (this.value) {
            filtreStatut.disabled = false;
        } else {
            filtreStatut.disabled = true;
            filtreStatut.value = 'tous';
        }
    });

    // Activer/désactiver les dates en fonction du statut
    filtreStatut.addEventListener('change', function() {
        if (this.value === 'non_paye') {
            dateDebut.disabled = true;
            dateFin.disabled = true;
            dateDebut.value = '';
            dateFin.value = '';
        } else {
            dateDebut.disabled = false;
            dateFin.disabled = false;
        }
    });

    // Déclencher le changement au chargement de la page pour initialiser l'état
    filtreStatut.dispatchEvent(new Event('change'));
});
</script>