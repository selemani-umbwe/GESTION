<?php
$page_title = 'Gestion des Élèves';
require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
require_once '../db.php';

$message = '';
$message_type = '';

// --- LOGIQUE DE TRAITEMENT DES FORMULAIRES (ACTIONS POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    
    switch ($_POST['action']) {

        // --- SAUVEGARDER (GÈRE L'AJOUT ET LA MODIFICATION) ---
        case 'sauvegarder_eleve':
            $id_eleve = $_POST['id_eleve'];
            $nom_complet = trim($_POST['nom_complet']);
            $email = trim($_POST['email']);
            $matricule = trim($_POST['matricule']);
            $id_classe = $_POST['id_classe'];
            $id_option = !empty($_POST['id_option']) ? $_POST['id_option'] : null;

            if (empty($id_eleve)) { // --- AJOUT D'UN NOUVEL ÉLÈVE ---
                $password = "123456";
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $role = 'eleve';
                $conn->begin_transaction();
                try {
                    // 1. Créer l'utilisateur
                    $stmt1 = $conn->prepare("INSERT INTO Utilisateurs (nom_utilisateur, mot_de_passe, role, nom_complet, email) VALUES (?, ?, ?, ?, ?)");
                    $stmt1->bind_param("sssss", $email, $password_hash, $role, $nom_complet, $email);
                    $stmt1->execute();
                    $id_utilisateur = $conn->insert_id;

                    // 2. Créer l'entité élève
                    $stmt2 = $conn->prepare("INSERT INTO Eleves (matricule, id_utilisateur, id_classe, id_option) VALUES (?, ?, ?, ?)");
                    $stmt2->bind_param("siii", $matricule, $id_utilisateur, $id_classe, $id_option);
                    $stmt2->execute();
                    $conn->commit();
                    $message = "Élève ajouté avec succès ! Mot de passe par défaut : 123456";
                    $message_type = 'success';
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = "Erreur : Le matricule ou l'email existe peut-être déjà.";
                    $message_type = 'danger';
                }
            } else { // --- MODIFICATION D'UN ÉLÈVE EXISTANT ---
                $id_utilisateur = $_POST['id_utilisateur'];
                $conn->begin_transaction();
                try {
                    $stmt1 = $conn->prepare("UPDATE Utilisateurs SET nom_complet = ?, email = ?, nom_utilisateur = ? WHERE id_utilisateur = ?");
                    $stmt1->bind_param("sssi", $nom_complet, $email, $email, $id_utilisateur);
                    $stmt1->execute();
                    $stmt2 = $conn->prepare("UPDATE Eleves SET matricule = ?, id_classe = ?, id_option = ? WHERE id_eleve = ?");
                    $stmt2->bind_param("siii", $matricule, $id_classe, $id_option, $id_eleve);
                    $stmt2->execute();
                    $conn->commit();
                    $message = "Informations de l'élève mises à jour avec succès.";
                    $message_type = 'success';
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = "Erreur : Le matricule ou l'email existe peut-être déjà.";
                    $message_type = 'danger';
                }
            }
            break;

        // --- CHANGER LE STATUT (ACTIVER / DÉSACTIVER) ---
        case 'changer_statut':
            $id_utilisateur = $_POST['id_utilisateur_statut'];
            $nouveau_statut = $_POST['nouveau_statut'];
            $stmt = $conn->prepare("UPDATE Utilisateurs SET est_actif = ? WHERE id_utilisateur = ?");
            $stmt->bind_param("ii", $nouveau_statut, $id_utilisateur);
            if ($stmt->execute()) {
                $action_text = $nouveau_statut ? 'activé' : 'désactivé';
                $message = "Le compte de l'élève a été $action_text.";
                $message_type = 'info';
            } else {
                $message = "Erreur lors du changement de statut.";
                $message_type = 'danger';
            }
            break;

        // --- SUPPRIMER L'ÉLÈVE ---
        case 'supprimer_eleve':
            $id_utilisateur = $_POST['id_utilisateur_suppr'];
            $stmt = $conn->prepare("DELETE FROM Utilisateurs WHERE id_utilisateur = ? AND role = 'eleve'");
            $stmt->bind_param("i", $id_utilisateur);
            if ($stmt->execute()) {
                $message = "Élève supprimé définitivement avec succès.";
                $message_type = 'success';
            } else {
                $message = "Erreur lors de la suppression.";
                $message_type = 'danger';
            }
            break;
    }
}

