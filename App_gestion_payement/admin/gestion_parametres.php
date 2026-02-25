<?php
$page_title = 'Paramètres de l\'établissement';
require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
require_once '../db.php';

$message = '';
$message_type = '';

// --- LOGIQUE DE TRAITEMENT DES ACTIONS (CRUD) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    
    switch ($_POST['action']) {
        // --- ACTIONS POUR LES CLASSES ---
        case 'sauvegarder_classe':
            $id_classe = $_POST['id_classe'];
            $nom_classe = trim($_POST['nom_classe']);
            $a_options = isset($_POST['a_options']) ? 1 : 0; // Checkbox

            if (empty($id_classe)) { // Ajout
                $stmt = $conn->prepare("INSERT INTO Classes (nom_classe, a_options) VALUES (?, ?)");
                $stmt->bind_param("si", $nom_classe, $a_options);
            } else { // Modification
                $stmt = $conn->prepare("UPDATE Classes SET nom_classe = ?, a_options = ? WHERE id_classe = ?");
                $stmt->bind_param("sii", $nom_classe, $a_options, $id_classe);
            }

            if ($stmt->execute()) {
                $message = "Classe sauvegardée avec succès.";
                $message_type = 'success';
            } else {
                $message = "Erreur : La classe '" . htmlspecialchars($nom_classe) . "' existe peut-être déjà.";
                $message_type = 'danger';
            }
            break;

        case 'supprimer_classe':
            $id_classe_suppr = $_POST['id_classe_suppr'];
            try {
                $stmt = $conn->prepare("DELETE FROM Classes WHERE id_classe = ?");
                $stmt->bind_param("i", $id_classe_suppr);
                $stmt->execute();
                $message = "Classe supprimée avec succès.";
                $message_type = 'success';
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1451) {
                    $message = "Impossible de supprimer cette classe car elle est utilisée par des élèves ou des frais.";
                    $message_type = 'danger';
                } else {
                    $message = "Erreur lors de la suppression : " . $e->getMessage();
                    $message_type = 'danger';
                }
            }
            break;

        // --- ACTIONS POUR LES OPTIONS ---
        case 'sauvegarder_option':
            $id_option = $_POST['id_option'];
            $nom_option = trim($_POST['nom_option']);

            if (empty($id_option)) { // Ajout
                $stmt = $conn->prepare("INSERT INTO Options (nom_option) VALUES (?)");
                $stmt->bind_param("s", $nom_option);
            } else { // Modification
                $stmt = $conn->prepare("UPDATE Options SET nom_option = ? WHERE id_option = ?");
                $stmt->bind_param("si", $nom_option, $id_option);
            }

            if ($stmt->execute()) {
                $message = "Option sauvegardée avec succès.";
                $message_type = 'success';
            } else {
                $message = "Erreur : L'option '" . htmlspecialchars($nom_option) . "' existe peut-être déjà.";
                $message_type = 'danger';
            }
            break;

        case 'supprimer_option':
            $id_option_suppr = $_POST['id_option_suppr'];
            try {
                $stmt = $conn->prepare("DELETE FROM Options WHERE id_option = ?");
                $stmt->bind_param("i", $id_option_suppr);
                $stmt->execute();
                $message = "Option supprimée avec succès.";
                $message_type = 'success';
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1451) {
                    $message = "Impossible de supprimer cette option car elle est utilisée par des élèves ou des frais.";
                    $message_type = 'danger';
                } else {
                    $message = "Erreur lors de la suppression : " . $e->getMessage();
                    $message_type = 'danger';
                }
            }
            break;
    }
}


// --- RÉCUPÉRATION DES DONNÉES POUR L'AFFICHAGE ---
$result_classes = $conn->query("SELECT * FROM Classes ORDER BY nom_classe");
$result_options = $conn->query("SELECT * FROM Options ORDER BY nom_option");
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->

