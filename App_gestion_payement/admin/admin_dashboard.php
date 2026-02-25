<?php
$page_title = 'Tableau de Bord';
require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
require_once '../db.php';

$message = '';
$message_type = '';

// --- LOGIQUE D'AJOUT D'ÉLÈVE (depuis le modal) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sauvegarder_eleve'])) {
    // (Cette logique est identique à celle de gestion_eleves.php pour la cohérence)
    $nom_complet = trim($_POST['nom_complet']);
    $email = trim($_POST['email']);
    $matricule = trim($_POST['matricule']);
    $id_classe = $_POST['id_classe'];
    $id_option = !empty($_POST['id_option']) ? $_POST['id_option'] : null;
    $password = "123456";
    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    $role = 'eleve';

    $conn->begin_transaction();
    try {
        $stmt1 = $conn->prepare("INSERT INTO Utilisateurs (nom_utilisateur, mot_de_passe, role, nom_complet, email) VALUES (?, ?, ?, ?, ?)");
        $stmt1->bind_param("sssss", $email, $password_hash, $role, $nom_complet, $email);
        $stmt1->execute();
        $id_utilisateur = $conn->insert_id;
        $stmt2 = $conn->prepare("INSERT INTO Eleves (matricule, id_utilisateur, id_classe, id_option) VALUES (?, ?, ?, ?)");
        $stmt2->bind_param("siii", $matricule, $id_utilisateur, $id_classe, $id_option);
        $stmt2->execute();
        $conn->commit();
        $message = "Élève ajouté avec succès ! Mot de passe par défaut : $password";
        $message_type = 'success';
    } catch (mysqli_sql_exception $exception) {
        $conn->rollback();
        $message = ($conn->errno == 1062) ? "Erreur : Le matricule ou l'email existe déjà." : "Erreur lors de l'ajout.";
        $message_type = 'danger';
    }
}

// --- LOGIQUE POUR LES STATISTIQUES ---
// 1. Total des élèves
$total_eleves = $conn->query("SELECT COUNT(*) as total FROM Eleves")->fetch_assoc()['total'];

