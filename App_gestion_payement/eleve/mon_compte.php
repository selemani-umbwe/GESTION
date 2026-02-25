<?php
$page_title = 'Mon Compte';
require_once 'includes/eleve_header.php';
require_once 'includes/eleve_sidebar.php';
require_once '../db.php';

$id_utilisateur = $_SESSION['id_utilisateur'];
$message_profil = '';
$message_type_profil = '';
$message_mdp = '';
$message_type_mdp = '';

// --- TRAITEMENT DES FORMULAIRES ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- MISE À JOUR DU PROFIL ---
    if (isset($_POST['action']) && $_POST['action'] == 'update_profile') {
        $nom_complet = trim($_POST['nom_complet']);
        $email = trim($_POST['email']);

        $stmt = $conn->prepare("UPDATE Utilisateurs SET nom_complet = ?, email = ?, nom_utilisateur = ? WHERE id_utilisateur = ?");
        $stmt->bind_param("sssi", $nom_complet, $email, $email, $id_utilisateur);

        if ($stmt->execute()) {
            $_SESSION['nom_complet'] = $nom_complet;
            $_SESSION['email'] = $email;
            $message_profil = "Profil mis à jour avec succès.";
            $message_type_profil = 'success';
        } else {
            $message_profil = "Erreur : L'email est peut-être déjà utilisé.";
            $message_type_profil = 'danger';
        }
    }

    // --- CHANGEMENT DU MOT DE PASSE ---
    if (isset($_POST['action']) && $_POST['action'] == 'change_password') {
        $ancien_mdp = $_POST['ancien_mot_de_passe'];
        $nouveau_mdp = $_POST['nouveau_mot_de_passe'];
        $confirmer_mdp = $_POST['confirmer_mot_de_passe'];

        $stmt = $conn->prepare("SELECT mot_de_passe FROM Utilisateurs WHERE id_utilisateur = ?");
        $stmt->bind_param("i", $id_utilisateur);
        $stmt->execute();
        $stmt->bind_result($hash_actuel);
        $stmt->fetch();
        $stmt->close();

        if (password_verify($ancien_mdp, $hash_actuel)) {
            if ($nouveau_mdp === $confirmer_mdp) {
                if (strlen($nouveau_mdp) >= 8) {
                    $nouveau_hash = password_hash($nouveau_mdp, PASSWORD_BCRYPT);
                    $stmt_update = $conn->prepare("UPDATE Utilisateurs SET mot_de_passe = ? WHERE id_utilisateur = ?");
                    $stmt_update->bind_param("si", $nouveau_hash, $id_utilisateur);
                    if ($stmt_update->execute()) {
                        $message_mdp = "Mot de passe modifié avec succès.";
                        $message_type_mdp = 'success';
                    } else { $message_mdp = "Une erreur technique est survenue."; $message_type_mdp = 'danger'; }
                } else { $message_mdp = "Le nouveau mot de passe doit contenir au moins 8 caractères."; $message_type_mdp = 'warning'; }
            } else { $message_mdp = "Le nouveau mot de passe et sa confirmation ne correspondent pas."; $message_type_mdp = 'danger'; }
        } else { $message_mdp = "L'ancien mot de passe est incorrect."; $message_type_mdp = 'danger'; }
    }
}

// --- RÉCUPÉRATION DES DONNÉES POUR L'AFFICHAGE ---
// Une seule requête pour obtenir toutes les infos de l'élève
$stmt_info = $conn->prepare("
    SELECT u.nom_complet, u.email, e.matricule, c.nom_classe, o.nom_option
    FROM Utilisateurs u
    JOIN Eleves e ON u.id_utilisateur = e.id_utilisateur
    JOIN Classes c ON e.id_classe = c.id_classe
    LEFT JOIN Options o ON e.id_option = o.id_option
    WHERE u.id_utilisateur = ?
");
$stmt_info->bind_param("i", $id_utilisateur);
$stmt_info->execute();
$user_info = $stmt_info->get_result()->fetch_assoc();

if (!$user_info) {
    die("Erreur: Impossible de récupérer les informations de l'élève.");
}

?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<div class="row g-4">
    <!-- Colonne pour les informations du profil -->
    <div class="col-lg-6">
        <div class="card-custom h-100">
            <h5 class="card-title mb-4">Mes Informations</h5>
            
            <?php if ($message_profil): ?>
            <div class="alert alert-<?php echo $message_type_profil; ?>"><?php echo htmlspecialchars($message_profil); ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                
                <h6 class="text-muted mb-3">Informations Scolaires</h6>
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Matricule</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_info['matricule']); ?>" readonly disabled>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Classe</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_info['nom_classe']); ?>" readonly disabled>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Option</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_info['nom_option'] ?? 'N/A'); ?>" readonly disabled>
                    </div>
                </div>

                <hr>
                <h6 class="text-muted mb-3">Informations Personnelles (Modifiables)</h6>
                <div class="mb-3">
                    <label for="nom_complet" class="form-label">Nom Complet</label>
                    <input type="text" class="form-control" id="nom_complet" name="nom_complet" value="<?php echo htmlspecialchars($user_info['nom_complet']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Adresse Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user_info['email']); ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Sauvegarder les modifications</button>
            </form>
        </div>
    </div>

    <!-- Colonne pour le changement de mot de passe -->
    <div class="col-lg-6">
        <div class="card-custom h-100">
            <h5 class="card-title mb-4">Changer mon Mot de Passe</h5>

            <?php if ($message_mdp): ?>
            <div class="alert alert-<?php echo $message_type_mdp; ?>"><?php echo htmlspecialchars($message_mdp); ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="mb-3">
                    <label for="ancien_mot_de_passe" class="form-label">Ancien Mot de Passe</label>
                    <input type="password" class="form-control" id="ancien_mot_de_passe" name="ancien_mot_de_passe" required>
                </div>
                <div class="mb-3">
                    <label for="nouveau_mot_de_passe" class="form-label">Nouveau Mot de Passe</label>
                    <input type="password" class="form-control" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" required>
                    <div class="form-text">Doit contenir au moins 8 caractères.</div>
                </div>
                <div class="mb-3">
                    <label for="confirmer_mot_de_passe" class="form-label">Confirmer le Nouveau Mot de Passe</label>
                    <input type="password" class="form-control" id="confirmer_mot_de_passe" name="confirmer_mot_de_passe" required>
                </div>
                <button type="submit" class="btn btn-warning">Changer le mot de passe</button>
            </form>
        </div>
    </div>
</div>
<!-- === FIN DU CONTENU HTML DE LA PAGE === -->

<?php
require_once dirname(__DIR__) . '/includes/eleve_notification_icon.php';
require_once '../includes/footer.php';
?>