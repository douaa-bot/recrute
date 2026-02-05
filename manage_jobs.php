<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est un recruteur
if (!isLoggedIn() || !isRecruiter()) {
    header('Location: login.php');
    exit;
}

// Récupérer les informations de l'entreprise
$stmt = $pdo->prepare("
    SELECT c.*, u.first_name, u.last_name, u.email
    FROM companies c
    JOIN recruiters r ON c.id = r.company_id
    JOIN users u ON r.user_id = u.id
    WHERE r.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$company = $stmt->fetch();

// Récupérer les filtres
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$contract_type = isset($_GET['contract_type']) ? $_GET['contract_type'] : 'all';

// Récupérer les offres d'emploi de l'entreprise
$stmt = $pdo->prepare("
    SELECT j.*, c.name as category_name, 
           COUNT(a.id) as application_count
    FROM jobs j
    LEFT JOIN categories c ON j.category_id = c.id
    LEFT JOIN applications a ON j.id = a.job_id
    WHERE j.company_id = ?
    GROUP BY j.id
    ORDER BY j.created_at DESC
");
$stmt->execute([$company['id']]);
$jobs = $stmt->fetchAll();

// Récupérer les types de contrats uniques
$stmt = $pdo->prepare("
    SELECT DISTINCT contract_type 
    FROM jobs 
    WHERE company_id = ?
");
$stmt->execute([$company['id']]);
$contract_types = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les offres d'emploi - <?= htmlspecialchars($company['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .job-card {
            transition: transform 0.2s;
        }
        .job-card:hover {
            transform: translateY(-5px);
        }
        .status-badge {
            min-width: 80px;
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
                    <li class="nav-item">
                        <a class="nav-link" href="recruiter_dashboard.php">Tableau de bord</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">Mon profil</a>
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
        <!-- En-tête -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h1 class="mb-3">Gérer les offres d'emploi</h1>
                <h4 class="text-muted"><?= htmlspecialchars($company['name']) ?></h4>
            </div>
            <div class="col-md-4 text-end">
                <a href="add_job.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Publier une offre
                </a>
            </div>
        </div>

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
                        <label class="form-label">Statut</label>
                        <select class="form-select" name="status">
                            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tous</option>
                            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="closed" <?= $status === 'closed' ? 'selected' : '' ?>>Fermée</option>
                        </select>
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
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Filtrer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Liste des offres -->
        <?php if (empty($jobs)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> 
                Aucune offre d'emploi ne correspond à vos critères.
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($jobs as $job): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100 job-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="card-title mb-1">
                                            <?= htmlspecialchars($job['title']) ?>
                                        </h5>
                                        <p class="text-muted mb-0">
                                            <i class="bi bi-geo-alt"></i> 
                                            <?= htmlspecialchars($job['location']) ?>
                                        </p>
                                    </div>
                                    <span class="badge bg-<?= $job['status'] === 'active' ? 'success' : 'secondary' ?> status-badge">
                                        <?= $job['status'] === 'active' ? 'Active' : 'Fermée' ?>
                                    </span>
                                </div>
                                <p class="card-text">
                                    <?= nl2br(htmlspecialchars(substr($job['description'], 0, 150) . '...')) ?>
                                </p>
                                <div class="mb-3">
                                    <span class="badge bg-primary me-2">
                                        <i class="bi bi-briefcase"></i> 
                                        <?= htmlspecialchars($job['contract_type']) ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="bi bi-people"></i> 
                                        <?= $job['application_count'] ?> candidature(s)
                                    </small>
                                    <div class="btn-group">
                                        <a href="edit_job.php?id=<?= $job['id'] ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i> Modifier
                                        </a>
                                        <a href="job_applications.php?id=<?= $job['id'] ?>" 
                                           class="btn btn-sm btn-outline-info">
                                            <i class="bi bi-people"></i> Candidatures
                                        </a>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-danger"
                                                onclick="deleteJob(<?= $job['id'] ?>)">
                                            <i class="bi bi-trash"></i> Supprimer
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteJob(jobId) {
            if (confirm('Êtes-vous sûr de vouloir supprimer cette offre ? Cette action est irréversible.')) {
                window.location.href = 'delete_job.php?id=' + jobId;
            }
        }
    </script>
</body>
</html> 