<?php
session_start();
require_once '../db.php';

// --- SÉCURITÉ : VÉRIFICATION D'ACCÈS ---
// 1. L'utilisateur doit être connecté
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../login_register.php");
    exit;
}

// 2. L'ID du paiement doit être présent et valide
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Erreur : ID de reçu non valide.");
}
$id_paiement = $_GET['id'];

// --- RÉCUPÉRATION DES DONNÉES DU REÇU ---
$stmt = $conn->prepare("
    SELECT 
        p.id_eleve, p.date_paiement, p.montant_paye, p.reference_recu,
        f.libelle as nom_frais,
        u_eleve.nom_complet as nom_eleve,
        e.matricule,
        c.nom_classe,
        o.nom_option,
        u_caissier.nom_complet as nom_caissier
    FROM Paiements p
    JOIN Eleves e ON p.id_eleve = e.id_eleve
    JOIN Utilisateurs u_eleve ON e.id_utilisateur = u_eleve.id_utilisateur
    JOIN Classes c ON e.id_classe = c.id_classe
    LEFT JOIN Options o ON e.id_option = o.id_option
    JOIN Frais f ON p.id_frais = f.id_frais
    JOIN Utilisateurs u_caissier ON p.id_caissier = u_caissier.id_utilisateur
    WHERE p.id_paiement = ?
");
$stmt->bind_param("i", $id_paiement);
$stmt->execute();
$result = $stmt->get_result();
$recu = $result->fetch_assoc();

if (!$recu) {
    die("Reçu introuvable.");
}

// 3. Vérifier que l'utilisateur a le droit de voir ce reçu
if ($_SESSION['role'] === 'eleve' && $recu['id_eleve'] !== $_SESSION['id_eleve']) {
    die("Accès non autorisé à ce reçu.");
}
// Note: On pourrait ajouter une condition pour l'admin ici s'il devait y avoir accès.

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu de Paiement - <?php echo htmlspecialchars($recu['reference_recu']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Roboto+Mono&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7fc;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            color: #333;
        }
        .receipt-container {
            width: 800px;
            max-width: 100%;
            background: white;
            padding: 40px;
            border: 1px solid #dee2e6;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .receipt-header h1 {
            margin: 0;
            font-size: 1.8rem;
            color: #1e3799;
        }
        .receipt-header p {
            margin: 5px 0 0;
            font-size: 1rem;
        }
        .info-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            font-size: 0.9rem;
        }
        .info-section div {
            flex-basis: 48%;
        }
        .info-section strong {
            display: block;
            margin-bottom: 5px;
            color: #555;
        }
        .payment-details table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .payment-details th, .payment-details td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
            text-align: left;
        }
        .payment-details thead th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .payment-details .total-row td {
            border-top: 2px solid #333;
            border-bottom: none;
            font-weight: bold;
            font-size: 1.2rem;
        }
        .text-end {
            text-align: right !important;
        }
        .receipt-footer {
            margin-top: 40px;
            text-align: center;
            font-size: 0.8rem;
            color: #777;
        }
        .no-print {
            margin-bottom: 20px;
        }
        @media print {
            body { background: none; padding: 0; }
            .no-print { display: none; }
            .receipt-container { box-shadow: none; border: none; width: 100%; }
        }
    </style>
    <script>
        // Déclenche l'impression automatiquement au chargement
        window.onload = function() {
            window.print();
        };
    </script>
</head>
<body>
    <button onclick="window.print()" class="no-print">Imprimer à nouveau</button>
    <div class="receipt-container">
        <header class="receipt-header">
            <h1>Complexe Scolaire C.S.C. MUKUBA</h1>
            <p>REÇU DE PAIEMENT SCOLAIRE</p>
        </header>

        <section class="info-section">
            <div>
                <strong>Reçu pour :</strong>
                <?php echo htmlspecialchars($recu['nom_eleve']); ?><br>
                Matricule: <?php echo htmlspecialchars($recu['matricule']); ?><br>
                Classe: <?php echo htmlspecialchars($recu['nom_classe']); ?>
                <?php if ($recu['nom_option']) echo ' - ' . htmlspecialchars($recu['nom_option']); ?>
            </div>
            <div>
                <strong>Détails du reçu :</strong>
                Référence: <span style="font-family: 'Roboto Mono', monospace;"><?php echo htmlspecialchars($recu['reference_recu']); ?></span><br>
                Date de paiement: <?php echo date("d/m/Y à H:i:s", strtotime($recu['date_paiement'])); ?><br>
                Enregistré par: <?php echo htmlspecialchars($recu['nom_caissier']); ?>
            </div>
        </section>

        <section class="payment-details">
            <table>
                <thead>
                    <tr>
                        <th>Description du Frais</th>
                        <th class="text-end">Montant Payé</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo htmlspecialchars($recu['nom_frais']); ?></td>
                        <td class="text-end"><?php echo number_format($recu['montant_paye'], 2, ',', ' '); ?> $</td>
                    </tr>
                    <tr class="total-row">
                        <td class="text-end">TOTAL PAYÉ</td>
                        <td class="text-end"><?php echo number_format($recu['montant_paye'], 2, ',', ' '); ?> $</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <footer class="receipt-footer">
            <p>Merci pour votre paiement.</p>
            <p>Ce document est une preuve de paiement générée par le système.</p>
        </footer>
    </div>
</body>
</html>