<?php
$page_title = 'Enregistrer un Paiement';
require_once 'includes/caissier_sc_header.php';
require_once 'includes/caissier_sc_sidebar.php';
require_once '../db.php';

$message = '';
$message_type = '';
$search_results = [];
$eleve_selectionne = null;
$frais_a_payer = [];

// --- LOGIQUE D'ENREGISTREMENT DU PAIEMENT (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'enregistrer') {
    $id_eleve = $_POST['id_eleve'];
    $id_frais = $_POST['id_frais'];
    $montant_paye = $_POST['montant_paye'];
    $id_caissier = $_SESSION['id_utilisateur'];
    $reference_recu = 'RECU-' . strtoupper(uniqid());

    $conn->begin_transaction();
    try {
        $stmt_paiement = $conn->prepare("INSERT INTO Paiements (reference_recu, id_eleve, id_frais, id_caissier, montant_paye) VALUES (?, ?, ?, ?, ?)");
        $stmt_paiement->bind_param("siiid", $reference_recu, $id_eleve, $id_frais, $id_caissier, $montant_paye);
        $stmt_paiement->execute();

        $stmt_frais_info = $conn->prepare("SELECT libelle FROM Frais WHERE id_frais = ?");
        $stmt_frais_info->bind_param("i", $id_frais);
        $stmt_frais_info->execute();
        $frais_info = $stmt_frais_info->get_result()->fetch_assoc();
        
        $stmt_eleve_info = $conn->prepare("SELECT id_utilisateur FROM Eleves WHERE id_eleve = ?");
        $stmt_eleve_info->bind_param("i", $id_eleve);
        $stmt_eleve_info->execute();
        $eleve_info = $stmt_eleve_info->get_result()->fetch_assoc();
        
        $notif_message = "Paiement reçu pour : " . htmlspecialchars($frais_info['libelle']) . ". Montant : $montant_paye $.";
        $stmt_notif = $conn->prepare("INSERT INTO Notifications (id_utilisateur_destinataire, message, type_notification) VALUES (?, ?, 'PAIEMENT_RECU')");
        $stmt_notif->bind_param("is", $eleve_info['id_utilisateur'], $notif_message);
        $stmt_notif->execute();

        $conn->commit();
        $message = "Paiement enregistré avec succès ! Référence du reçu : $reference_recu";
        $message_type = 'success';
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Erreur lors de l'enregistrement du paiement : " . $e->getMessage();
        $message_type = 'danger';
    }
}

// --- LOGIQUE DE RECHERCHE ET SÉLECTION D'ÉLÈVE (GET) ---
if (isset($_GET['recherche_eleve'])) {
    $terme = trim($_GET['recherche_eleve']);
    if (!empty($terme)) {
        $stmt = $conn->prepare("
            SELECT e.id_eleve, u.nom_complet, e.matricule, c.nom_classe
            FROM Eleves e
            JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur
            JOIN Classes c ON e.id_classe = c.id_classe
            WHERE (u.nom_complet LIKE ? OR e.matricule LIKE ?) AND u.est_actif = 1
            LIMIT 10
        ");
        $like_terme = "%" . $terme . "%";
        $stmt->bind_param("ss", $like_terme, $like_terme);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $search_results[] = $row;
        }
    }
}