<?php if ($message): ?>
<div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
    <?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Colonne pour la Gestion des Classes -->
    <div class="col-md-6">
        <div class="card-custom h-100">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="card-title">Gestion des Classes</h5>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalClasse" id="btnAjouterClasse">
                    <i class="fas fa-plus"></i> Ajouter
                </button>
            </div>
            <table class="table table-sm table-hover align-middle">
                <thead><tr><th>Nom</th><th>Avec Options ?</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php while ($classe = $result_classes->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($classe['nom_classe']); ?></td>
                        <td><?php echo $classe['a_options'] ? '<i class="fas fa-check text-success"></i>' : '<i class="fas fa-times text-danger"></i>'; ?></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary btn-edit-classe" data-bs-toggle="modal" data-bs-target="#modalClasse"
                                    data-id_classe="<?php echo $classe['id_classe']; ?>"
                                    data-nom_classe="<?php echo htmlspecialchars($classe['nom_classe']); ?>"
                                    data-a_options="<?php echo $classe['a_options']; ?>"><i class="fas fa-pencil-alt"></i></button>
                            <button class="btn btn-sm btn-outline-danger btn-delete-classe" data-bs-toggle="modal" data-bs-target="#modalConfirmerSuppressionClasse"
                                    data-id_classe="<?php echo $classe['id_classe']; ?>"
                                    data-nom_classe="<?php echo htmlspecialchars($classe['nom_classe']); ?>"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Colonne pour la Gestion des Options -->
    <div class="col-md-6">
        <div class="card-custom h-100">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="card-title">Gestion des Options</h5>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalOption" id="btnAjouterOption">
                    <i class="fas fa-plus"></i> Ajouter
                </button>
            </div>
            <table class="table table-sm table-hover align-middle">
                <thead><tr><th>Nom de l'Option</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php while ($option = $result_options->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($option['nom_option']); ?></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary btn-edit-option" data-bs-toggle="modal" data-bs-target="#modalOption"
                                    data-id_option="<?php echo $option['id_option']; ?>"
                                    data-nom_option="<?php echo htmlspecialchars($option['nom_option']); ?>"><i class="fas fa-pencil-alt"></i></button>
                            <button class="btn btn-sm btn-outline-danger btn-delete-option" data-bs-toggle="modal" data-bs-target="#modalConfirmerSuppressionOption"
                                    data-id_option="<?php echo $option['id_option']; ?>"
                                    data-nom_option="<?php echo htmlspecialchars($option['nom_option']); ?>"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- === MODALS === -->
<!-- Modal Classe -->
<div class="modal fade" id="modalClasse" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header"><h5 class="modal-title" id="modalClasseLabel"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="sauvegarder_classe">
                    <input type="hidden" name="id_classe" id="id_classe">
                    <div class="mb-3">
                        <label for="nom_classe" class="form-label">Nom de la Classe</label>
                        <input type="text" class="form-control" name="nom_classe" id="nom_classe" required>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="a_options" id="a_options" value="1">
                        <label class="form-check-label" for="a_options">Cette classe a des options (ex: 1ère à 4ème)</label>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Sauvegarder</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Option -->
<div class="modal fade" id="modalOption" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header"><h5 class="modal-title" id="modalOptionLabel"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="sauvegarder_option">
                    <input type="hidden" name="id_option" id="id_option">
                    <div class="mb-3">
                        <label for="nom_option" class="form-label">Nom de l'Option</label>
                        <input type="text" class="form-control" name="nom_option" id="nom_option" required>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Sauvegarder</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Suppression Classe -->
<div class="modal fade" id="modalConfirmerSuppressionClasse" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header"><h5 class="modal-title">Confirmer la Suppression</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="supprimer_classe">
                    <input type="hidden" name="id_classe_suppr" id="id_classe_suppr">
                    <p>Êtes-vous sûr de vouloir supprimer la classe <strong id="nom_classe_suppr"></strong> ?</p>
                    <p class="text-danger"><i class="fas fa-exclamation-triangle"></i> Cette action est irréversible et ne fonctionnera pas si la classe est déjà utilisée.</p>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-danger">Supprimer</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Suppression Option -->
<div class="modal fade" id="modalConfirmerSuppressionOption" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header"><h5 class="modal-title">Confirmer la Suppression</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="supprimer_option">
                    <input type="hidden" name="id_option_suppr" id="id_option_suppr">
                    <p>Êtes-vous sûr de vouloir supprimer l'option <strong id="nom_option_suppr"></strong> ?</p>
                    <p class="text-danger"><i class="fas fa-exclamation-triangle"></i> Cette action est irréversible et ne fonctionnera pas si l'option est déjà utilisée.</p>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-danger">Supprimer</button></div>
            </form>
        </div>
    </div>
</div>

<?php 
require_once '../includes/footer.php'; 
require_once '../includes/admin_notification_icon.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Gestion Modal Classe
    const modalClasse = document.getElementById('modalClasse');
    modalClasse.addEventListener('show.bs.modal', e => {
        const button = e.relatedTarget;
        const form = modalClasse.querySelector('form');
        form.reset();
        
        const id = button.dataset.id_classe;
        if (id) { // Modification
            modalClasse.querySelector('.modal-title').textContent = 'Modifier la Classe';
            modalClasse.querySelector('#id_classe').value = id;
            modalClasse.querySelector('#nom_classe').value = button.dataset.nom_classe;
            modalClasse.querySelector('#a_options').checked = (button.dataset.a_options == '1');
        } else { // Ajout
            modalClasse.querySelector('.modal-title').textContent = 'Ajouter une Classe';
            modalClasse.querySelector('#id_classe').value = '';
        }
    });

    // Gestion Modal Option
    const modalOption = document.getElementById('modalOption');
    modalOption.addEventListener('show.bs.modal', e => {
        const button = e.relatedTarget;
        modalOption.querySelector('form').reset();
        
        const id = button.dataset.id_option;
        if (id) { // Modification
            modalOption.querySelector('.modal-title').textContent = 'Modifier l\'Option';
            modalOption.querySelector('#id_option').value = id;
            modalOption.querySelector('#nom_option').value = button.dataset.nom_option;
        } else { // Ajout
            modalOption.querySelector('.modal-title').textContent = 'Ajouter une Option';
            modalOption.querySelector('#id_option').value = '';
        }
    });

    // Gestion Modal Suppression Classe
    const modalSupprClasse = document.getElementById('modalConfirmerSuppressionClasse');
    modalSupprClasse.addEventListener('show.bs.modal', e => {
        const button = e.relatedTarget;
        modalSupprClasse.querySelector('#id_classe_suppr').value = button.dataset.id_classe;
        modalSupprClasse.querySelector('#nom_classe_suppr').textContent = button.dataset.nom_classe;
    });

    // Gestion Modal Suppression Option
    const modalSupprOption = document.getElementById('modalConfirmerSuppressionOption');
    modalSupprOption.addEventListener('show.bs.modal', e => {
        const button = e.relatedTarget;
        modalSupprOption.querySelector('#id_option_suppr').value = button.dataset.id_option;
        modalSupprOption.querySelector('#nom_option_suppr').textContent = button.dataset.nom_option;
    });
});
</script>