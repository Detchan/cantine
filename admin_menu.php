<?php
session_start();

// 1. Restriction d'accès
if (!isset($_SESSION['user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit;
}

$message = null;
$error = null;
$upload_dir = 'uploads/'; // Dossier pour les menus images

// --- Fonctions utilitaires ---

// Assurer l'existence du dossier d'upload et vérifier les permissions
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0777, true)) {
        $error = "Erreur: Impossible de créer le dossier d'upload. Vérifiez les permissions (chmod 777).";
    }
}

function load_menu() {
    $file = "menus.json";
    $menu_data = json_decode(@file_get_contents($file), true);
    // Structure par défaut pour éviter les erreurs si le fichier est manquant ou corrompu
    if (!is_array($menu_data) || !isset($menu_data['type'])) {
        return ['type' => 'text', 'days' => []];
    }
    return $menu_data;
}

function save_menu($menu_data) {
    $file = "menus.json";
    return file_put_contents($file, json_encode($menu_data, JSON_PRETTY_PRINT));
}

// --- 2. Traitement des formulaires POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- A. Traitement de la Mise à Jour du Menu Textuel (Action 'update_menu_text') ---
    if (isset($_POST['action']) && $_POST['action'] === 'update_menu_text') {
        $days_of_week = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi'];
        $new_days_menu = [];
        
        foreach ($days_of_week as $day) {
            $new_days_menu[$day] = [
                'entree' => trim($_POST["{$day}_entree"] ?? ''),
                'plat' => trim($_POST["{$day}_plat"] ?? ''),
                'dessert' => trim($_POST["{$day}_dessert"] ?? '')
            ];
        }

        $new_menu_data = [
            'type' => 'text',
            'days' => $new_days_menu
        ];
        
        if (save_menu($new_menu_data)) {
            $message = "Le menu textuel a été mis à jour avec succès.";
        } else {
            $error = "Erreur lors de la sauvegarde du menu (menus.json).";
        }
    }
    
    // --- B. Traitement de l'Upload du Menu Image (Action 'upload_menu_image') ---
    elseif (isset($_POST['action']) && $_POST['action'] === 'upload_menu_image') {
        
        // Sous-action: Désactiver l'image et revenir au mode texte (vide)
        if (isset($_POST['clear_image']) && $_POST['clear_image'] == '1') {
            $new_menu_data = ['type' => 'text', 'days' => []];
            if (save_menu($new_menu_data)) {
                 $message = "Le menu image a été désactivé. Le menu est maintenant en mode textuel (vide).";
            } else {
                 $error = "Erreur lors de la désactivation du menu image.";
            }
        }
        
        // Action principale: Upload de la nouvelle image
        elseif (isset($_FILES['menu_image']) && $_FILES['menu_image']['error'] === UPLOAD_ERR_OK) {
            
            // ⚠️ MODIFICATION : Seuls JPG et PNG sont autorisés
            $allowed_types = ['image/jpeg', 'image/png']; 
            
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $file_type = finfo_file($finfo, $_FILES['menu_image']['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($file_type, $allowed_types)) {
                 $error = "Type de fichier non autorisé ($file_type). Seuls les JPG et PNG sont acceptés.";
            } else {
                $file_extension = pathinfo($_FILES['menu_image']['name'], PATHINFO_EXTENSION);
                $unique_filename = 'menu_semaine_' . date('Ymd_His') . '.' . $file_extension;
                $target_file = $upload_dir . $unique_filename;
                
                if (move_uploaded_file($_FILES['menu_image']['tmp_name'], $target_file)) {
                    $new_menu_data = [
                        'type' => 'image',
                        'path' => $target_file
                    ];
                    
                    if (save_menu($new_menu_data)) {
                        $message = "L'image du menu a été téléchargée et activée avec succès.";
                    } else {
                        $error = "Erreur lors de la sauvegarde du menu (menus.json).";
                    }
                } else {
                    $error = "Erreur lors du déplacement du fichier image. Vérifiez les permissions du dossier `uploads/`.";
                }
            }
        } else {
            $error = "Veuillez sélectionner un fichier image valide (JPG ou PNG).";
        }
    }
}

