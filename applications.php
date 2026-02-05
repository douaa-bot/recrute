<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est un candidat
if (!isLoggedIn() || !isCandidate()) {
    header('Location: login.php');
    exit;
}

// Récupérer les candidatures du candidat
$stmt = $pdo->prepare("
    SELECT a.*, j.title as job_title, j.location as job_location,
           c.name as company_name, c.logo_url,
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
    JOIN jobs j ON a.job_id = j.id
    JOIN companies c ON j.company_id = c.id
    WHERE a.candidate_id = ?
    ORDER BY a.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$applications = $stmt->fetchAll();

// Compter les candidatures par statut
$status_counts = [
    'total' => count($applications),
    'pending' => 0,
    'reviewed' => 0,
    'accepted' => 0,
    'rejected' => 0
];

foreach ($applications as $application) {
    $status_counts[$application['status']]++;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes candidatures - Recrutement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .company-logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
        }
        .status-badge {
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
                    <li class="nav-item">
                        <a class="nav-link" href="candidate_dashboard.php">Tableau de bord</a>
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
            <div class="col-md-8 mx-auto">
                <div class="card">
                    <div class="card-body">
                        <h2 class="card-title mb-4">Mes candidatures</h2>

                        <!-- Statistiques -->
                        <div class="row mb-4">
                            <div class="col-md-3 col-6 mb-3">
                                <div class="card bg-primary text-white">
                                    <div class="card-body text-center">
                                        <h3 class="mb-0"><?= $status_counts['total'] ?></h3>
                                        <small>Total</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-6 mb-3">
                                <div class="card bg-warning text-dark">
                                    <div class="card-body text-center">
                                        <h3 class="mb-0"><?= $status_counts['pending'] ?></h3>
                                        <small>En attente</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-6 mb-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body text-center">
                                        <h3 class="mb-0"><?= $status_counts['reviewed'] ?></h3>
                                        <small>En cours</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 col-6 mb-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body text-center">
                                        <h3 class="mb-0"><?= $status_counts['accepted'] ?></h3>
                                        <small>Acceptées</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Liste des candidatures -->
                        <?php if (empty($applications)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> 
                                Vous n'avez pas encore postulé à des offres d'emploi.
                                <a href="jobs.php" class="alert-link">Voir les offres disponibles</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Offre</th>
                                            <th>Entreprise</th>
                                            <th>Date</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($applications as $application): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?= $application['logo_url'] ?: 'https://via.placeholder.com/50' ?>" 
                                                             alt="<?= htmlspecialchars($application['company_name']) ?>" 
                                                             class="company-logo me-2">
                                                        <div>
                                                            <div class="fw-bold">
                                                                <?= htmlspecialchars($application['job_title']) ?>
                                                            </div>
                                                            <small class="text-muted">
                                                                <i class="bi bi-geo-alt"></i> 
                                                                <?= htmlspecialchars($application['job_location']) ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?= htmlspecialchars($application['company_name']) ?></td>
                                                <td>
                                                    <?= date('d/m/Y', strtotime($application['created_at'])) ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $application['status_color'] ?> status-badge">
                                                        <?= $application['status_label'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="job_details.php?id=<?= $application['job_id'] ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i> Voir
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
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