// --- RÉCUPÉRATION DES DONNÉES POUR L'AFFICHAGE ---
$classes_data = $conn->query("SELECT * FROM Classes ORDER BY nom_classe");
$options_data = $conn->query("SELECT * FROM Options ORDER BY nom_option");

$sql = "SELECT e.id_eleve, e.matricule, u.id_utilisateur, u.nom_complet, u.email, u.est_actif, c.id_classe, c.nom_classe, o.id_option, o.nom_option 
        FROM Eleves e
        JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur
        JOIN Classes c ON e.id_classe = c.id_classe
        LEFT JOIN Options o ON e.id_option = o.id_option";
$filtres = []; $params = []; $types = '';
if (!empty($_GET['recherche'])) { $filtres[] = "(u.nom_complet LIKE ? OR e.matricule LIKE ?)"; $params[] = "%".$_GET['recherche']."%"; $params[] = "%".$_GET['recherche']."%"; $types .= 'ss'; }
if (!empty($_GET['filtre_classe'])) { $filtres[] = "c.id_classe = ?"; $params[] = $_GET['filtre_classe']; $types .= 'i'; }
if (!empty($_GET['filtre_option'])) { $filtres[] = "o.id_option = ?"; $params[] = $_GET['filtre_option']; $types .= 'i'; }
if (!empty($filtres)) { $sql .= " WHERE " . implode(" AND ", $filtres); }
$sql .= " ORDER BY u.nom_complet ASC";
$stmt = $conn->prepare($sql);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$result_eleves = $stmt->get_result();
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<?php if ($message): ?><div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert"><?php echo htmlspecialchars($message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

