<?php
$page_title = 'Gestion des Frais Scolaires';
require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
require_once '../db.php';

$message = '';
$message_type = '';

// --- LOGIQUE DE TRAITEMENT DES FORMULAIRES ---

// Traitement de l'ajout ou de la modification d'un frais
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sauvegarder_frais'])) {
    $id_frais = $_POST['id_frais'];
    $libelle = trim($_POST['libelle']);
    $montant = $_POST['montant'];
    $date_echeance = $_POST['date_echeance'];
    $portee = $_POST['portee_frais'];

    $id_classe_cible = null;
    $id_option_cible = null;

    if ($portee === 'classe') {
        $id_classe_cible = $_POST['id_classe_cible'];
    } elseif ($portee === 'option') {
        $id_classe_cible = $_POST['id_classe_cible'];
        $id_option_cible = $_POST['id_option_cible'];
    }

    // --- AJOUT D'UN NOUVEAU FRAIS ---
    if (empty($id_frais)) {
        $stmt = $conn->prepare("INSERT INTO Frais (libelle, montant, date_echeance, id_classe_cible, id_option_cible) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sdsii", $libelle, $montant, $date_echeance, $id_classe_cible, $id_option_cible);
        if ($stmt->execute()) {
            $message = "Frais ajouté avec succès.";
            $message_type = 'success';
        } else {
            $message = "Erreur lors de l'ajout du frais : " . $stmt->error;
            $message_type = 'danger';
        }
    // --- MODIFICATION D'UN FRAIS EXISTANT ---
    } else {
        $stmt = $conn->prepare("UPDATE Frais SET libelle = ?, montant = ?, date_echeance = ?, id_classe_cible = ?, id_option_cible = ? WHERE id_frais = ?");
        $stmt->bind_param("sdsiii", $libelle, $montant, $date_echeance, $id_classe_cible, $id_option_cible, $id_frais);
        if ($stmt->execute()) {
            $message = "Frais mis à jour avec succès.";
            $message_type = 'success';
        } else {
            $message = "Erreur lors de la mise à jour du frais : " . $stmt->error;
            $message_type = 'danger';
        }
    }
}

// Traitement de la suppression
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['supprimer_frais'])) {
    $id_frais_suppr = $_POST['id_frais_suppr'];
    
    // Tenter de supprimer le frais
    try {
        $stmt = $conn->prepare("DELETE FROM Frais WHERE id_frais = ?");
        $stmt->bind_param("i", $id_frais_suppr);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            $message = "Frais supprimé avec succès.";
            $message_type = 'success';
        } else {
            $message = "Le frais n'a pas pu être trouvé ou a déjà été supprimé.";
            $message_type = 'warning';
        }
    } catch (mysqli_sql_exception $e) {
        // Intercepter l'erreur de contrainte de clé étrangère (MySQL error code 1451)
        if ($e->getCode() == 1451) {
            $message = "Impossible de supprimer ce frais car des paiements y sont déjà associés. Vous pouvez le modifier si nécessaire.";
            $message_type = 'danger';
        } else {
            $message = "Une erreur est survenue lors de la suppression : " . $e->getMessage();
            $message_type = 'danger';
        }
    }
}

