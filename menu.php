<?php
session_start();
if(!isset($_SESSION['user'])){ header("Location: login.php"); exit; }

// Vérification de sécurité pour le changement de mot de passe
$u = $_SESSION['user'];
$users = json_decode(@file_get_contents("users.json"), true) ?: [];

if (isset($users[$u]['change_required']) && $users[$u]['change_required'] === true) {
    // Redirection si le changement est requis
    header("Location: change_password.php");
    exit;
}

// Load menu data with new robust structure
$json_content = @file_get_contents("menus.json");
$menu_data = json_decode($json_content, true);

// Default values in case of file corruption or absence
$menu_type = $menu_data['type'] ?? 'text';
$menu_days = $menu_data['days'] ?? [];
$menu_image_path = $menu_data['path'] ?? '';

$user_role = $users[$u]['role'] ?? 'user';
?>
<!DOCTYPE html>
<html lang='fr'>
<head>
<meta charset='utf-8'><link rel='stylesheet' href='styles.css'>
<title>Menu de la Semaine</title>
</head>
<body>
<header class='top'>
<h1>Menu de la Semaine</h1>
<p>Connecté en tant **<?= htmlspecialchars($_SESSION['user']) ?>**</p>
<nav class="user-nav">
    <a href='index.php'>Réservations</a>
    <span class="separator">|</span> <a href="menu.php" class="active">Menu Public</a>
    <?php if ($user_role === 'admin'): ?>
        <span class="separator">|</span> <a href="admin.php">Création de Compte</a>
        <span class="separator">|</span> <a href="admin_menu.php">Gestion du Menu</a>
    <?php endif; ?>
    <span class="separator">|</span> <a href='logout.php'>Déconnexion</a>
</nav>
</header>
<div class='menu-page'>
<?php 
if ($menu_type === 'image' && !empty($menu_image_path) && file_exists($menu_image_path)): 
?>
    <div class="menu-image-display">
        <h2>Menu de la Semaine (Format Image)</h2>
        <img src="<?= htmlspecialchars($menu_image_path) ?>" alt="Menu de la semaine" class="full-menu-image">
    </div>
<?php elseif ($menu_type === 'text' && !empty($menu_days)): ?>
    <?php foreach($menu_days as $jour=>$m): ?>
    <div class='menu-card'>
    <h2><?php echo ucfirst($jour); ?></h2>
    <p><strong>Entrée :</strong> <?php echo htmlspecialchars($m['entree']); ?></p>
    <p><strong>Plat :</strong> <?php echo htmlspecialchars($m['plat']); ?></p>
    <p><strong>Dessert :</strong> <?php echo htmlspecialchars($m['dessert']); ?></p>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="menu-card" style="grid-column: 1 / -1; text-align: center;">
        <h2 style="color: #4aa3d9;">Menu Non Disponible</h2>
        <p>Le menu de la semaine n'a pas encore été renseigné par l'administration.</p>
    </div>
<?php endif; ?>
</div>
</body>
</html>