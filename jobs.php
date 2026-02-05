<?php
require_once 'config.php';

// Récupérer les filtres
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$location = isset($_GET['location']) ? trim($_GET['location']) : '';
$contract_type = isset($_GET['contract_type']) ? trim($_GET['contract_type']) : '';

// Construire la requête SQL
$sql = "
    SELECT j.*, c.name as company_name, c.logo_url,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) as applications_count
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE j.status = 'active'
";

$params = [];

if ($search) {
    $sql .= " AND (j.title LIKE ? OR j.description LIKE ? OR j.location LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($contract_type !== 'all') {
    $sql .= " AND j.contract_type = ?";
    $params[] = $contract_type;
}

if ($location) {
    $sql .= " AND j.location LIKE ?";
    $params[] = "%$location%";
}

$sql .= " ORDER BY j.created_at DESC";

// Exécuter la requête
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

// Récupérer les types de contrats uniques
$stmt = $pdo->prepare("
    SELECT DISTINCT contract_type 
    FROM jobs 
    WHERE status = 'active'
");
$stmt->execute();
$contract_types = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Récupérer les offres d'emploi
$sql = "
    SELECT j.*, c.name as company_name, c.logo_url,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) as applications_count
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE j.status = 'active'
";

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offres d'emploi - Recrutement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .job-card {
            transition: transform 0.2s;
        }
        .job-card:hover {
            transform: translateY(-5px);
        }
        .company-logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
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
        <!-- Filtres -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Rechercher</label>
                        <input type="text" class="form-control" name="search" 
                               value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Titre, description ou lieu...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Type de contrat</label>
                        <select class="form-select" name="contract_type">
                            <option value="all" <?= $contract_type === 'all' ? 'selected' : '' ?>>Tous</option>
                            <?php foreach ($contract_types as $type): ?>
                                <option value="<?= $type ?>" <?= $contract_type === $type ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($type) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Lieu</label>
                        <input type="text" class="form-control" name="location" 
                               value="<?= htmlspecialchars($location) ?>" 
                               placeholder="Ville ou région...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Filtrer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Résultats -->
        <div class="row">
            <?php if (empty($jobs)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        Aucune offre d'emploi ne correspond à vos critères de recherche.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($jobs as $job): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card job-card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <img src="<?= $job['logo_url'] ?: 'https://via.placeholder.com/50' ?>" 
                                         alt="<?= htmlspecialchars($job['company_name']) ?>" 
                                         class="company-logo me-3">
                                    <div>
                                        <h5 class="card-title mb-0">
                                            <?= htmlspecialchars($job['title']) ?>
                                        </h5>
                                        <p class="text-muted mb-0">
                                            <?= htmlspecialchars($job['company_name']) ?>
                                        </p>
                                    </div>
                                </div>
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
                                        <i class="bi bi-people"></i> 
                                        <?= $job['applications_count'] ?> candidature(s)
                                    </span>
                                </div>
                                <div class="d-grid">
                                    <a href="job_details.php?id=<?= $job['id'] ?>" 
                                       class="btn btn-outline-primary">
                                        Voir l'offre
                                    </a>
                                </div>
                            </div>
                            <div class="card-footer text-muted">
                                <small>
                                    Publié le <?= date('d/m/Y', strtotime($job['created_at'])) ?>
                                </small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 