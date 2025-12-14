<?php
session_start();

// 1. Restriction d'accès
if (!isset($_SESSION['user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit;
}

$message = null;
$error = null;
$upload_dir = 'uploads/'; 

// --- Fonctions utilitaires ---

// Assurer l'existence du dossier d'upload
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0777, true)) {
        $error = "Erreur: Impossible de créer le dossier d'upload. Vérifiez les permissions.";
    }
}

function load_users() {
    $file = "users.json";
    // Utiliser @ pour éviter les avertissements si le fichier n'existe pas
    return json_decode(@file_get_contents($file), true) ?: [];
}

function save_users($users) {
    $file = "users.json";
    return file_put_contents($file, json_encode($users, JSON_PRETTY_PRINT));
}

// --- Création de Compte ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $dob = $_POST['dob'] ?? '';
    $card_code = trim($_POST['card_code'] ?? '');
    
    // Validation de base
    if (empty($username) || empty($password) || empty($nom) || empty($card_code)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } elseif (!preg_match('/^[a-zA-Z0-9]{3,}$/', $username)) {
        $error = "Le nom d'utilisateur doit contenir au moins 3 caractères alphanumériques.";
    } else {
        $users = load_users();

        if (isset($users[$username])) {
            $error = "Cet utilisateur existe déjà.";
        } else {
            $photo_path = "";
            
            // 3. Gestion de l'upload de photo
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                
                if (!$error) {
                    $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $unique_filename = 'user_' . $username . '_' . time() . '.' . $file_extension;
                    $target_file = $upload_dir . $unique_filename;
                    
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_file)) {
                        $photo_path = $target_file;
                    } else {
                        $error = "Erreur lors de l'upload de la photo. Vérifiez les permissions d'écriture du dossier `uploads/`.";
                    }
                }
            }

            // 4. Création du nouvel utilisateur
            if (!$error) {
                $users[$username] = [
                    'password' => $password,
                    'role' => 'user',
                    // AJOUT CRITIQUE : Exiger le changement de mot de passe à la première connexion
                    'change_required' => true,
                    'details' => [
                        'nom' => $nom,
                        'prenom' => $prenom,
                        'dob' => $dob,
                        'card_code' => $card_code,
                        'photo_path' => $photo_path,
                    ]
                ];

                if (save_users($users)) {
                    $message = "Le compte **{$prenom} {$nom}** a été créé avec succès pour l'utilisateur **{$username}**. Le changement de mot de passe sera exigé à la première connexion.";
                } else {
                    $error = "Erreur lors de l'écriture dans le fichier users.json. Vérifiez les permissions.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Administration - Création de Compte</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>

<header class="top">
    <h1>Administration - Création de Compte</h1>
    <p>Connecté en tant **<?= htmlspecialchars($_SESSION['user']) ?>** —
        <a href="logout.php">Déconnexion</a>
    </p>
    <nav class="admin-nav">
        <a href="index.php">Réservations</a>
        <span class="separator">|</span> <a href="menu.php">Menu Public</a>
        <span class="separator">|</span> <a href="admin.php" class="active">Création de Compte</a>
        <span class="separator">|</span> <a href="admin_menu.php">Gestion du Menu</a>
    </nav>
</header>

<div id="banner" class="banner <?php echo !empty($error) ? 'error show' : (!empty($message) ? 'success show' : ''); ?>">
    <?php echo !empty($error) ? $error : $message; ?> 
</div>

<div class="admin-container">
    <h2>Créer un nouveau compte utilisateur</h2>
    <p style="color: #4aa3d9; font-style: italic;">Note : Le mot de passe initial devra être changé par l'utilisateur lors de sa première connexion.</p>
    <form method="post" enctype="multipart/form-data" class="creation-form">
        
        <fieldset>
            <legend>Informations de Connexion</legend>
            <label for="username">Nom d'utilisateur (Login) : *</label>
            <input type="text" id="username" name="username" required>
            
            <label for="password">Mot de passe initial : *</label>
            <input type="password" id="password" name="password" required>
        </fieldset>

        <fieldset>
            <legend>Informations Personnelles</legend>
            <label for="nom">Nom : *</label>
            <input type="text" id="nom" name="nom" required>

            <label for="prenom">Prénom : *</label>
            <input type="text" id="prenom" name="prenom" required>

            <label for="dob">Date de naissance :</label>
            <input type="date" id="dob" name="dob">

            <label for="card_code">Code de la carte de cantine : *</label>
            <input type="text" id="card_code" name="card_code" required pattern="[0-9]{4,}" title="Minimum 4 chiffres">

            <label for="photo">Photo de profil (Optionnel) :</label>
            <input type="file" id="photo" name="photo" accept="image/*">
        </fieldset>

        <button type="submit">Créer le compte</button>
    </form>
</div>

</body>
</html>