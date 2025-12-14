<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$u = $_SESSION['user'];
$file_users = "users.json";
$file_reservations = "reservations.json";

// Chargement des utilisateurs pour vérifier le statut de sécurité et le rôle
$users = json_decode(@file_get_contents($file_users), true) ?: []; 

// VÉRIFICATION DE SÉCURITÉ : Changement de mot de passe requis
if (isset($users[$u]['change_required']) && $users[$u]['change_required'] === true) {
    header("Location: change_password.php");
    exit;
}

// 1. Détermination du rôle et chargement des données
$user_role = $users[$u]['role'] ?? 'user';
$user_details = $users[$u]['details'] ?? ['nom' => 'Inconnu', 'prenom' => 'Utilisateur'];

// Gestion des messages de succès (après un changement de mot de passe)
$message = null;
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// 2. Chargement des réservations
// Si l'utilisateur est admin, il voit TOUTES les réservations.
// Si c'est un utilisateur normal, il verra seulement ses propres réservations (comme avant).
if ($user_role === 'admin') {
    $reservations_data = json_decode(@file_get_contents($file_reservations), true) ?: [];
} else {
    // Dans votre configuration actuelle, le fichier reservations.json contient déjà seulement les réservations de l'utilisateur. 
    // Si votre système est multi-utilisateur (càd chaque utilisateur a son propre fichier), le code ci-dessous est correct.
    // Si tous les utilisateurs partagent le même fichier reservations.json, cela pose problème.
    // Supposons que c'est un fichier par utilisateur (e.g. users/[username]_reservations.json). 
    // Comme vous utilisez actuellement reservations.json pour UN seul utilisateur, je vais garder cette simplicité, mais noter que la structure est incomplète pour une app multi-user.
    $reservations_data = json_decode(@file_get_contents($file_reservations), true) ?: [];
}

// Nous allons passer les données d'admin et les réservations au JavaScript
$is_admin = $user_role === 'admin';
$initial_reservations_json = json_encode($reservations_data);
$all_users_json = json_encode($users); // On passe tous les utilisateurs pour l'affichage du nom de l'utilisateur qui a réservé.
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Réservation</title>
<link rel="stylesheet" href="styles.css">
<style>
/* Style pour rendre le calendrier en lecture seule pour l'admin */
.admin-view .day {
    cursor: default !important;
    pointer-events: none; /* Désactive les clics */
}
.admin-view .day.reserved {
    background: #ffecb3; /* Une couleur neutre pour indiquer une réservation vue par l'admin */
    color: #444;
    border: 1px solid #ffcc66;
    font-weight: bold;
}
.admin-view .day.reserved:hover {
    background: #ffecb3; /* Pas de changement au survol */
}
</style>
</head>
<body class="<?= $is_admin ? 'admin-view' : 'user-view' ?>">

<header class="top">
    <h1><?= $is_admin ? 'Vue d\'Administration' : 'Réserver un repas' ?></h1>
    <p>Connecté en tant **<?= htmlspecialchars($user_details['prenom']) ?>** —
        <a href="logout.php">Déconnexion</a>
    </p>
    <nav class="user-nav">
        <a href="index.php" class="active">Réservations</a> 
        <span class="separator">|</span> <a href="menu.php">Menu de la semaine</a>
        <?php if ($is_admin): ?>
            <span class="separator">|</span> <a href="admin.php">Création de Compte</a>
            <span class="separator">|</span> <a href="admin_menu.php">Gestion du Menu</a>
        <?php endif; ?>
    </nav>
</header>

<div id="banner" class="banner <?php echo !empty($message) ? 'success show' : ''; ?>">
    <?php echo htmlspecialchars($message); ?> 
</div>

<div class="main-container">
    <div class="calendar-container">
        <div class="calendar-header">
            <button id="prevMonth">‹</button>
            <h2 id="monthYear"></h2>
            <button id="nextMonth">›</button>
        </div>
        <div id="calendar" class="calendar"></div>
    </div>

    <div class="sidebar">
        <h3>Total des réservations (<?= $is_admin ? 'Toutes confondues' : 'Vos réservations' ?>)</h3>
        <ul id="bookingList"></ul>
        <?php if ($is_admin): ?>
            <p style="margin-top: 15px; padding-top: 10px; border-top: 1px solid #eee;">
                Les dates affichées en jaune correspondent aux jours où au moins une réservation a été faite.
            </p>
        <?php endif; ?>
    </div>
</div>

<script>
    // Variables globales PHP injectées dans le JavaScript
    const IS_ADMIN = <?= $is_admin ? 'true' : 'false' ?>;
    const USERNAME = "<?= htmlspecialchars($u) ?>";
    const INITIAL_RESERVATIONS = <?= $initial_reservations_json ?>;
    const ALL_USERS = <?= $all_users_json ?>; // Utilisé par l'admin pour l'affichage
</script>
<script src="script.js"></script>
</body>
</html>