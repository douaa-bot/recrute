<?php
require_once 'config.php';

// Vérifier si l'ID de l'offre est fourni
if (!isset($_GET['id'])) {
    header('Location: jobs.php');
    exit;
}

$job_id = $_GET['id'];

// Récupérer les informations de l'offre
$stmt = $pdo->prepare("
    SELECT j.*, c.name as company_name, c.description as company_description,
           c.logo_url, c.address,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) as applications_count
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE j.id = ? AND j.status = 'active'
");
$stmt->execute([$job_id]);
$job = $stmt->fetch();

// Vérifier si l'offre existe
if (!$job) {
    header('Location: jobs.php');
    exit;
}

// Vérifier si l'utilisateur a déjà postulé
$has_applied = false;
if (isLoggedIn() && isCandidate()) {
    $stmt = $pdo->prepare("
        SELECT id FROM applications 
        WHERE job_id = ? AND candidate_id = ?
    ");
    $stmt->execute([$job_id, $_SESSION['user_id']]);
    $has_applied = $stmt->fetch() !== false;
}

// Traiter la candidature
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn() && isCandidate()) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO applications (job_id, candidate_id, status, created_at)
            VALUES (?, ?, 'pending', NOW())
        ");
        $stmt->execute([$job_id, $_SESSION['user_id']]);
        $_SESSION['success_message'] = 'Votre candidature a été envoyée avec succès.';
        header("Location: job_details.php?id=$job_id");
        exit;
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Une erreur est survenue lors de l\'envoi de votre candidature.';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($job['title']) ?> - <?= htmlspecialchars($job['company_name']) ?> - Recrutement</title>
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
                        <a class="nav-link active" href="jobs.php">Offres d'emploi</a>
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
                                <a class="nav-link" href="candidate_dashboard.php">Tableau de bord</a>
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

    <!-- Main Content -->
    <div class="container py-5">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['success_message']) ?>
                <?php unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['error_message']) ?>
                <?php unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Détails de l'offre -->
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-4">
                            <img src="<?= $job['logo_url'] ?: 'https://via.placeholder.com/100' ?>" 
                                 alt="<?= htmlspecialchars($job['company_name']) ?>" 
                                 class="me-3" style="width: 100px; height: 100px; object-fit: contain;">
                            <div>
                                <h1 class="h3 mb-1"><?= htmlspecialchars($job['title']) ?></h1>
                                <h2 class="h5 text-muted mb-2"><?= htmlspecialchars($job['company_name']) ?></h2>
                                <div>
                                    <span class="badge bg-primary me-2">
                                        <i class="bi bi-geo-alt"></i> 
                                        <?= htmlspecialchars($job['location']) ?>
                                    </span>
                                    <span class="badge bg-secondary me-2">
                                        <i class="bi bi-briefcase"></i> 
                                        <?= htmlspecialchars($job['contract_type']) ?>
                                    </span>
                                    <span class="badge bg-info">
                                        <i class="bi bi-people"></i> 
                                        <?= $job['applications_count'] ?> candidature(s)
                                    </span>
                                </div>
                            </div>
                        </div>

                        <h3 class="h5 mb-3">Description du poste</h3>
                        <div class="mb-4">
                            <?= nl2br(htmlspecialchars($job['description'])) ?>
                        </div>

                        <h3 class="h5 mb-3">Profil recherché</h3>
                        <div class="mb-4">
                            <?= nl2br(htmlspecialchars($job['requirements'])) ?>
                        </div>

                        <?php if ($job['benefits'] ?? false): ?>
                            <h3 class="h5 mb-3">Avantages</h3>
                            <div class="mb-4">
                                <?= nl2br(htmlspecialchars($job['benefits'])) ?>
                            </div>
                        <?php endif; ?>

                        <div class="text-muted">
                            <small>
                                Publié le <?= date('d/m/Y', strtotime($job['created_at'])) ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-md-4">
                <!-- Entreprise -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h3 class="h5 mb-3">À propos de l'entreprise</h3>
                        <p class="card-text">
                            <?= nl2br(htmlspecialchars($job['company_description'])) ?>
                        </p>
                        <?php if (isset($job['website_url']) && $job['website_url']): ?>
                            <a href="<?= htmlspecialchars($job['website_url']) ?>" 
                               class="btn btn-outline-primary btn-sm" 
                               target="_blank">
                                <i class="bi bi-globe"></i> Site web
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Candidature -->
                <div class="card">
                    <div class="card-body">
                        <?php if (!isLoggedIn()): ?>
                            <div class="text-center">
                                <p class="mb-3">Connectez-vous pour postuler à cette offre</p>
                                <a href="login.php" class="btn btn-primary me-2">Connexion</a>
                                <a href="register.php" class="btn btn-outline-primary">Inscription</a>
                            </div>
                        <?php elseif (!isCandidate()): ?>
                            <div class="text-center">
                                <p class="mb-3">Vous devez être un candidat pour postuler à cette offre</p>
                                <a href="logout.php" class="btn btn-primary">Changer de compte</a>
                            </div>
                        <?php elseif ($has_applied): ?>
                            <div class="text-center">
                                <p class="mb-3">Vous avez déjà postulé à cette offre</p>
                                <a href="candidate_dashboard.php" class="btn btn-primary">
                                    Voir mes candidatures
                                </a>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="">
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-send"></i> Postuler
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 