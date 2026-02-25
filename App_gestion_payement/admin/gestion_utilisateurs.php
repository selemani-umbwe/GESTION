<?php
$page_title = 'Gestion des Utilisateurs';
require_once 'includes/admin_header.php';
require_once 'includes/admin_sidebar.php';
require_once '../db.php';

$message = '';
$message_type = '';

// --- LOGIQUE DE TRAITEMENT DES ACTIONS ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    
    switch ($_POST['action']) {
        // --- SAUVEGARDER (AJOUTER/MODIFIER) UN UTILISATEUR ---
        case 'sauvegarder_utilisateur':
            $id_utilisateur = $_POST['id_utilisateur'];
            $nom_complet = trim($_POST['nom_complet']);
            $email = trim($_POST['email']);
            $role = $_POST['role'];

            if (empty($id_utilisateur)) { // Ajout
                $password = "123456";
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("INSERT INTO Utilisateurs (nom_utilisateur, mot_de_passe, role, nom_complet, email) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $email, $password_hash, $role, $nom_complet, $email);
                if($stmt->execute()) {
                     $message = "Utilisateur ajouté avec succès. Mot de passe par défaut : 123456";
                     $message_type = 'success';
                } else {
                     $message = "Erreur : L'email existe déjà.";
                     $message_type = 'danger';
                }
            } else { // Modification
                $stmt = $conn->prepare("UPDATE Utilisateurs SET nom_complet = ?, email = ?, nom_utilisateur = ?, role = ? WHERE id_utilisateur = ?");
                $stmt->bind_param("ssssi", $nom_complet, $email, $email, $role, $id_utilisateur);
                if($stmt->execute()) {
                     $message = "Utilisateur mis à jour avec succès.";
                     $message_type = 'success';
                } else {
                     $message = "Erreur lors de la mise à jour.";
                     $message_type = 'danger';
                }
            }
            break;

        // --- RÉINITIALISER LE MOT DE PASSE ---
        case 'reinitialiser_mot_de_passe':
            $id_utilisateur_reset = $_POST['id_utilisateur_reset'];
            $password = "123456";
            $password_hash = password_hash($password, PASSWORD_BCRYPT);

            $conn->begin_transaction();
            try {
                // 1. Mettre à jour le mot de passe
                $stmt_pass = $conn->prepare("UPDATE Utilisateurs SET mot_de_passe = ? WHERE id_utilisateur = ?");
                $stmt_pass->bind_param("si", $password_hash, $id_utilisateur_reset);
                $stmt_pass->execute();

                // 2. Envoyer une notification
                $notif_message = "Votre mot de passe a été réinitialisé par un administrateur. Le nouveau mot de passe est : $password";
                $stmt_notif = $conn->prepare("INSERT INTO Notifications (id_utilisateur_destinataire, message, type_notification) VALUES (?, ?, 'PASSWORD_RESET')");
                $stmt_notif->bind_param("is", $id_utilisateur_reset, $notif_message);
                $stmt_notif->execute();
                
                $conn->commit();
                $message = "Mot de passe réinitialisé avec succès et notification envoyée.";
                $message_type = 'success';
            } catch (mysqli_sql_exception $e) {
                $conn->rollback();
                $message = "Erreur lors de la réinitialisation : " . $e->getMessage();
                $message_type = 'danger';
            }
            break;

        // --- CHANGER LE STATUT (ACTIVER/DÉSactiver) ---
        case 'changer_statut':
            $id_utilisateur_statut = $_POST['id_utilisateur_statut'];
            $nouveau_statut = $_POST['nouveau_statut'];
            $stmt = $conn->prepare("UPDATE Utilisateurs SET est_actif = ? WHERE id_utilisateur = ?");
            $stmt->bind_param("ii", $nouveau_statut, $id_utilisateur_statut);
            if($stmt->execute()) {
                $action_text = $nouveau_statut ? 'activé' : 'désactivé';
                $message = "Utilisateur $action_text avec succès.";
                $message_type = 'info';
            } else {
                $message = "Erreur lors du changement de statut.";
                $message_type = 'danger';
            }
            break;
    }
}