<div class="card-custom">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="card-title">Gestion des Élèves</h5>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalEleve" id="btnAjouterEleve">
            <i class="fas fa-plus me-2"></i>Ajouter un Élève
        </button>
    </div>
    <form method="GET" class="row g-3 mb-4 align-items-end">
        <div class="col-md-4"><label class="form-label">Nom ou Matricule</label><input type="text" name="recherche" class="form-control" value="<?php echo htmlspecialchars($_GET['recherche'] ?? ''); ?>"></div>
        <div class="col-md-3"><label class="form-label">Classe</label><select name="filtre_classe" class="form-select"><option value="">Toutes</option><?php $classes_data->data_seek(0); while ($c = $classes_data->fetch_assoc()) { echo "<option value='{$c['id_classe']}' ".((!empty($_GET['filtre_classe']) && $_GET['filtre_classe'] == $c['id_classe']) ? 'selected' : '').">".htmlspecialchars($c['nom_classe'])."</option>"; } ?></select></div>
        <div class="col-md-3"><label class="form-label">Option</label><select name="filtre_option" class="form-select"><option value="">Toutes</option><?php $options_data->data_seek(0); while ($o = $options_data->fetch_assoc()) { echo "<option value='{$o['id_option']}' ".((!empty($_GET['filtre_option']) && $_GET['filtre_option'] == $o['id_option']) ? 'selected' : '').">".htmlspecialchars($o['nom_option'])."</option>"; } ?></select></div>
        <div class="col-md-2"><button type="submit" class="btn btn-info w-100"><i class="fas fa-search"></i> Filtrer</button></div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light"><tr><th>Matricule</th><th>Nom Complet</th><th>Classe</th><th>Statut</th><th class="text-center">Actions</th></tr></thead>
            <tbody>
                <?php while($eleve = $result_eleves->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($eleve['matricule']); ?></strong></td>
                        <td><?php echo htmlspecialchars($eleve['nom_complet']); ?></td>
                        <td><?php echo htmlspecialchars($eleve['nom_classe']); ?> <?php if($eleve['nom_option']) echo ' - '.htmlspecialchars($eleve['nom_option']); ?></td>
                        <td><?php echo $eleve['est_actif'] ? '<span class="badge bg-success">Actif</span>' : '<span class="badge bg-secondary">Inactif</span>'; ?></td>
                        <td class="text-center">
                            <a href="details_eleve.php?id=<?php echo $eleve['id_utilisateur']; ?>" class="btn btn-sm btn-link text-info" title="Voir l'historique"><i class="fas fa-eye fs-5"></i></a>
                            <button class="btn btn-sm btn-link text-primary btn-edit" title="Modifier" data-bs-toggle="modal" data-bs-target="#modalEleve" data-eleve='<?php echo json_encode($eleve); ?>'><i class="fas fa-pencil-alt fs-5"></i></button>
                            <button class="btn btn-sm btn-link btn-toggle-status" title="<?php echo $eleve['est_actif'] ? 'Désactiver' : 'Activer'; ?>" data-bs-toggle="modal" data-bs-target="#modalChangerStatut" data-id_utilisateur="<?php echo $eleve['id_utilisateur']; ?>" data-nom_complet="<?php echo htmlspecialchars($eleve['nom_complet']); ?>" data-statut_actuel="<?php echo $eleve['est_actif']; ?>"><?php echo $eleve['est_actif'] ? '<i class="fas fa-toggle-on text-success fs-5"></i>' : '<i class="fas fa-toggle-off text-secondary fs-5"></i>'; ?></button>
                            <button class="btn btn-sm btn-link text-danger btn-delete" title="Supprimer" data-bs-toggle="modal" data-bs-target="#modalSupprimerEleve" data-id_utilisateur="<?php echo $eleve['id_utilisateur']; ?>" data-nom_complet="<?php echo htmlspecialchars($eleve['nom_complet']); ?>"><i class="fas fa-trash-alt fs-5"></i></button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal AJOUT / MODIFICATION Élève -->
<div class="modal fade" id="modalEleve" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><form method="POST"><div class="modal-header"><h5 class="modal-title" id="modalEleveLabel"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="action" value="sauvegarder_eleve"><input type="hidden" name="id_eleve" id="id_eleve"><input type="hidden" name="id_utilisateur" id="id_utilisateur"><div class="row"><div class="col-md-6 mb-3"><label for="nom_complet" class="form-label">Nom Complet</label><input type="text" class="form-control" id="nom_complet" name="nom_complet" required></div><div class="col-md-6 mb-3"><label for="email" class="form-label">Email</label><input type="email" class="form-control" id="email" name="email" required></div></div><div class="row"><div class="col-md-4 mb-3"><label for="matricule" class="form-label">Matricule</label><input type="text" class="form-control" id="matricule" name="matricule" required></div><div class="col-md-4 mb-3"><label for="id_classe" class="form-label">Classe</label><select class="form-select" id="id_classe" name="id_classe" required><option value="" selected disabled>Choisir...</option><?php $classes_data->data_seek(0); foreach ($classes_data as $c) { echo "<option value='{$c['id_classe']}' data-a_options='".($c['a_options'] ? 'true':'false')."'>".htmlspecialchars($c['nom_classe'])."</option>"; } ?></select></div><div class="col-md-4 mb-3" id="option_wrapper"><label for="id_option" class="form-label">Option</label><select class="form-select" id="id_option" name="id_option"><option value="">Choisir...</option><?php $options_data->data_seek(0); while ($o = $options_data->fetch_assoc()) { echo "<option value='{$o['id_option']}'>".htmlspecialchars($o['nom_option'])."</option>"; } ?></select></div></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div></form></div></div></div>

<!-- Modal Changer Statut -->
<div class="modal fade" id="modalChangerStatut" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST"><div class="modal-header"><h5 class="modal-title" id="statut_title"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="action" value="changer_statut"><input type="hidden" name="id_utilisateur_statut" id="statut_id_utilisateur"><input type="hidden" name="nouveau_statut" id="statut_nouveau_statut"><p id="statut_text"></p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn" id="statut_btn_confirm"></button></div></form></div></div></div>

<!-- Modal Supprimer Élève -->
<div class="modal fade" id="modalSupprimerEleve" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST"><div class="modal-header"><h5 class="modal-title">Confirmer la Suppression</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="action" value="supprimer_eleve"><input type="hidden" name="id_utilisateur_suppr" id="suppr_id_utilisateur"><p>Êtes-vous sûr de vouloir supprimer définitivement l'élève <strong id="suppr_nom_complet"></strong> ?</p><p class="text-danger"><strong>Attention :</strong> Cette action est irréversible et supprimera également tous les paiements et l'historique associés à cet élève.</p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-danger">Confirmer la Suppression</button></div></form></div></div></div>

<?php
require_once dirname(__DIR__) . '/includes/admin_notification_icon.php';
require_once '../includes/footer.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEleve = document.getElementById('modalEleve');
    modalEleve.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const modalTitle = document.getElementById('modalEleveLabel');
        const form = modalEleve.querySelector('form');
        form.reset();
        document.getElementById('option_wrapper').style.display = 'none';

        if (button.id === 'btnAjouterEleve') {
            modalTitle.textContent = 'Ajouter un Nouvel Élève';
            document.getElementById('id_eleve').value = '';
            document.getElementById('id_utilisateur').value = '';
        } else {
            modalTitle.textContent = 'Modifier les Informations de l\'Élève';
            const eleve = JSON.parse(button.dataset.eleve);
            document.getElementById('id_eleve').value = eleve.id_eleve;
            document.getElementById('id_utilisateur').value = eleve.id_utilisateur;
            document.getElementById('nom_complet').value = eleve.nom_complet;
            document.getElementById('email').value = eleve.email;
            document.getElementById('matricule').value = eleve.matricule;
            document.getElementById('id_classe').value = eleve.id_classe;
            document.getElementById('id_classe').dispatchEvent(new Event('change'));
            document.getElementById('id_option').value = eleve.id_option;
        }
    });

    const selectClasse = document.getElementById('id_classe');
    selectClasse.addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        const wrapper = document.getElementById('option_wrapper');
        const selectOption = document.getElementById('id_option');
        if (selected.dataset.a_options === 'true') {
            wrapper.style.display = 'block';
            selectOption.required = true;
        } else {
            wrapper.style.display = 'none';
            selectOption.required = false;
            selectOption.value = '';
        }
    });

    const modalStatut = document.getElementById('modalChangerStatut');
    modalStatut.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const id = button.dataset.id_utilisateur;
        const nom = button.dataset.nom_complet;
        const statut = button.dataset.statut_actuel;
        document.getElementById('statut_id_utilisateur').value = id;
        const title = document.getElementById('statut_title');
        const text = document.getElementById('statut_text');
        const btn = document.getElementById('statut_btn_confirm');
        if (statut == '1') {
            title.textContent = "Désactiver le compte";
            text.innerHTML = `Êtes-vous sûr de vouloir désactiver le compte de <strong>${nom}</strong> ? Il ne pourra plus se connecter.`;
            btn.textContent = "Confirmer la Désactivation";
            btn.className = "btn btn-danger";
            document.getElementById('statut_nouveau_statut').value = '0';
        } else {
            title.textContent = "Activer le compte";
            text.innerHTML = `Êtes-vous sûr de vouloir activer le compte de <strong>${nom}</strong> ?`;
            btn.textContent = "Confirmer l'Activation";
            btn.className = "btn btn-success";
            document.getElementById('statut_nouveau_statut').value = '1';
        }
    });

    const modalSupprimer = document.getElementById('modalSupprimerEleve');
    modalSupprimer.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        document.getElementById('suppr_id_utilisateur').value = button.dataset.id_utilisateur;
        document.getElementById('suppr_nom_complet').textContent = button.dataset.nom_complet;
    });
});
</script>