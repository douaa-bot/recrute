<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est un candidat
if (!isLoggedIn() || !isCandidate()) {
    header('Location: login.php');
    exit;
}

// Récupérer les informations du candidat
$query = "
    SELECT c.*, 
    GROUP_CONCAT(DISTINCT cs.skill_name) as skills,
    (SELECT COUNT(*) FROM applications a WHERE a.candidate_id = c.id) as applications_count,
    (SELECT COUNT(*) FROM applications a WHERE a.candidate_id = c.id AND a.status = 'accepted') as accepted_count
    FROM candidates c
    LEFT JOIN candidate_skills cs ON c.id = cs.candidate_id
    WHERE c.user_id = ?
    GROUP BY c.id
";
$stmt = $pdo->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$candidate = $stmt->fetch();

// Si le candidat n'existe pas, rediriger vers la page de profil
if (!$candidate) {
    header('Location: edit_profile.php');
    exit;
}

// Récupérer les candidatures récentes
$stmt = $pdo->prepare("
    SELECT a.*, j.title as job_title, c.name as company_name,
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
    LIMIT 5
");
$stmt->execute([$candidate['id']]);
$recent_applications = $stmt->fetchAll();

// Récupérer les offres recommandées
$stmt = $pdo->prepare("
    SELECT j.*, c.name as company_name, c.logo_url,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) as applications_count
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE j.status = 'active'
    AND j.id NOT IN (
        SELECT job_id FROM applications WHERE candidate_id = ?
    )
    ORDER BY j.created_at DESC
    LIMIT 3
");
$stmt->execute([$candidate['id']]);
$recommended_jobs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Candidat - Recrutement</title>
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
                        <a class="nav-link active" href="candidate_dashboard.php">Tableau de bord</a>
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
            <!-- Profil -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <img src="<?= $candidate['profile_picture'] ?: 'https://via.placeholder.com/150' ?>" 
                             class="rounded-circle mb-3" 
                             alt="Photo de profil"
                             style="width: 150px; height: 150px; object-fit: cover;">
                        <h3 class="card-title">
                            <?= htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']) ?>
                        </h3>
                        <p class="text-muted">
                            <?= htmlspecialchars($candidate['current_position'] ?: 'Sans emploi') ?>
                        </p>
                        <div class="d-grid gap-2">
                            <a href="edit_profile.php" class="btn btn-primary">
                                <i class="bi bi-pencil"></i> Modifier le profil
                            </a>
                            <?php if ($candidate['cv_url']): ?>
                                <a href="<?= htmlspecialchars($candidate['cv_url']) ?>" 
                                   class="btn btn-outline-primary" 
                                   target="_blank">
                                    <i class="bi bi-file-earmark-text"></i> Voir mon CV
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Statistiques -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h4 class="card-title">Statistiques</h4>
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <h5 class="mb-0"><?= $candidate['applications_count'] ?></h5>
                                <small class="text-muted">Candidatures</small>
                            </div>
                            <div class="col-6 mb-3">
                                <h5 class="mb-0"><?= $candidate['accepted_count'] ?></h5>
                                <small class="text-muted">Acceptées</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Compétences -->
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Compétences</h4>
                        <div class="d-flex flex-wrap gap-2">
                            <?php 
                            $skills = $candidate['skills'] ? explode(',', $candidate['skills']) : [];
                            foreach ($skills as $skill): 
                            ?>
                                <span class="badge bg-primary">
                                    <?= htmlspecialchars($skill) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contenu principal -->
            <div class="col-md-8">
                <!-- Candidatures récentes -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title mb-0">Candidatures récentes</h4>
                            <a href="applications.php" class="btn btn-outline-primary btn-sm">
                                Voir toutes
                            </a>
                        </div>

                        <?php if (empty($recent_applications)): ?>
                            <p class="text-muted">Aucune candidature pour le moment.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Offre</th>
                                            <th>Entreprise</th>
                                            <th>Date</th>
                                            <th>Statut</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_applications as $application): ?>
                                            <tr>
                                                <td>
                                                    <a href="job_details.php?id=<?= $application['job_id'] ?>">
                                                        <?= htmlspecialchars($application['job_title']) ?>
                                                    </a>
                                                </td>
                                                <td><?= htmlspecialchars($application['company_name']) ?></td>
                                                <td>
                                                    <?= date('d/m/Y', strtotime($application['created_at'])) ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $application['status_color'] ?>">
                                                        <?= $application['status_label'] ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Offres recommandées -->
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title mb-4">Offres recommandées</h4>

                        <?php if (empty($recommended_jobs)): ?>
                            <p class="text-muted">Aucune offre recommandée pour le moment.</p>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($recommended_jobs as $job): ?>
                                    <div class="col-md-4 mb-4">
                                        <div class="card h-100">
                                            <div class="card-body">
                                                <div class="d-flex align-items-center mb-3">
                                                    <img src="<?= $job['logo_url'] ?: 'https://via.placeholder.com/50' ?>" 
                                                         alt="<?= htmlspecialchars($job['company_name']) ?>" 
                                                         class="me-2" 
                                                         style="width: 40px; height: 40px; object-fit: contain;">
                                                    <div>
                                                        <h6 class="card-title mb-0">
                                                            <?= htmlspecialchars($job['title']) ?>
                                                        </h6>
                                                        <small class="text-muted">
                                                            <?= htmlspecialchars($job['company_name']) ?>
                                                        </small>
                                                    </div>
                                                </div>
                                                <p class="card-text small">
                                                    <?= nl2br(htmlspecialchars(substr($job['description'], 0, 100) . '...')) ?>
                                                </p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="badge bg-primary">
                                                        <i class="bi bi-geo-alt"></i> 
                                                        <?= htmlspecialchars($job['location']) ?>
                                                    </span>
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