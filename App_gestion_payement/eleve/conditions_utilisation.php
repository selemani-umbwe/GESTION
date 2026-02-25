<?php
$page_title = 'Conditions d\'Utilisation';
require_once 'includes/eleve_header.php';
require_once 'includes/eleve_sidebar.php';
?>

<!-- === DEBUT DU CONTENU HTML DE LA PAGE === -->
<div class="card-custom">
    <h4 class="card-title mb-4">Conditions Générales d'Utilisation</h4>
    <p class="text-muted">Dernière mise à jour : <?php echo date('d/m/Y'); ?></p>

    <p>
        En accédant et en utilisant cette plateforme de gestion des paiements ("l'Application") fournie par le Complexe Scolaire C.S.C. MUKUBA ("l'Établissement"), vous acceptez d'être lié par les présentes conditions d'utilisation. Si vous n'êtes pas d'accord avec une partie de ces conditions, vous ne devez pas utiliser l'Application.
    </p>

    <h5 class="mt-4">1. Utilisation du Compte</h5>
    <ul>
        <li>Votre compte est strictement personnel. Vous êtes responsable de la confidentialité de votre mot de passe.</li>
        <li>Vous ne devez pas partager vos identifiants de connexion avec une tierce personne.</li>
        <li>Vous devez informer immédiatement l'administration de l'Établissement de toute utilisation non autorisée de votre compte.</li>
        <li>L'utilisation de cette plateforme est réservée aux élèves, parents/tuteurs et membres du personnel autorisés de l'Établissement.</li>
    </ul>

    <h5 class="mt-4">2. Données et Informations</h5>
    <ul>
        <li>L'Application a pour but d'afficher des informations financières relatives à votre scolarité. Ces informations sont considérées comme l'enregistrement officiel de l'Établissement.</li>
        <li>En cas de divergence perçue entre les informations affichées et vos propres registres, il est de votre responsabilité de contacter le service de la caisse ou l'administration pour clarification.</li>
        <li>L'Établissement s'engage à maintenir l'exactitude des informations, mais des erreurs peuvent survenir. Les corrections seront effectuées dès que possible après notification.</li>
    </ul>

    <h5 class="mt-4">3. Responsabilités de l'Utilisateur</h5>
    <ul>
        <li>Vous vous engagez à utiliser l'Application de manière éthique et légale.</li>
        <li>Il est interdit de tenter d'accéder à des comptes autres que le vôtre, de sonder la sécurité du système ou d'interférer avec le bon fonctionnement de l'Application.</li>
        <li>Vous êtes responsable de la vérification régulière de votre solde et de vos frais en attente.</li>
    </ul>
    
    <h5 class="mt-4">4. Limitation de Responsabilité</h5>
    <ul>
        <li>L'Établissement fournit cette Application "en l'état" et ne peut être tenu responsable des interruptions de service dues à des problèmes techniques hors de son contrôle.</li>
        <li>Les notifications sont un service de courtoisie. Il demeure de la responsabilité de l'élève de connaître ses obligations de paiement, même en l'absence de notification.</li>
    </ul>

    <h5 class="mt-4">5. Modification des Conditions</h5>
    <p>
        L'Établissement se réserve le droit de modifier ces conditions d'utilisation à tout moment. Les modifications seront effectives dès leur publication sur cette page. Il est de votre responsabilité de consulter régulièrement cette page pour prendre connaissance des éventuelles mises à jour.
    </p>
</div>
<!-- === FIN DU CONTENU HTML DE LA PAGE === -->

<?php
require_once dirname(__DIR__) . '/includes/eleve_notification_icon.php';
require_once '../includes/footer.php';
?>