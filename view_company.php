<?php
require_once 'config.php';

// Vérifier si l'ID de l'entreprise est fourni
if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$company_id = $_GET['id'];

// Récupérer les informations de l'entreprise
$stmt = $pdo->prepare("
    SELECT c.*, r.first_name, r.last_name, r.email, r.phone
    FROM companies c
    JOIN recruiters r ON c.id = r.company_id
    WHERE c.id = ?
");
$stmt->execute([$company_id]);
$company = $stmt->fetch();

// Vérifier si l'entreprise existe
if (!$company) {
    header('Location: index.php');
    exit;
}

// Récupérer les offres d'emploi actives de l'entreprise
$stmt = $pdo->prepare("
    SELECT j.*, COUNT(a.id) as application_count
    FROM jobs j
    LEFT JOIN applications a ON j.id = a.job_id
    WHERE j.company_id = ? AND j.status = 'active'
    GROUP BY j.id
    ORDER BY j.created_at DESC
");
$stmt->execute([$company_id]);
$jobs = $stmt->fetchAll();

// Compter les offres par type de contrat
$contract_types = [];
foreach ($jobs as $job) {
    if (!isset($contract_types[$job['contract_type']])) {
        $contract_types[$job['contract_type']] = 0;
    }
    $contract_types[$job['contract_type']]++;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['name']) ?> - Recrutement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .company-header {
            background-color: #f8f9fa;
            border-radius: 0.5rem;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .company-logo {
            width: 150px;
            height: 150px;
            object-fit: contain;
        }
        .job-card {
            transition: transform 0.2s;
        }
        .job-card:hover {
            transform: translateY(-5px);
        }
        .contract-badge {
            min-width: 100px;
            text-align: center;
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
                        <a class="nav-link" href="index.php">Accueil</a>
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
        <div class="row">
            <div class="col-md-8 mx-auto">
                <!-- En-tête de l'entreprise -->
                <div class="company-header">
                    <div class="row align-items-center">
                        <div class="col-md-3 text-center">
                            <img src="<?= $company['logo_url'] ?: 'https://via.placeholder.com/150' ?>" 
                                 alt="<?= htmlspecialchars($company['name']) ?>" 
                                 class="company-logo mb-3">
                        </div>
                        <div class="col-md-9">
                            <h2><?= htmlspecialchars($company['name']) ?></h2>
                            <p class="text-muted mb-2">
                                <i class="bi bi-geo-alt"></i> 
                                <?= htmlspecialchars($company['address']) ?>
                            </p>
                            <?php if ($company['website']): ?>
                                <p class="text-muted mb-2">
                                    <i class="bi bi-globe"></i> 
                                    <a href="<?= htmlspecialchars($company['website']) ?>" target="_blank">
                                        <?= htmlspecialchars($company['website']) ?>
                                    </a>
                                </p>
                            <?php endif; ?>
                            <p class="text-muted mb-2">
                                <i class="bi bi-envelope"></i> 
                                <?= htmlspecialchars($company['email']) ?>
                            </p>
                            <p class="text-muted mb-2">
                                <i class="bi bi-telephone"></i> 
                                <?= htmlspecialchars($company['phone']) ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Description de l'entreprise -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h4 class="card-title mb-3">À propos</h4>
                        <p class="card-text">
                            <?= nl2br(htmlspecialchars($company['description'])) ?>
                        </p>
                    </div>
                </div>

                <!-- Offres d'emploi -->
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title mb-0">Offres d'emploi</h4>
                            <div>
                                <?php foreach ($contract_types as $type => $count): ?>
                                    <span class="badge bg-secondary me-2">
                                        <?= htmlspecialchars($type) ?> (<?= $count ?>)
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <?php if (empty($jobs)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> 
                                Cette entreprise n'a pas encore publié d'offres d'emploi.
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($jobs as $job): ?>
                                    <div class="col-md-6 mb-4">
                                        <div class="card h-100 job-card">
                                            <div class="card-body">
                                                <h5 class="card-title">
                                                    <?= htmlspecialchars($job['title']) ?>
                                                </h5>
                                                <p class="card-text">
                                                    <?= nl2br(htmlspecialchars(substr($job['description'], 0, 150) . '...')) ?>
                                                </p>
                                                <div class="mb-3">
                                                    <span class="badge bg-primary me-2">
                                                        <i class="bi bi-geo-alt"></i> 
                                                        <?= htmlspecialchars($job['location']) ?>
                                                    </span>
                                                    <span class="badge bg-secondary me-2">
                                                        <i class="bi bi-briefcase"></i> 
                                                        <?= htmlspecialchars($job['contract_type']) ?>
                                                    </span>
                                                    <span class="badge bg-info">
                                                        <i class="bi bi-person"></i> 
                                                        <?= htmlspecialchars($job['experience_level']) ?>
                                                    </span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">
                                                        <i class="bi bi-people"></i> 
                                                        <?= $job['application_count'] ?> candidature(s)
                                                    </small>
                                                    <a href="job_details.php?id=<?= $job['id'] ?>" 
                                                       class="btn btn-outline-primary btn-sm">
                                                        Voir l'offre
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 