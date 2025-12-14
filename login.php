<?php
session_start();
if ($_SERVER['REQUEST_METHOD']==='POST'){
    $users=json_decode(@file_get_contents("users.json"),true) ?: [];
    $u=$_POST['user']??''; $p=$_POST['pass']??'';
    
    if(isset($users[$u]) && $users[$u]['password']===$p){
        
        $_SESSION['user']=$u;
        $_SESSION['role'] = $users[$u]['role'] ?? 'user';

        // NOUVEAU: Vérification de l'indicateur de changement de mot de passe
        if (isset($users[$u]['change_required']) && $users[$u]['change_required'] === true) {
            header("Location: change_password.php");
            exit;
        }

        header("Location: index.php");
        exit;
    }
    $error="Identifiants invalides.";
}
?>
<!DOCTYPE html><html lang='fr'><head>
<meta charset='utf-8'><link rel='stylesheet' href='styles.css'><title>Connexion</title>
</head><body>
<div class='login-box'>
<h2>Connexion</h2>
<?php if(isset($error)) echo "<p class='err'>$error</p>"; ?>
<form method='post'>
<input name='user' placeholder='Utilisateur'>
<input name='pass' type='password' placeholder='Mot de passe'>
<button>Se connecter</button>
</form>
</div>
</body></html>