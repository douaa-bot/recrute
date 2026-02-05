<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Récupérer les informations de l'utilisateur
$stmt = $pdo->prepare("
    SELECT u.*, c.*, e.name as education_level_name, ci.name as city_name
    FROM users u
    LEFT JOIN candidates c ON u.id = c.user_id
    LEFT JOIN education_levels e ON c.education_level_id = e.id
    LEFT JOIN cities ci ON c.city_id = ci.id
    WHERE u.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Si l'utilisateur n'existe pas, rediriger vers la page de connexion
if (!$user) {
    header('Location: login.php');
    exit;
}

// Récupérer les compétences du candidat
$stmt = $pdo->prepare("
    SELECT skill_name, level 
    FROM candidate_skills 
    WHERE candidate_id = ?
");
$stmt->execute([$user['id']]);
$skills = $stmt->fetchAll();

// Récupérer les expériences professionnelles
$stmt = $pdo->prepare("
    SELECT * FROM candidate_experiences 
    WHERE candidate_id = ? 
    ORDER BY start_date DESC
");
$stmt->execute([$user['id']]);
$experiences = $stmt->fetchAll();

// Récupérer les formations
$stmt = $pdo->prepare("
    SELECT * FROM candidate_education 
    WHERE candidate_id = ? 
    ORDER BY end_date DESC
");
$stmt->execute([$user['id']]);
$education = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil - Recrutement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">Recrutement</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="jobs.php">Offres d'emploi</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">Mon profil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Déconnexion</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container py-5">
        <div class="row">
            <div class="col-md-4">
                <!-- Profil Card -->
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <?php if ($user['profile_picture']): ?>
                            <img src="<?= htmlspecialchars($user['profile_picture']) ?>" 
                                 alt="Photo de profil" class="rounded-circle mb-3" 
                                 style="width: 150px; height: 150px; object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-secondary rounded-circle mb-3 mx-auto" 
                                 style="width: 150px; height: 150px; display: flex; align-items: center; justify-content: center;">
                                <i class="bi bi-person" style="font-size: 4rem; color: white;"></i>
                            </div>
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h3>
                        <p class="text-muted"><?= htmlspecialchars($user['current_position'] ?? 'Non spécifié') ?></p>
                        <a href="edit_profile.php" class="btn btn-primary">Modifier mon profil</a>
                    </div>
                </div>

                <!-- Contact Info -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informations de contact</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="bi bi-envelope me-2"></i>
                                <?= htmlspecialchars($user['email']) ?>
                            </li>
                            <?php if ($user['phone']): ?>
                                <li class="mb-2">
                                    <i class="bi bi-telephone me-2"></i>
                                    <?= htmlspecialchars($user['phone']) ?>
                                </li>
                            <?php endif; ?>
                            <?php if ($user['address']): ?>
                                <li class="mb-2">
                                    <i class="bi bi-geo-alt me-2"></i>
                                    <?= htmlspecialchars($user['address']) ?>
                                </li>
                            <?php endif; ?>
                            <?php if ($user['city_name']): ?>
                                <li class="mb-2">
                                    <i class="bi bi-building me-2"></i>
                                    <?= htmlspecialchars($user['city_name']) ?>
                                </li>
                            <?php endif; ?>
                            <?php if ($user['linkedin_url']): ?>
                                <li class="mb-2">
                                    <i class="bi bi-linkedin me-2"></i>
                                    <a href="<?= htmlspecialchars($user['linkedin_url']) ?>" target="_blank">
                                        Profil LinkedIn
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if ($user['portfolio_url']): ?>
                                <li class="mb-2">
                                    <i class="bi bi-link-45deg me-2"></i>
                                    <a href="<?= htmlspecialchars($user['portfolio_url']) ?>" target="_blank">
                                        Portfolio
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Skills -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Compétences</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($skills): ?>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($skills as $skill): ?>
                                    <span class="badge bg-primary">
                                        <?= htmlspecialchars($skill['skill_name']) ?> 
                                        (<?= htmlspecialchars($skill['level']) ?>)
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Aucune compétence renseignée</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <!-- About -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">À propos</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Date de naissance :</strong></p>
                                <p><?= $user['birth_date'] ? date('d/m/Y', strtotime($user['birth_date'])) : 'Non spécifiée' ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Niveau d'études :</strong></p>
                                <p><?= htmlspecialchars($user['education_level_name'] ?? 'Non spécifié') ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Experience -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Expérience professionnelle</h5>
                        <a href="edit_profile.php#experience" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-lg"></i> Ajouter
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if ($experiences): ?>
                            <?php foreach ($experiences as $exp): ?>
                                <div class="mb-4">
                                    <h6><?= htmlspecialchars($exp['position']) ?></h6>
                                    <p class="text-muted mb-1">
                                        <?= htmlspecialchars($exp['company_name']) ?> | 
                                        <?= date('m/Y', strtotime($exp['start_date'])) ?> - 
                                        <?= $exp['end_date'] ? date('m/Y', strtotime($exp['end_date'])) : 'Présent' ?>
                                    </p>
                                    <p><?= nl2br(htmlspecialchars($exp['description'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">Aucune expérience professionnelle renseignée</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Education -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Formation</h5>
                        <a href="edit_profile.php#education" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-lg"></i> Ajouter
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if ($education): ?>
                            <?php foreach ($education as $edu): ?>
                                <div class="mb-4">
                                    <h6><?= htmlspecialchars($edu['degree']) ?></h6>
                                    <p class="text-muted mb-1">
                                        <?= htmlspecialchars($edu['school_name']) ?> | 
                                        <?= date('Y', strtotime($edu['end_date'])) ?>
                                    </p>
                                    <p><?= nl2br(htmlspecialchars($edu['description'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">Aucune formation renseignée</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 