// --- RÉCUPÉRATION DES DONNÉES POUR L'AFFICHAGE ---
$result_users = $conn->query("SELECT id_utilisateur, nom_complet, email, role, est_actif FROM Utilisateurs ORDER BY nom_complet");
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->

<?php if ($message): ?>
<div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="card-custom">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="card-title">Liste des Utilisateurs</h5>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalUtilisateur" id="btnAjouterUtilisateur">
            <i class="fas fa-plus me-2"></i>Ajouter un Utilisateur
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Nom Complet</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Statut</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($user = $result_users->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($user['nom_complet']); ?></strong></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><span class="badge bg-secondary"><?php echo ucfirst($user['role']); ?></span></td>
                        <td>
                            <?php if($user['est_actif']): ?>
                                <span class="badge bg-success">Actif</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if($user['role'] === 'eleve'): ?>
                                <a href="details_eleve.php?id=<?php echo $user['id_utilisateur']; ?>" class="btn btn-sm btn-outline-info" data-bs-toggle="tooltip" title="Voir l'historique des paiements">
                                    <i class="fas fa-eye"></i>
                                </a>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-primary btn-edit" data-bs-toggle="modal" data-bs-target="#modalUtilisateur"
                                    data-id_utilisateur="<?php echo $user['id_utilisateur']; ?>"
                                    data-nom_complet="<?php echo htmlspecialchars($user['nom_complet']); ?>"
                                    data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                    data-role="<?php echo $user['role']; ?>"
                                    data-bs-toggle="tooltip" title="Modifier l'utilisateur">
                                <i class="fas fa-pencil-alt"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-warning btn-reset-pass" data-bs-toggle="modal" data-bs-target="#modalResetPassword"
                                    data-id_utilisateur="<?php echo $user['id_utilisateur']; ?>"
                                    data-nom_complet="<?php echo htmlspecialchars($user['nom_complet']); ?>"
                                    data-bs-toggle="tooltip" title="Réinitialiser le mot de passe">
                                <i class="fas fa-key"></i>
                            </button>
                            <button class="btn btn-sm btn-toggle-status" data-bs-toggle="modal" data-bs-target="#modalChangeStatus"
                                    data-id_utilisateur="<?php echo $user['id_utilisateur']; ?>"
                                    data-nom_complet="<?php echo htmlspecialchars($user['nom_complet']); ?>"
                                    data-statut_actuel="<?php echo $user['est_actif']; ?>"
                                    data-bs-toggle="tooltip" title="<?php echo $user['est_actif'] ? 'Désactiver' : 'Activer'; ?> le compte">
                                <?php if($user['est_actif']): ?>
                                    <i class="fas fa-toggle-on text-success fs-5"></i>
                                <?php else: ?>
                                    <i class="fas fa-toggle-off text-secondary fs-5"></i>
                                <?php endif; ?>
                            </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<!-- === MODALS === -->
<!-- Modal Ajout/Modification Utilisateur -->
<div class="modal fade" id="modalUtilisateur" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header"><h5 class="modal-title" id="modalUtilisateurLabel"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="sauvegarder_utilisateur">
                    <input type="hidden" name="id_utilisateur" id="id_utilisateur">
                    <div class="mb-3">
                        <label for="nom_complet" class="form-label">Nom Complet</label>
                        <input type="text" class="form-control" name="nom_complet" id="nom_complet" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email (sert de nom d'utilisateur)</label>
                        <input type="email" class="form-control" name="email" id="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="role" class="form-label">Rôle</label>
                        <select class="form-select" name="role" id="role" required>
                            <option value="eleve">Élève</option>
                            <option value="caissier">Caissier</option>
                            <option value="admin">Administrateur</option>
                        </select>
                    </div>
                    <small class="form-text text-muted" id="passwordInfo">Pour un nouvel utilisateur, le mot de passe par défaut est "123456".</small>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Sauvegarder</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Réinitialisation Mot de Passe -->
<div class="modal fade" id="modalResetPassword" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header"><h5 class="modal-title">Réinitialiser le Mot de Passe</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="reinitialiser_mot_de_passe">
                    <input type="hidden" name="id_utilisateur_reset" id="id_utilisateur_reset">
                    <p>Êtes-vous sûr de vouloir réinitialiser le mot de passe de <strong id="nom_reset"></strong> ?</p>
                    <p>Le nouveau mot de passe sera <strong class="text-danger">123456</strong>. Une notification sera envoyée à l'utilisateur.</p>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-warning">Confirmer et Réinitialiser</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Changement de Statut -->
<div class="modal fade" id="modalChangeStatus" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header"><h5 class="modal-title" id="changeStatusTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="changer_statut">
                    <input type="hidden" name="id_utilisateur_statut" id="id_utilisateur_statut">
                    <input type="hidden" name="nouveau_statut" id="nouveau_statut">
                    <p id="changeStatusText"></p>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-danger" id="changeStatusBtn"></button></div>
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
    // Activer les infobulles Bootstrap
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Gestion Modal Utilisateur (Ajout/Modification)
    const modalUtilisateur = document.getElementById('modalUtilisateur');
    modalUtilisateur.addEventListener('show.bs.modal', e => {
        const button = e.relatedTarget;
        const form = modalUtilisateur.querySelector('form');
        form.reset();
        
        const id = button.dataset.id_utilisateur;
        if (id) {
            modalUtilisateur.querySelector('.modal-title').textContent = 'Modifier l\'Utilisateur';
            modalUtilisateur.querySelector('#id_utilisateur').value = id;
            modalUtilisateur.querySelector('#nom_complet').value = button.dataset.nom_complet;
            modalUtilisateur.querySelector('#email').value = button.dataset.email;
            modalUtilisateur.querySelector('#role').value = button.dataset.role;
            modalUtilisateur.querySelector('#passwordInfo').style.display = 'none';
        } else {
            modalUtilisateur.querySelector('.modal-title').textContent = 'Ajouter un Utilisateur';
            modalUtilisateur.querySelector('#id_utilisateur').value = '';
            modalUtilisateur.querySelector('#passwordInfo').style.display = 'block';
        }
    });

    // Gestion Modal Réinitialisation Mot de Passe
    const modalResetPassword = document.getElementById('modalResetPassword');
    modalResetPassword.addEventListener('show.bs.modal', e => {
        const button = e.relatedTarget;
        modalResetPassword.querySelector('#id_utilisateur_reset').value = button.dataset.id_utilisateur;
        modalResetPassword.querySelector('#nom_reset').textContent = button.dataset.nom_complet;
    });
    
    // Gestion Modal Changement de Statut
    const modalChangeStatus = document.getElementById('modalChangeStatus');
    modalChangeStatus.addEventListener('show.bs.modal', e => {
        const button = e.relatedTarget;
        const statutActuel = button.dataset.statut_actuel;
        const nomComplet = button.dataset.nom_complet;
        
        const modalTitle = modalChangeStatus.querySelector('.modal-title');
        const modalText = modalChangeStatus.querySelector('#changeStatusText');
        const modalBtn = modalChangeStatus.querySelector('#changeStatusBtn');
        
        modalChangeStatus.querySelector('#id_utilisateur_statut').value = button.dataset.id_utilisateur;
        
        if (statutActuel == '1') { // Si actif, on veut désactiver
            modalTitle.textContent = 'Désactiver le compte';
            modalText.innerHTML = `Êtes-vous sûr de vouloir désactiver le compte de <strong>${nomComplet}</strong> ? L'utilisateur ne pourra plus se connecter.`;
            modalBtn.textContent = 'Confirmer la Désactivation';
            modalBtn.classList.remove('btn-success');
            modalBtn.classList.add('btn-danger');
            modalChangeStatus.querySelector('#nouveau_statut').value = '0';
        } else { // Si inactif, on veut activer
            modalTitle.textContent = 'Activer le compte';
            modalText.innerHTML = `Êtes-vous sûr de vouloir activer le compte de <strong>${nomComplet}</strong> ?`;
            modalBtn.textContent = 'Confirmer l\'Activation';
            modalBtn.classList.remove('btn-danger');
            modalBtn.classList.add('btn-success');
            modalChangeStatus.querySelector('#nouveau_statut').value = '1';
        }
    });
});
</script>