// --- RÉCUPÉRATION DES DONNÉES POUR L'AFFICHAGE ---
// Récupérer tous les frais avec les noms des classes/options
$result_frais = $conn->query("
    SELECT f.*, c.nom_classe, o.nom_option 
    FROM Frais f
    LEFT JOIN Classes c ON f.id_classe_cible = c.id_classe
    LEFT JOIN Options o ON f.id_option_cible = o.id_option
    ORDER BY f.date_creation DESC
");

// Récupérer les classes et options pour les formulaires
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

<div class="card-custom">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="card-title">Liste des Frais Scolaires</h5>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalFrais" id="btnAjouterFrais">
            <i class="fas fa-plus me-2"></i>Ajouter un Frais
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Libellé du Frais</th>
                    <th>Montant</th>
                    <th>Date d'Échéance</th>
                    <th>Appliqué à</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_frais->num_rows > 0): ?>
                    <?php while($frais = $result_frais->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($frais['libelle']); ?></strong></td>
                            <td><?php echo number_format($frais['montant'], 2, ',', ' '); ?> $</td>
                            <td><?php echo date("d/m/Y", strtotime($frais['date_echeance'])); ?></td>
                            <td>
                                <?php 
                                if (!$frais['id_classe_cible']) {
                                    echo '<span class="badge bg-info">Tous les élèves</span>';
                                } elseif (!$frais['id_option_cible']) {
                                    echo '<span class="badge bg-secondary">Classe: ' . htmlspecialchars($frais['nom_classe']) . '</span>';
                                } else {
                                    echo '<span class="badge bg-primary">Option: ' . htmlspecialchars($frais['nom_option']) . '</span>';
                                }
                                ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary btn-edit" 
                                        data-bs-toggle="modal" data-bs-target="#modalFrais"
                                        data-id_frais="<?php echo $frais['id_frais']; ?>"
                                        data-libelle="<?php echo htmlspecialchars($frais['libelle']); ?>"
                                        data-montant="<?php echo $frais['montant']; ?>"
                                        data-date_echeance="<?php echo $frais['date_echeance']; ?>"
                                        data-id_classe_cible="<?php echo $frais['id_classe_cible']; ?>"
                                        data-id_option_cible="<?php echo $frais['id_option_cible']; ?>">
                                    <i class="fas fa-pencil-alt"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger btn-delete" 
                                        data-bs-toggle="modal" data-bs-target="#modalConfirmerSuppression"
                                        data-id_frais="<?php echo $frais['id_frais']; ?>"
                                        data-libelle="<?php echo htmlspecialchars($frais['libelle']); ?>">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">Aucun frais configuré pour le moment.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Ajout/Modification Frais -->
<div class="modal fade" id="modalFrais" tabindex="-1" aria-labelledby="modalFraisLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="gestion_frais.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalFraisLabel">Ajouter un Frais</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_frais" id="id_frais">
                    
                    <div class="mb-3">
                        <label for="libelle" class="form-label">Libellé du Frais</label>
                        <input type="text" class="form-control" id="libelle" name="libelle" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="montant" class="form-label">Montant ($)</label>
                            <input type="number" step="0.01" class="form-control" id="montant" name="montant" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="date_echeance" class="form-label">Date d'Échéance</label>
                            <input type="date" class="form-control" id="date_echeance" name="date_echeance" required>
                        </div>
                    </div>

                    <hr>
                    <h6>Appliquer ce frais à :</h6>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="portee_frais" id="portee_tous" value="tous" checked>
                        <label class="form-check-label" for="portee_tous">Tous les élèves</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="portee_frais" id="portee_classe" value="classe">
                        <label class="form-check-label" for="portee_classe">Une classe spécifique</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="portee_frais" id="portee_option" value="option">
                        <label class="form-check-label" for="portee_option">Une option spécifique</label>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6" id="classe_wrapper" style="display:none;">
                            <label for="id_classe_cible" class="form-label">Classe</label>
                            <select class="form-select" id="id_classe_cible" name="id_classe_cible">
                                <option value="">Choisir une classe...</option>
                                <?php $result_classes->data_seek(0); while ($classe = $result_classes->fetch_assoc()): ?>
                                    <option value="<?php echo $classe['id_classe']; ?>"><?php echo htmlspecialchars($classe['nom_classe']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6" id="option_wrapper" style="display:none;">
                            <label for="id_option_cible" class="form-label">Option</label>
                            <select class="form-select" id="id_option_cible" name="id_option_cible">
                                <option value="">Choisir une option...</option>
                                <?php $result_options->data_seek(0); while ($option = $result_options->fetch_assoc()): ?>
                                    <option value="<?php echo $option['id_option']; ?>"><?php echo htmlspecialchars($option['nom_option']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="sauvegarder_frais" class="btn btn-primary">Sauvegarder</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Confirmation Suppression -->
<div class="modal fade" id="modalConfirmerSuppression" tabindex="-1" aria-labelledby="modalConfirmerSuppressionLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="gestion_frais.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalConfirmerSuppressionLabel">Confirmer la Suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_frais_suppr" id="id_frais_suppr">
                    <p>Êtes-vous sûr de vouloir supprimer le frais <strong id="libelle_frais_suppr"></strong> ?</p>
                    <p class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Cette action ne sera possible que si aucun paiement n'a été enregistré pour ce frais.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="supprimer_frais" class="btn btn-danger">Confirmer la Suppression</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- === FIN DU CONTENU HTML DE LA PAGE === -->

<?php 
require_once '../includes/footer.php'; 
require_once '../includes/admin_notification_icon.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalFrais = document.getElementById('modalFrais');
    const radiosPortee = document.querySelectorAll('input[name="portee_frais"]');
    const classeWrapper = document.getElementById('classe_wrapper');
    const optionWrapper = document.getElementById('option_wrapper');
    const selectClasse = document.getElementById('id_classe_cible');
    const selectOption = document.getElementById('id_option_cible');

    // Fonction pour gérer l'affichage des sélecteurs de classe/option
    function toggleCiblageFields() {
        const selectedPortee = document.querySelector('input[name="portee_frais"]:checked').value;
        
        if (selectedPortee === 'classe') {
            classeWrapper.style.display = 'block';
            optionWrapper.style.display = 'none';
            selectClasse.required = true;
            selectOption.required = false;
            selectOption.value = '';
        } else if (selectedPortee === 'option') {
            classeWrapper.style.display = 'block';
            optionWrapper.style.display = 'block';
            selectClasse.required = true;
            selectOption.required = true;
        } else { // 'tous'
            classeWrapper.style.display = 'none';
            optionWrapper.style.display = 'none';
            selectClasse.required = false;
            selectOption.required = false;
            selectClasse.value = '';
            selectOption.value = '';
        }
    }

    radiosPortee.forEach(radio => radio.addEventListener('change', toggleCiblageFields));

    // Gérer l'ouverture du modal (Ajout ou Modification)
    modalFrais.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const modalTitle = modalFrais.querySelector('.modal-title');
        const form = modalFrais.querySelector('form');
        form.reset();

        if (button.id === 'btnAjouterFrais') {
            modalTitle.textContent = 'Ajouter un Frais';
            document.getElementById('portee_tous').checked = true;
        } else {
            modalTitle.textContent = 'Modifier le Frais';
            document.getElementById('id_frais').value = button.dataset.id_frais;
            document.getElementById('libelle').value = button.dataset.libelle;
            document.getElementById('montant').value = button.dataset.montant;
            document.getElementById('date_echeance').value = button.dataset.date_echeance;
            
            const idClasse = button.dataset.id_classe_cible;
            const idOption = button.dataset.id_option_cible;
            
            if (idClasse && idOption) {
                document.getElementById('portee_option').checked = true;
                selectClasse.value = idClasse;
                selectOption.value = idOption;
            } else if (idClasse) {
                document.getElementById('portee_classe').checked = true;
                selectClasse.value = idClasse;
            } else {
                document.getElementById('portee_tous').checked = true;
            }
        }
        toggleCiblageFields();
    });
    
    // Gérer l'ouverture du modal de suppression
    const modalSuppression = document.getElementById('modalConfirmerSuppression');
    modalSuppression.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        document.getElementById('id_frais_suppr').value = button.dataset.id_frais;
        document.getElementById('libelle_frais_suppr').textContent = button.dataset.libelle;
    });
});
</script>