<?php
$page_title = 'À Propos de l\'Application';
require_once 'includes/eleve_header.php';
require_once 'includes/eleve_sidebar.php';
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<div class="card-custom">
    <h4 class="card-title mb-4">Présentation de la Plateforme de Gestion de Paie</h4>
    
    <p class="lead">
        Bienvenue sur la plateforme de gestion des paiements du Complexe Scolaire C.S.C. MUKUBA. Cette application a été conçue pour moderniser et simplifier la gestion des frais scolaires, en offrant une expérience transparente et efficace pour les élèves, les parents et l'administration.
    </p>

    <hr class="my-4">

    <h5><i class="fas fa-bullseye me-2 text-primary"></i>Notre Objectif</h5>
    <p>
        L'objectif principal de cette application est de centraliser, sécuriser et tracer toutes les opérations liées aux paiements scolaires. Nous visons à éliminer les ambiguïtés, à réduire les temps d'attente et à fournir à chaque membre de notre communauté scolaire un accès instantané à des informations financières claires et précises.
    </p>

    <h5 class="mt-4"><i class="fas fa-star me-2 text-primary"></i>Avantages pour Vous, l'Élève</h5>
    <div class="row g-3 mt-2">
        <div class="col-md-6">
            <div class="d-flex">
                <i class="fas fa-check-circle text-success fs-4 me-3 mt-1"></i>
                <div>
                    <strong>Transparence Totale</strong><br>
                    Consultez à tout moment la liste complète des frais qui vous concernent, ainsi que leur statut (payé ou en attente). Fini les doutes sur votre situation financière.
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="d-flex">
                <i class="fas fa-receipt text-success fs-4 me-3 mt-1"></i>
                <div>
                    <strong>Reçus Numériques Instantanés</strong><br>
                    Accédez à un historique complet de tous vos paiements et imprimez un reçu officiel pour chaque transaction, disponible 24h/24.
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="d-flex">
                <i class="fas fa-bell text-success fs-4 me-3 mt-1"></i>
                <div>
                    <strong>Notifications en Temps Réel</strong><br>
                    Soyez notifié instantanément dès qu'un paiement est enregistré en votre nom, lorsqu'un nouveau frais est ajouté, ou pour toute communication importante de l'école.
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="d-flex">
                <i class="fas fa-shield-alt text-success fs-4 me-3 mt-1"></i>
                <div>
                    <strong>Sécurité et Confidentialité</strong><br>
                    Vos données personnelles et financières sont protégées. Vous seul avez accès à votre espace personnel via votre mot de passe sécurisé.
                </div>
            </div>
        </div>
    </div>
</div>
<!-- === FIN DU CONTENU HTML DE LA PAGE === -->

<?php
require_once dirname(__DIR__) . '/includes/eleve_notification_icon.php';
require_once '../includes/footer.php';
?>