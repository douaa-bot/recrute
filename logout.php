<?php
require_once 'config.php';

// Enregistrer la déconnexion dans la base de données si l'utilisateur est connecté
if (isLoggedIn()) {
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
}

// Détruire toutes les variables de session
$_SESSION = array();

// Détruire le cookie de session si il existe
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Détruire la session
session_destroy();

// Rediriger vers la page d'accueil avec un message de succès
session_start();
$_SESSION['flash_message'] = [
    'message' => 'Vous avez été déconnecté avec succès.',
    'type' => 'success'
];

header('Location: index.php');
exit;
?> 