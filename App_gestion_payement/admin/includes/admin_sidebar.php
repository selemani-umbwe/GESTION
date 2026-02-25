<?php
// admin_sidebar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
    <!-- Sidebar -->
    <div id="sidebar-wrapper">
        <div class="sidebar-heading">C.SC. MUKUBA</div>
        
        <div class="list-group list-group-flush">
            <a href="admin_dashboard.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-tachometer-alt"></i> Tableau de bord
            </a>
            <a href="gestion_eleves.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'gestion_eleves.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-users"></i> Gestion Élèves
            </a>
            <a href="gestion_frais.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'gestion_frais.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-file-invoice-dollar"></i> Gestion Frais
            </a>
            <a href="suivi_paiements.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'suivi_paiements.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-search-dollar"></i> Suivi Paiements
            </a>
            <a href="suivi_caissiers.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'suivi_caissiers.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-cash-register"></i> Encaissements
            </a>
            <a href="historique_depots.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'historique_depots.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-history"></i> Dépôts
            </a>
             <a href="gestion_parametres.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'gestion_parametres.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-history"></i> classe et option
            </a>
             <a href="gestion_utilisateurs.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'gestion_utilisateurs.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-history"></i> gestion_utilisateurs
            </a>
        </div>

        <!-- Profil utilisateur en bas -->
        <div class="sidebar-footer">
            <a href="mon_compte.php">
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['nom_complet']); ?></div>
            <div class="user-role">Administrateur</div>
            </a>
            <a href="../logout.php" class="btn btn-sm btn-logout">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>
    </div>
    <!-- /#sidebar-wrapper -->

    <!-- Contenu de la Page -->
    <div id="page-content-wrapper">
        <nav class="navbar navbar-expand-lg navbar-light">
            <div class="container-fluid">
                <button id="menu-toggle"><i class="fas fa-bars"></i></button>
                <h1 class="navbar-brand mb-0 ms-3"><?php echo htmlspecialchars($page_title); ?></h1>
                <!-- Espace pour des notifications futures si besoin -->
            </div>
        </nav>

        <div class="container-fluid p-4">
