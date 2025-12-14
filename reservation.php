<?php
session_start();
if (!isset($_SESSION['user'])) { exit; }

// Charger le rôle pour la vérification
$u = $_SESSION['user'];
// Utilisation de @ et ?: [] pour un chargement robuste des utilisateurs
$users = json_decode(@file_get_contents("users.json"), true) ?: []; 
$user_role = $users[$u]['role'] ?? 'user';

// BLOQUER L'ADMINISTRATION
if ($user_role === 'admin') {
    echo "admin-blocked";
    exit;
}

if (!isset($_POST['date']) || !isset($_POST['action'])) {
    exit;
}

$file = "reservations.json";
// Chargement robuste des réservations. Si le fichier est vide/absent, $res est un tableau vide.
$res = json_decode(@file_get_contents($file), true) ?: [];

$date = $_POST['date'];
$action = $_POST['action'];

// --- Logique de validation de la date et de l'heure ---
$today = date("Y-m-d");
$now = new DateTime("now");
$limit = new DateTime("$today 10:25");

if ($date === $today && $now >= $limit) {
    echo "too-late";
    exit;
}

// --- Logique d'ajout/suppression ---
if ($action === "add" && !in_array($date, $res)) {
    $res[] = $date;
}

if ($action === "remove") {
    // Utilisation de array_values pour réindexer après la suppression
    $res = array_values(array_filter($res, fn($d) => $d !== $date));
}

// --- Sauvegarde des données avec vérification d'erreur ---
// Tentative d'écriture du fichier
if (file_put_contents($file, json_encode($res, JSON_PRETTY_PRINT)) === false) {
    // Si l'écriture échoue (souvent problème de permission)
    echo "save-error"; 
    exit;
}

echo "ok";
?>