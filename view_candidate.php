<?php
require_once 'config.php';

// Fonctions utilitaires pour les statuts
function getStatusColor($status) {
    switch ($status) {
        case 'pending':
            return 'warning';
        case 'reviewed':
            return 'info';
        case 'accepted':
            return 'success';
        case 'rejected':
            return 'danger';
        default:
            return 'secondary';
    }
}

function getStatusLabel($status) {
    switch ($status) {
        case 'pending':
            return 'En attente';
        case 'reviewed':
            return 'En cours';
        case 'accepted':
            return 'Acceptée';
        case 'rejected':
            return 'Refusée';
        default:
            return 'Inconnu';
    }
}

// Vérifier si l'utilisateur est connecté et est un recruteur
if (!isLoggedIn() || !isRecruiter()) {
    header('Location: login.php');
    exit;
}

// Vérifier si l'ID du candidat est fourni
if (!isset($_GET['id'])) {
    header('Location: recruiter_dashboard.php');
    exit;
}

$candidate_id = $_GET['id'];

// Récupérer les informations du candidat
$stmt = $pdo->prepare("
    SELECT c.*, 
           GROUP_CONCAT(DISTINCT cs.skill_name) as skills,
           GROUP_CONCAT(DISTINCT e.company_name) as companies,
           GROUP_CONCAT(DISTINCT e.position) as positions,
           GROUP_CONCAT(DISTINCT e.start_date) as start_dates,
           GROUP_CONCAT(DISTINCT e.end_date) as end_dates,
           GROUP_CONCAT(DISTINCT e.description) as descriptions
    FROM candidates c
    LEFT JOIN candidate_skills cs ON c.id = cs.candidate_id
    LEFT JOIN candidate_experiences e ON c.id = e.candidate_id
    WHERE c.id = ?
    GROUP BY c.id
");
$stmt->execute([$candidate_id]);
$candidate = $stmt->fetch();

// Vérifier si le candidat existe
if (!$candidate) {
    header('Location: recruiter_dashboard.php');
    exit;
}

// Récupérer les candidatures du candidat
$stmt = $pdo->prepare("
    SELECT a.*, j.title as job_title, c.name as company_name
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN companies c ON j.company_id = c.id
    WHERE a.candidate_id = ?
    ORDER BY a.created_at DESC
");
$stmt->execute([$candidate_id]);
$applications = $stmt->fetchAll();

// Récupérer les compétences
$skills = $candidate['skills'] ? explode(',', $candidate['skills']) : [];

// Récupérer les expériences
$experiences = [];
if ($candidate['companies']) {
    $companies = explode(',', $candidate['companies']);
    $positions = explode(',', $candidate['positions']);
    $start_dates = explode(',', $candidate['start_dates']);
    $end_dates = explode(',', $candidate['end_dates']);
    $descriptions = explode(',', $candidate['descriptions']);

    for ($i = 0; $i < count($companies); $i++) {
        $experiences[] = [
            'company' => $companies[$i],
            'position' => $positions[$i],
            'start_date' => $start_dates[$i],
            'end_date' => $end_dates[$i],
            'description' => $descriptions[$i]
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil de <?= htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']) ?> - Recrutement</title>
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
                        <a class="nav-link" href="recruiter_dashboard.php">Tableau de bord</a>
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
            <!-- Informations principales -->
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
                            <?= htmlspecialchars($candidate['current_position'] ?? 'Sans emploi') ?>
                        </p>
                        <div class="d-grid gap-2">
                            <?php if ($candidate['cv_url'] ?? false): ?>
                                <a href="<?= htmlspecialchars($candidate['cv_url']) ?>" 
                                   class="btn btn-primary" 
                                   target="_blank">
                                    <i class="bi bi-file-earmark-text"></i> Voir CV
                                </a>
                            <?php endif; ?>
                            <?php if ($candidate['email'] ?? false): ?>
                                <a href="mailto:<?= htmlspecialchars($candidate['email']) ?>" 
                                   class="btn btn-outline-primary">
                                    <i class="bi bi-envelope"></i> Contacter
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Informations de contact -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h4 class="card-title">Informations de contact</h4>
                        <ul class="list-unstyled">
                            <?php if ($candidate['email'] ?? false): ?>
                                <li class="mb-2">
                                    <i class="bi bi-envelope"></i> 
                                    <?= htmlspecialchars($candidate['email']) ?>
                                </li>
                            <?php endif; ?>
                            <?php if ($candidate['phone'] ?? false): ?>
                                <li class="mb-2">
                                    <i class="bi bi-telephone"></i> 
                                    <?= htmlspecialchars($candidate['phone']) ?>
                                </li>
                            <?php endif; ?>
                            <?php if ($candidate['location'] ?? false): ?>
                                <li class="mb-2">
                                    <i class="bi bi-geo-alt"></i> 
                                    <?= htmlspecialchars($candidate['location']) ?>
                                </li>
                            <?php endif; ?>
                            <?php if ($candidate['linkedin_url'] ?? false): ?>
                                <li class="mb-2">
                                    <i class="bi bi-linkedin"></i> 
                                    <a href="<?= htmlspecialchars($candidate['linkedin_url']) ?>" 
                                       target="_blank">
                                        LinkedIn
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Compétences -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h4 class="card-title">Compétences</h4>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($skills as $skill): ?>
                                <span class="badge bg-primary">
                                    <?= htmlspecialchars($skill) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Détails du profil -->
            <div class="col-md-8">
                <!-- À propos -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h4 class="card-title">À propos</h4>
                        <p class="card-text">
                            <?= nl2br(htmlspecialchars($candidate['about'] ?? 'Aucune description disponible')) ?>
                        </p>
                    </div>
                </div>

                <!-- Expériences -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h4 class="card-title">Expériences</h4>
                        <?php if (empty($experiences)): ?>
                            <p>Aucune expérience renseignée.</p>
                        <?php else: ?>
                            <?php foreach ($experiences as $experience): ?>
                                <div class="mb-4">
                                    <h5><?= htmlspecialchars($experience['position']) ?></h5>
                                    <h6 class="text-muted">
                                        <?= htmlspecialchars($experience['company']) ?>
                                    </h6>
                                    <p class="text-muted">
                                        <?= date('m/Y', strtotime($experience['start_date'])) ?> - 
                                        <?= $experience['end_date'] ? date('m/Y', strtotime($experience['end_date'])) : 'Présent' ?>
                                    </p>
                                    <p><?= nl2br(htmlspecialchars($experience['description'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Candidatures -->
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Candidatures</h4>
                        <?php if (empty($applications)): ?>
                            <p>Aucune candidature.</p>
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
                                        <?php foreach ($applications as $application): ?>
                                            <tr>
                                                <td>
                                                    <a href="job_applications.php?id=<?= $application['job_id'] ?>">
                                                        <?= htmlspecialchars($application['job_title']) ?>
                                                    </a>
                                                </td>
                                                <td><?= htmlspecialchars($application['company_name']) ?></td>
                                                <td>
                                                    <?= date('d/m/Y', strtotime($application['created_at'])) ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= getStatusColor($application['status']) ?>">
                                                        <?= getStatusLabel($application['status']) ?>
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
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 