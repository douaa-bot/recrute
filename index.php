<?php
require_once 'config.php';

// Récupération des dernières offres d'emploi
$stmt = $pdo->query("
    SELECT j.*, c.name as company_name, cat.name as category_name 
    FROM jobs j 
    JOIN companies c ON j.company_id = c.id 
    JOIN categories cat ON j.category_id = cat.id 
    WHERE j.status = 'active' 
    ORDER BY j.created_at DESC 
    LIMIT 6
");
$latest_jobs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recrutement - Accueil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .hero-section {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('https://images.unsplash.com/photo-1521737604893-d14cc237f11d?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
        }
        .job-card {
            transition: transform 0.3s;
        }
        .job-card:hover {
            transform: translateY(-5px);
        }
    </style>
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
                        <a class="nav-link active" href="index.php">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="jobs.php">Offres d'emploi</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <?php if (isRecruiter()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="recruiter_dashboard.php">Tableau de bord</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="candidate_dashboard.php">Mon profil</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Déconnexion</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Connexion</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Inscription</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Flash Messages -->
    <div class="container mt-3">
        <?= displayFlashMessage() ?>
    </div>

    <!-- Hero Section -->
    <section class="hero-section text-center">
        <div class="container">
            <h1 class="display-4 mb-4">Trouvez votre prochain emploi</h1>
            <p class="lead mb-4">Des milliers d'offres d'emploi vous attendent</p>
            <form action="jobs.php" method="GET" class="row g-3 justify-content-center">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="search" placeholder="Titre, entreprise ou mot-clé">
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" name="location" placeholder="Lieu">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Rechercher</button>
                </div>
            </form>
        </div>
    </section>

    <!-- Latest Jobs Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-4">Dernières offres d'emploi</h2>
            <div class="row g-4">
                <?php foreach ($latest_jobs as $job): ?>
                    <div class="col-md-4">
                        <div class="card job-card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($job['title']) ?></h5>
                                <h6 class="card-subtitle mb-2 text-muted"><?= htmlspecialchars($job['company_name']) ?></h6>
                                <p class="card-text">
                                    <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($job['location']) ?><br>
                                    <i class="bi bi-briefcase"></i> <?= htmlspecialchars($job['contract_type']) ?><br>
                                    <i class="bi bi-tag"></i> <?= htmlspecialchars($job['category_name']) ?>
                                </p>
                                <a href="job_details.php?id=<?= $job['id'] ?>" class="btn btn-outline-primary">Voir l'offre</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="jobs.php" class="btn btn-primary">Voir toutes les offres</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>À propos</h5>
                    <p>Plateforme de recrutement connectant les entreprises et les candidats.</p>
                </div>
                <div class="col-md-4">
                    <h5>Liens utiles</h5>
                    <ul class="list-unstyled">
                        <li><a href="jobs.php" class="text-light">Offres d'emploi</a></li>
                        <li><a href="register.php" class="text-light">Inscription</a></li>
                        <li><a href="contact.php" class="text-light">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact</h5>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-envelope"></i> contact@recrutement.com</li>
                        <li><i class="bi bi-phone"></i> +33 1 23 45 67 89</li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 