// Recharger les données pour l'affichage après le traitement
$current_menu = load_menu();
$menu_type = $current_menu['type'];
$menu_days = $current_menu['days'] ?? [];
$menu_image_path = $current_menu['path'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Administration - Gestion du Menu</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>

<header class="top">
    <h1>Administration - Gestion du Menu</h1>
    <p>Connecté en tant **<?= htmlspecialchars($_SESSION['user']) ?>** —
        <a href="logout.php">Déconnexion</a>
    </p>
    <nav class="admin-nav">
        <a href="index.php">Réservations</a>
        <span class="separator">|</span> <a href="menu.php">Menu Public</a>
        <span class="separator">|</span> <a href="admin.php">Création de Compte</a>
        <span class="separator">|</span> <a href="admin_menu.php" class="active">Gestion du Menu</a>
    </nav>
</header>

<div id="banner" class="banner <?php echo !empty($error) ? 'error show' : (!empty($message) ? 'success show' : ''); ?>">
    <?php echo !empty($error) ? $error : $message; ?> 
</div>

<div class="admin-container">
    <h2>Mise à Jour du Menu</h2>
    <p class="menu-status">
        Statut actuel du menu : 
        <?php if ($menu_type === 'image'): ?>
            <span class="status-badge image-active">Image Active</span> (Fichier: <?= htmlspecialchars(basename($menu_image_path)) ?>)
        <?php else: ?>
            <span class="status-badge text-active">Textuel Actif</span>
        <?php endif; ?>
    </p>

    <div class="menu-management-tabs">
        <button onclick="showTab('text_form')" class="tab-button <?= $menu_type === 'text' ? 'active' : '' ?>">Menu Textuel</button>
        <button onclick="showTab('image_form')" class="tab-button <?= $menu_type === 'image' ? 'active' : '' ?>">Menu Image (JPG/PNG)</button>
    </div>

    <div id="text_form" class="menu-tab-content" style="display: <?= $menu_type === 'text' ? 'block' : 'none' ?>;">
        <form method="post" class="creation-form menu-text-form">
            <input type="hidden" name="action" value="update_menu_text">
            
            <?php 
            $days_of_week = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi'];
            foreach ($days_of_week as $day): 
                $day_data = $menu_days[$day] ?? ['entree' => '', 'plat' => '', 'dessert' => ''];
            ?>
                <fieldset>
                    <legend><?php echo ucfirst($day); ?></legend>
                    <label for="<?= $day ?>_entree">Entrée :</label>
                    <input type="text" id="<?= $day ?>_entree" name="<?= $day ?>_entree" value="<?= htmlspecialchars($day_data['entree']) ?>">
                    
                    <label for="<?= $day ?>_plat">Plat Principal :</label>
                    <input type="text" id="<?= $day ?>_plat" name="<?= $day ?>_plat" value="<?= htmlspecialchars($day_data['plat']) ?>">
                    
                    <label for="<?= $day ?>_dessert">Dessert :</label>
                    <input type="text" id="<?= $day ?>_dessert" name="<?= $day ?>_dessert" value="<?= htmlspecialchars($day_data['dessert']) ?>">
                </fieldset>
            <?php endforeach; ?>

            <button type="submit">Sauvegarder et Activer le Menu Textuel</button>
        </form>
    </div>

    <div id="image_form" class="menu-tab-content" style="display: <?= $menu_type === 'image' ? 'block' : 'none' ?>;">
        <form method="post" enctype="multipart/form-data" class="creation-form menu-image-form">
            <input type="hidden" name="action" value="upload_menu_image">
            
            <fieldset>
                <legend>Télécharger le Menu Image (JPG ou PNG)</legend>
                <label for="menu_image">Fichier Menu :</label>
                <input type="file" id="menu_image" name="menu_image" accept="image/jpeg,image/png" required>
                <p class="note">Le fichier remplacera tout menu image existant et sera affiché en priorité.</p>
            </fieldset>

            <button type="submit">Activer ce Menu Image</button>
        </form>

        <?php if ($menu_type === 'image'): ?>
            <p style="margin-top: 20px;">
                <a href="<?= htmlspecialchars($menu_image_path) ?>" target="_blank">Voir le menu image actuel</a>
            </p>
            <form method="post" onsubmit="return confirm('Êtes-vous sûr de vouloir désactiver le menu image ? Le menu textuel sera activé (vide).');">
                <input type="hidden" name="action" value="upload_menu_image">
                <input type="hidden" name="clear_image" value="1">
                <button type="submit" class="danger-button">Désactiver le Menu Image / Revenir au Texte</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
function showTab(tabId) {
    document.querySelectorAll('.menu-tab-content').forEach(el => {
        el.style.display = 'none';
    });
    document.querySelectorAll('.tab-button').forEach(el => {
        el.classList.remove('active');
    });

    document.getElementById(tabId).style.display = 'block';
    document.querySelector('.tab-button[onclick="showTab(\'' + tabId + '\')"]').classList.add('active');
}

// Active le premier onglet disponible au chargement
document.addEventListener('DOMContentLoaded', () => {
    const activeTab = document.querySelector('.tab-button.active');
    if (activeTab) {
        showTab(activeTab.getAttribute('onclick').match(/'([^']+)'/)[1]);
    } else {
         showTab('text_form'); // Onglet par défaut
    }
});
</script>

</body>
</html>