if (isset($_GET['id_eleve'])) {
    $id_eleve = $_GET['id_eleve'];
    $stmt = $conn->prepare("
        SELECT e.*, u.nom_complet, c.nom_classe, o.nom_option
        FROM Eleves e
        JOIN Utilisateurs u ON e.id_utilisateur = u.id_utilisateur
        JOIN Classes c ON e.id_classe = c.id_classe
        LEFT JOIN Options o ON e.id_option = o.id_option
        WHERE e.id_eleve = ?
    ");
    $stmt->bind_param("i", $id_eleve);
    $stmt->execute();
    $eleve_selectionne = $stmt->get_result()->fetch_assoc();

    if ($eleve_selectionne) {
        $id_classe = $eleve_selectionne['id_classe'];
        $id_option = $eleve_selectionne['id_option'];

        // --- CORRECTION APPLIQUÉE ICI ---
        $stmt_frais = $conn->prepare("
            SELECT f.id_frais, f.libelle, f.montant
            FROM Frais f
            WHERE 
                (f.id_classe_cible IS NULL AND f.id_option_cible IS NULL)
                OR (f.id_classe_cible = ? AND f.id_option_cible IS NULL)
                OR (f.id_classe_cible = ? AND f.id_option_cible = ?)
            AND f.id_frais NOT IN (SELECT p.id_frais FROM Paiements p WHERE p.id_eleve = ?)
            ORDER BY f.libelle
        ");
        
        // La chaîne de types est maintenant 'iiii' pour 4 variables
        $stmt_frais->bind_param("iiii", $id_classe, $id_classe, $id_option, $id_eleve);
        $stmt_frais->execute();
        $result_frais = $stmt_frais->get_result();
        
        // On vérifie que le résultat n'est pas false avant de l'utiliser
        if ($result_frais) {
            while ($row = $result_frais->fetch_assoc()) {
                $frais_a_payer[] = $row;
            }
        } else {
            // Gérer une éventuelle erreur de requête
            $message = "Erreur lors de la récupération des frais à payer.";
            $message_type = 'danger';
        }
    }
}
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<?php if ($message): ?>
<div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card-custom">
            <h5 class="card-title"><i class="fas fa-search me-2"></i>Étape 1: Rechercher un élève</h5>
            <form method="GET" class="mt-3">
                <div class="input-group">
                    <input type="text" class="form-control" name="recherche_eleve" placeholder="Nom ou matricule..." value="<?php echo isset($_GET['recherche_eleve']) ? htmlspecialchars($_GET['recherche_eleve']) : ''; ?>">
                    <button class="btn btn-primary" type="submit">Rechercher</button>
                </div>
            </form>
        </div>
        
        <?php if (!empty($search_results)): ?>
        <div class="card-custom mt-4">
             <h5 class="card-title">Résultats de la recherche</h5>
             <div class="list-group list-group-flush">
                <?php foreach ($search_results as $result): ?>
                    <a href="enregistrer_paiement.php?id_eleve=<?php echo $result['id_eleve']; ?>" class="list-group-item list-group-item-action">
                        <strong><?php echo htmlspecialchars($result['nom_complet']); ?></strong> (<?php echo htmlspecialchars($result['matricule']); ?>)
                        <br><small class="text-muted">Classe: <?php echo htmlspecialchars($result['nom_classe']); ?></small>
                    </a>
                <?php endforeach; ?>
             </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-7">
        <?php if ($eleve_selectionne): ?>
        <div class="card-custom">
            <h5 class="card-title"><i class="fas fa-cash-register me-2"></i>Étape 2: Enregistrer le paiement</h5>
            <div class="alert alert-secondary mt-3">
                Élève: <strong><?php echo htmlspecialchars($eleve_selectionne['nom_complet']); ?></strong><br>
                Classe: <?php echo htmlspecialchars($eleve_selectionne['nom_classe']); ?> <?php if($eleve_selectionne['nom_option']) echo ' - ' . htmlspecialchars($eleve_selectionne['nom_option']); ?>
            </div>

            <?php if (!empty($frais_a_payer)): ?>
            <form method="POST">
                <input type="hidden" name="action" value="enregistrer">
                <input type="hidden" name="id_eleve" value="<?php echo $eleve_selectionne['id_eleve']; ?>">
                
                <div class="mb-3">
                    <label for="id_frais" class="form-label">Frais à payer</label>
                    <select class="form-select" id="id_frais" name="id_frais" required>
                        <option value="">-- Sélectionner un frais --</option>
                        <?php foreach($frais_a_payer as $frais): ?>
                            <option value="<?php echo $frais['id_frais']; ?>" data-montant="<?php echo $frais['montant']; ?>">
                                <?php echo htmlspecialchars($frais['libelle']) . " (" . number_format($frais['montant'], 2) . " $)"; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="montant_paye" class="form-label">Montant du Paiement ($)</label>
                    <input type="number" step="0.01" class="form-control" id="montant_paye" name="montant_paye" required>
                </div>
                <button type="submit" class="btn btn-success w-100 btn-lg">Valider le Paiement</button>
            </form>
            <?php else: ?>
            <div class="alert alert-success text-center">
                <i class="fas fa-check-circle fa-2x mb-2"></i><br>
                Cet élève est en ordre de paiement.
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="card-custom text-center text-muted h-100 d-flex justify-content-center align-items-center">
            <p>Veuillez rechercher et sélectionner un élève pour continuer.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/caissier_notification_icon.php';
require_once '../includes/footer.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectFrais = document.getElementById('id_frais');
    const inputMontant = document.getElementById('montant_paye');

    if (selectFrais) {
        selectFrais.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const montant = selectedOption.dataset.montant;
            
            inputMontant.value = montant || '';
        });
    }
});
</script>