<?php
// caissier_sc/includes/caissier_sc_sidebar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
    <!-- Sidebar -->
    <div id="sidebar-wrapper">
        <div class="sidebar-heading">C.S.C. MUKUBA</div>
        
        <div class="list-group list-group-flush">
            <a href="caissier_dashboard.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'caissier_dashboard.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-tachometer-alt"></i> Tableau de bord
            </a>
            <a href="enregistrer_paiement.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'enregistrer_paiement.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-cash-register"></i> Enregistrer Paiement
            </a>
            <a href="mes_encaissements.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'mes_encaissements.php') ? 'active' : ''; ?>">
                <i class="fas fa-fw fa-history"></i> Mes Encaissements
            </a>
           <a href="mes_depots.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'mes_depots.php') ? 'active' : ''; ?>">
               <i class="fas fa-fw fa-archive"></i> Mes Dépôts Validés
            </a>
             <a href="notifications.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'notifications.php') ? 'active' : ''; ?>">
               <i class="fas fa-fw fa-archive"></i> Notifications
            </a>
             <a href="mon_compte.php" class="list-group-item <?php echo (basename($_SERVER['PHP_SELF']) == 'mon_compte.php') ? 'active' : ''; ?>">
               <i class="fas fa-fw fa-user"></i> Mon compte
            </a>
        </div>

        <div class="sidebar-footer">
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['nom_complet']); ?></div>
            <div class="user-role">Caissier</div>
            <a href="../logout.php" class="btn btn-sm btn-logout">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>
    </div>
    <!-- /#sidebar-wrapper -->

    <div id="page-content-wrapper">
        <nav class="navbar navbar-expand-lg navbar-light">
            <div class="container-fluid">
                <button id="menu-toggle"><i class="fas fa-bars"></i></button>
                <h1 class="navbar-brand mb-0 ms-3"><?php echo htmlspecialchars($page_title); ?></h1>
                <!-- Menu déroulant pour "Mon Compte" -->
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($_SESSION['nom_complet']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                            <li><a class="dropdown-item" href="mon_compte.php">Mon Compte</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php">Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="container-fluid p-4">
