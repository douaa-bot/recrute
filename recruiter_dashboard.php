<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est un recruteur
if (!isLoggedIn() || !isRecruiter()) {
    header('Location: login.php');
    exit;
}

// Récupérer les informations du recruteur et de son entreprise
$stmt = $pdo->prepare("
    SELECT c.*, u.first_name, u.last_name, u.email
    FROM companies c
    JOIN recruiters r ON c.id = r.company_id
    JOIN users u ON r.user_id = u.id
    WHERE r.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$recruiter = $stmt->fetch();

// Récupérer les statistiques des offres d'emploi
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_jobs,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_jobs,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed_jobs
    FROM jobs
    WHERE company_id = ?
");
$stmt->execute([$recruiter['id']]);
$job_stats = $stmt->fetch();

// Récupérer les statistiques des candidatures
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_applications,
        SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) as pending_applications,
        SUM(CASE WHEN a.status = 'reviewed' THEN 1 ELSE 0 END) as reviewed_applications,
        SUM(CASE WHEN a.status = 'accepted' THEN 1 ELSE 0 END) as accepted_applications,
        SUM(CASE WHEN a.status = 'rejected' THEN 1 ELSE 0 END) as rejected_applications
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    WHERE j.company_id = ?
");
$stmt->execute([$recruiter['id']]);
$application_stats = $stmt->fetch();

// Récupérer les offres d'emploi récentes
$stmt = $pdo->prepare("
    SELECT j.*, COUNT(a.id) as application_count
    FROM jobs j
    LEFT JOIN applications a ON j.id = a.job_id
    WHERE j.company_id = ?
    GROUP BY j.id
    ORDER BY j.created_at DESC
    LIMIT 5
");
$stmt->execute([$recruiter['id']]);
$recent_jobs = $stmt->fetchAll();

// Récupérer les candidatures récentes
$stmt = $pdo->prepare("
    SELECT 
        a.id,
        a.job_id,
        a.candidate_id,
        a.status,
        a.created_at,
        j.title as job_title,
        u.first_name,
        u.last_name,
        c.profile_picture,
        CASE 
            WHEN a.status = 'pending' THEN 'En attente'
            WHEN a.status = 'reviewed' THEN 'En cours'
            WHEN a.status = 'accepted' THEN 'Acceptée'
            WHEN a.status = 'rejected' THEN 'Refusée'
        END as status_label,
        CASE 
            WHEN a.status = 'pending' THEN 'warning'
            WHEN a.status = 'reviewed' THEN 'info'
            WHEN a.status = 'accepted' THEN 'success'
            WHEN a.status = 'rejected' THEN 'danger'
        END as status_color
    FROM applications a
    INNER JOIN jobs j ON a.job_id = j.id
    INNER JOIN candidates c ON a.candidate_id = c.id
    INNER JOIN users u ON c.user_id = u.id
    WHERE j.company_id = ?
    ORDER BY a.created_at DESC
    LIMIT 5
");
$stmt->execute([$recruiter['id']]);
$recent_applications = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Recruteur - <?= htmlspecialchars($recruiter['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .stats-card {
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .profile-picture {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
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
                <h1 class="mb-3">Tableau de bord Recruteur</h1>
                <h4 class="text-muted"><?= htmlspecialchars($recruiter['name']) ?></h4>
            </div>
            <div class="col-md-4 text-end">
                <a href="add_job.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Publier une offre
                </a>
                <a href="edit_company.php" class="btn btn-outline-primary ms-2">
                    <i class="bi bi-pencil"></i> Modifier l'entreprise
                </a>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card bg-primary text-white">
                    <div class="card-body">
                        <h6 class="card-title">Offres d'emploi</h6>
                        <h2 class="mb-0"><?= $job_stats['total_jobs'] ?? 0 ?></h2>
                        <small>
                            <?= $job_stats['active_jobs'] ?? 0 ?> actives / 
                            <?= $job_stats['closed_jobs'] ?? 0 ?> fermées
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-success text-white">
                    <div class="card-body">
                        <h6 class="card-title">Candidatures</h6>
                        <h2 class="mb-0"><?= $application_stats['total_applications'] ?? 0 ?></h2>
                        <small>
                            <?= $application_stats['pending_applications'] ?? 0 ?> en attente
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-info text-white">
                    <div class="card-body">
                        <h6 class="card-title">En cours</h6>
                        <h2 class="mb-0"><?= $application_stats['reviewed_applications'] ?? 0 ?></h2>
                        <small>Candidatures en cours d'examen</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-warning text-white">
                    <div class="card-body">
                        <h6 class="card-title">Décisions</h6>
                        <h2 class="mb-0">
                            <?= ($application_stats['accepted_applications'] ?? 0) + ($application_stats['rejected_applications'] ?? 0) ?>
                        </h2>
                        <small>
                            <?= $application_stats['accepted_applications'] ?? 0 ?> acceptées / 
                            <?= $application_stats['rejected_applications'] ?? 0 ?> refusées
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Offres d'emploi récentes -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Offres d'emploi récentes</h5>
                        <a href="manage_jobs.php" class="btn btn-sm btn-outline-primary">
                            Voir tout
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_jobs)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> 
                                Aucune offre d'emploi publiée.
                            </div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($recent_jobs as $job): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?= htmlspecialchars($job['title']) ?></h6>
                                                <small class="text-muted">
                                                    <i class="bi bi-geo-alt"></i> 
                                                    <?= htmlspecialchars($job['location']) ?>
                                                </small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-<?= $job['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                    <?= $job['status'] === 'active' ? 'Active' : 'Fermée' ?>
                                                </span>
                                                <br>
                                                <small class="text-muted">
                                                    <?= $job['application_count'] ?> candidature(s)
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Candidatures récentes -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Candidatures récentes</h5>
                        <a href="manage_applications.php" class="btn btn-sm btn-outline-primary">
                            Voir tout
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_applications)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> 
                                Aucune candidature reçue.
                            </div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($recent_applications as $application): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex align-items-center">
                                            <?php if (!empty($application['profile_picture'])): ?>
                                                <img src="<?= htmlspecialchars($application['profile_picture']) ?>" 
                                                     alt="<?= htmlspecialchars($application['first_name']) ?>" 
                                                     class="profile-picture me-3">
                                            <?php else: ?>
                                                <div class="profile-picture me-3 bg-secondary d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-person text-white"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1">
                                                    <?= htmlspecialchars($application['first_name'] . ' ' . $application['last_name']) ?>
                                                </h6>
                                                <small class="text-muted">
                                                    <?= htmlspecialchars($application['job_title']) ?>
                                                </small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-<?= $application['status_color'] ?>">
                                                    <?= $application['status_label'] ?>
                                                </span>
                                                <br>
                                                <small class="text-muted">
                                                    <?= date('d/m/Y', strtotime($application['created_at'])) ?>
                                                </small>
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