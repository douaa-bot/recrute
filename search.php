<?php
require_once 'config.php';

// Récupérer les filtres de recherche
$search = $_GET['search'] ?? '';
$location = $_GET['location'] ?? '';
$contract_type = $_GET['contract_type'] ?? '';
$experience_level = $_GET['experience_level'] ?? '';
$salary_min = $_GET['salary_min'] ?? '';
$salary_max = $_GET['salary_max'] ?? '';
$posted_after = $_GET['posted_after'] ?? '';

// Construire la requête SQL
$sql = "
    SELECT j.*, c.name as company_name, c.logo_url,
           COUNT(a.id) as application_count
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    LEFT JOIN applications a ON j.id = a.job_id
    WHERE j.status = 'active'
";

$params = [];

if ($search) {
    $sql .= " AND (j.title LIKE ? OR j.description LIKE ? OR c.name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

if ($location) {
    $sql .= " AND j.location LIKE ?";
    $params[] = "%$location%";
}

if ($contract_type) {
    $sql .= " AND j.contract_type = ?";
    $params[] = $contract_type;
}

if ($experience_level) {
    $sql .= " AND j.experience_level = ?";
    $params[] = $experience_level;
}

if ($salary_min) {
    $sql .= " AND j.salary >= ?";
    $params[] = $salary_min;
}

if ($salary_max) {
    $sql .= " AND j.salary <= ?";
    $params[] = $salary_max;
}

if ($posted_after) {
    $sql .= " AND j.created_at >= ?";
    $params[] = $posted_after;
}

$sql .= " GROUP BY j.id ORDER BY j.created_at DESC";

// Exécuter la requête
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

// Récupérer les types de contrat et niveaux d'expérience pour les filtres
$stmt = $pdo->query("SELECT DISTINCT contract_type FROM jobs WHERE contract_type IS NOT NULL ORDER BY contract_type");
$contract_types = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->query("SELECT DISTINCT experience_level FROM jobs WHERE experience_level IS NOT NULL ORDER BY experience_level");
$experience_levels = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche avancée - Recrutement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .company-logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
        }
        .search-filters {
            background-color: #f8f9fa;
            border-radius: 0.5rem;
            padding: 1.5rem;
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
            <!-- Filtres de recherche -->
            <div class="col-md-3">
                <div class="search-filters">
                    <h4 class="mb-4">Filtres de recherche</h4>
                    <form method="GET" action="">
                        <div class="mb-3">
                            <label for="search" class="form-label">Recherche</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Mot-clé, entreprise...">
                        </div>

                        <div class="mb-3">
                            <label for="location" class="form-label">Localisation</label>
                            <input type="text" class="form-control" id="location" name="location" 
                                   value="<?= htmlspecialchars($location) ?>" 
                                   placeholder="Ville, région...">
                        </div>

                        <div class="mb-3">
                            <label for="contract_type" class="form-label">Type de contrat</label>
                            <select class="form-select" id="contract_type" name="contract_type">
                                <option value="">Tous</option>
                                <?php foreach ($contract_types as $type): ?>
                                    <option value="<?= $type ?>" <?= $contract_type === $type ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($type) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="experience_level" class="form-label">Niveau d'expérience</label>
                            <select class="form-select" id="experience_level" name="experience_level">
                                <option value="">Tous</option>
                                <?php foreach ($experience_levels as $level): ?>
                                    <option value="<?= $level ?>" <?= $experience_level === $level ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($level) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Salaire</label>
                            <div class="row">
                                <div class="col">
                                    <input type="number" class="form-control" id="salary_min" name="salary_min" 
                                           value="<?= htmlspecialchars($salary_min) ?>" 
                                           placeholder="Min">
                                </div>
                                <div class="col">
                                    <input type="number" class="form-control" id="salary_max" name="salary_max" 
                                           value="<?= htmlspecialchars($salary_max) ?>" 
                                           placeholder="Max">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="posted_after" class="form-label">Publié après</label>
                            <input type="date" class="form-control" id="posted_after" name="posted_after" 
                                   value="<?= htmlspecialchars($posted_after) ?>">
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                            <a href="search.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i> Réinitialiser
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Résultats de recherche -->
            <div class="col-md-9">
                <h2 class="mb-4">
                    Résultats de recherche
                    <small class="text-muted">(<?= count($jobs) ?> offres trouvées)</small>
                </h2>

                <?php if (empty($jobs)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> 
                        Aucune offre d'emploi ne correspond à vos critères de recherche.
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($jobs as $job): ?>
                            <div class="col-md-6 mb-4">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <img src="<?= $job['logo_url'] ?: 'https://via.placeholder.com/50' ?>" 
                                                 alt="<?= htmlspecialchars($job['company_name']) ?>" 
                                                 class="company-logo me-3">
                                            <div>
                                                <h5 class="card-title mb-1">
                                                    <?= htmlspecialchars($job['title']) ?>
                                                </h5>
                                                <p class="card-text text-muted mb-0">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 