<?php
session_start();

// 1. Restriction d'accès
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$u = $_SESSION['user'];
$file = "users.json";
$users = json_decode(@file_get_contents($file), true) ?: [];

// Vérification cruciale : si le flag n'est pas actif, on redirige vers l'index.
if (!isset($users[$u]['change_required']) || $users[$u]['change_required'] !== true) {
    header("Location: index.php");
    exit;
}

$message = null;
$error = null;

// --- Fonctions utilitaires ---
function save_users($users) {
    global $file;
    return file_put_contents($file, json_encode($users, JSON_PRETTY_PRINT));
}

// --- 2. Traitement du formulaire POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($new_password) || empty($confirm_password)) {
        $error = "Veuillez entrer et confirmer votre nouveau mot de passe.";
    } elseif ($new_password !== $confirm_password) {
        $error = "Le nouveau mot de passe et la confirmation ne correspondent pas.";
    } elseif (strlen($new_password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        
        // Mise à jour des données utilisateur
        $users[$u]['password'] = $new_password;
        $users[$u]['change_required'] = false; // Désactivation du drapeau

        if (save_users($users)) {
            // Succès : Redirection vers la page d'accueil
            $_SESSION['message'] = "Votre mot de passe a été mis à jour avec succès.";
            header("Location: index.php");
            exit;
        } else {
            $error = "Erreur lors de la sauvegarde. Vérifiez les permissions du fichier users.json.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Changement de Mot de Passe</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>

<header class="top">
    <h1>Mise à Jour du Mot de Passe</h1>
</header>

<div class="login-box" style="max-width: 450px;">
    <h2>Action Requise</h2>
    <p class="err" style="background: #fff3cd; color: #856404; border-color: #ffeeba;">
        **Sécurité :** Vous devez changer le mot de passe initial avant d'accéder à l'application.
    </p>

    <?php if(isset($error)) echo "<p class='err'>$error</p>"; ?>
    
    <form method="post">
        <label for="new_password" style="text-align: left; display: block; margin-top: 15px;">Nouveau mot de passe (min. 6 car.) :</label>
        <input name="new_password" id="new_password" type="password" required>
        
        <label for="confirm_password" style="text-align: left; display: block;">Confirmer le mot de passe :</label>
        <input name="confirm_password" id="confirm_password" type="password" required>
        
        <button type="submit">Enregistrer le nouveau mot de passe</button>
    </form>
</div>

</body>
</html>