// 2. Nombre d'élèves par classe
$stats_par_classe_result = $conn->query("
    SELECT c.nom_classe, COUNT(e.id_eleve) as nombre_eleves 
    FROM Classes c
    LEFT JOIN Eleves e ON c.id_classe = e.id_classe
    GROUP BY c.id_classe
    ORDER BY c.nom_classe
");

// --- LOGIQUE POUR L'AFFICHAGE DE LA LISTE D'ÉLÈVES ---
$liste_eleves = [];
$classe_selectionnee_nom = '';
$filtre_classe_id = $_GET['filtre_classe'] ?? null;

if ($filtre_classe_id) {
    $stmt = $conn->prepare("
        SELECT u.nom_complet, e.matricule, c.nom_classe, o.nom_option 
        FROM Eleves e
        JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur
        JOIN Classes c ON e.id_classe = c.id_classe
        LEFT JOIN Options o ON e.id_option = o.id_option
        WHERE e.id_classe = ?
        ORDER BY u.nom_complet
    ");
    $stmt->bind_param("i", $filtre_classe_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $liste_eleves[] = $row;
    }
    if (!empty($liste_eleves)) {
        $classe_selectionnee_nom = $liste_eleves[0]['nom_classe'];
    } else {
        // Si la classe est vide, on récupère quand même son nom
        $stmt_nom = $conn->prepare("SELECT nom_classe FROM Classes WHERE id_classe = ?");
        $stmt_nom->bind_param("i", $filtre_classe_id);
        $stmt_nom->execute();
        $classe_selectionnee_nom = $stmt_nom->get_result()->fetch_assoc()['nom_classe'];
    }
}

// Récupérer la liste des classes et options pour les modales/filtres
$classes_data = $conn->query("SELECT * FROM Classes ORDER BY nom_classe");
$options_data = $conn->query("SELECT * FROM Options ORDER BY nom_option");
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->

<?php if ($message): ?>
<div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<!-- Section Statistiques -->
<h4 class="mb-4">Statistiques des Élèves</h4>
<div class="row g-4">
    <div class="col-lg-3 col-md-6">
        <div class="card-custom bg-primary text-white h-100">
            <div class="d-flex align-items-center">
                <div class="fs-1 me-3"><i class="fas fa-users"></i></div>
                <div>
                    <h5 class="card-title mb-1">Total Élèves</h5>
                    <p class="card-text fs-2 fw-bold"><?php echo $total_eleves; ?></p>
                </div>
            </div>
        </div>
    </div>
    <?php while ($stat = $stats_par_classe_result->fetch_assoc()): ?>
    <div class="col-lg-3 col-md-6">
        <div class="card-custom h-100">
            <div class="d-flex align-items-center">
                <div class="fs-2 text-info me-3"><i class="fas fa-chalkboard-teacher"></i></div>
                <div>
                    <h6 class="card-title mb-1">Classe de <?php echo htmlspecialchars($stat['nom_classe']); ?></h6>
                    <p class="card-text fs-4 fw-bold"><?php echo $stat['nombre_eleves']; ?> élèves</p>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<!-- Section Gestion des listes -->
<div class="card-custom mt-5" id="print-area">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h5 class="card-title mb-0">Listes des Élèves par Classe</h5>
        <div>
            <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalImporter"><i class="fas fa-file-excel me-2"></i>Importer via Excel</button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalEleve"><i class="fas fa-plus me-2"></i>Ajouter un Élève</button>
        </div>
    </div>

    <!-- Filtre par classe -->
    <form method="GET" action="admin_dashboard.php" class="row g-3 mb-4 align-items-end no-print">
        <div class="col-md-5">
            <label for="filtre_classe" class="form-label">Sélectionner une classe pour afficher la liste</label>
            <select name="filtre_classe" id="filtre_classe" class="form-select">
                <option value="">-- Choisir une classe --</option>
                <?php $classes_data->data_seek(0); while ($classe = $classes_data->fetch_assoc()): ?>
                    <option value="<?php echo $classe['id_classe']; ?>" <?php if ($filtre_classe_id == $classe['id_classe']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($classe['nom_classe']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-info w-100"><i class="fas fa-eye me-2"></i>Afficher la liste</button>
        </div>
    </form>
    
    <!-- Zone d'affichage de la liste -->
    <?php if ($filtre_classe_id): ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="text-primary">Liste des élèves de la classe de <?php echo htmlspecialchars($classe_selectionnee_nom); ?></h5>
            <button onclick="window.print()" class="btn btn-secondary no-print"><i class="fas fa-print me-2"></i>Imprimer la liste</button>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-light">
                    <tr><th>#</th><th>Matricule</th><th>Nom Complet</th><th>Option</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($liste_eleves)): ?>
                        <tr><td colspan="4" class="text-center">Cette classe est vide.</td></tr>
                    <?php else: ?>
                        <?php foreach ($liste_eleves as $index => $eleve): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><strong><?php echo htmlspecialchars($eleve['matricule']); ?></strong></td>
                            <td><?php echo htmlspecialchars($eleve['nom_complet']); ?></td>
                            <td><?php echo $eleve['nom_option'] ? htmlspecialchars($eleve['nom_option']) : 'N/A'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-light text-center">Sélectionnez une classe ci-dessus pour afficher la liste des élèves.</div>
    <?php endif; ?>
</div>

<!-- Modal Ajout Élève (identique à gestion_eleves.php) -->
<div class="modal fade" id="modalEleve" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="admin_dashboard.php">
                <div class="modal-header"><h5 class="modal-title">Ajouter un Élève</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="sauvegarder_eleve" value="1">
                    <div class="mb-3"><label for="nom_complet" class="form-label">Nom Complet</label><input type="text" class="form-control" name="nom_complet" required></div>
                    <div class="row"><div class="col-md-6 mb-3"><label for="email" class="form-label">Email</label><input type="email" class="form-control" name="email" required></div><div class="col-md-6 mb-3"><label for="matricule" class="form-label">Matricule</label><input type="text" class="form-control" name="matricule" required></div></div>
                    <div class="row"><div class="col-md-6 mb-3"><label for="id_classe" class="form-label">Classe</label><select class="form-select" id="id_classe_modal" name="id_classe" required><option value="">Choisir...</option><?php $classes_data->data_seek(0); foreach ($classes_data as $classe) : ?><option value="<?php echo $classe['id_classe']; ?>" data-a_options="<?php echo $classe['a_options'] ? 'true' : 'false'; ?>"><?php echo htmlspecialchars($classe['nom_classe']); ?></option><?php endforeach; ?></select></div><div class="col-md-6 mb-3" id="option_wrapper_modal" style="display:none;"><label for="id_option" class="form-label">Option</label><select class="form-select" id="id_option_modal" name="id_option"><option value="">Choisir...</option><?php $options_data->data_seek(0); while ($option = $options_data->fetch_assoc()): ?><option value="<?php echo $option['id_option']; ?>"><?php echo htmlspecialchars($option['nom_option']); ?></option><?php endwhile; ?></select></div></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Sauvegarder</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Importer (placeholder) -->
<div class="modal fade" id="modalImporter" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Importer via Excel</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><p>Veuillez préparer un fichier Excel (.xlsx) avec les colonnes : <strong>Matricule, Nom_Complet, Email, Nom_Classe, Nom_Option</strong> (cette dernière est optionnelle).</p><form action="import_eleves.php" method="post" enctype="multipart/form-data"><div class="mb-3"><label for="fichier_excel" class="form-label">Choisir un fichier</label><input class="form-control" type="file" name="fichier_excel" accept=".xlsx, .xls" required></div><button type="submit" class="btn btn-primary">Lancer l'Importation</button></form></div></div></div></div>

<!-- Styles pour l'impression -->
<style>
@media print {
    body * { visibility: hidden; }
    .no-print { display: none !important; }
    #print-area, #print-area * { visibility: visible; }
    #print-area { position: absolute; left: 0; top: 0; width: 100%; padding: 20px; }
    .card-custom { box-shadow: none !important; border: none !important; }
    table { width: 100%; }
    a { text-decoration: none; color: black; }
}
</style>

<?php 
require_once '../includes/footer.php'; 
require_once '../includes/admin_notification_icon.php';
?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectClasseModal = document.getElementById('id_classe_modal');
    const optionWrapperModal = document.getElementById('option_wrapper_modal');
    const selectOptionModal = document.getElementById('id_option_modal');

    function toggleOptionFieldModal() {
        const selectedClasse = selectClasseModal.options[selectClasseModal.selectedIndex];
        if (selectedClasse && selectedClasse.dataset.a_options === 'true') {
            optionWrapperModal.style.display = 'block';
            selectOptionModal.required = true;
        } else {
            optionWrapperModal.style.display = 'none';
            selectOptionModal.required = false;
            selectOptionModal.value = '';
        }
    }
    selectClasseModal.addEventListener('change', toggleOptionFieldModal);
});
</script>