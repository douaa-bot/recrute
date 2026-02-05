<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est un recruteur
if (!isLoggedIn() || !isRecruiter()) {
    header('Location: login.php');
    exit;
}

// Vérifier si l'ID de la candidature est fourni
if (!isset($_GET['id'])) {
    header('Location: manage_applications.php');
    exit;
}

// Récupérer les informations de l'entreprise
$stmt = $pdo->prepare("
    SELECT c.*, r.first_name, r.last_name, r.email, r.phone
    FROM companies c
    JOIN recruiters r ON c.id = r.company_id
    WHERE r.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$company = $stmt->fetch();

// Récupérer les détails de la candidature
$stmt = $pdo->prepare("
    SELECT 
        a.*,
        j.title as job_title,
        j.description as job_description,
        j.location as job_location,
        j.contract_type,
        j.experience_level,
        j.salary_min,
        j.salary_max,
        c.first_name,
        c.last_name,
        c.email as candidate_email,
        c.phone as candidate_phone,
        c.profile_picture,
        c.current_position,
        c.birth_date,
        c.address,
        c.city,
        c.postal_code,
        c.country,
        c.linkedin_url,
        c.portfolio_url,
        c.cover_letter,
        c.resume_path,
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
    JOIN candidates c ON a.candidate_id = c.id
    WHERE a.id = ? AND j.company_id = ?
");
$stmt->execute([$_GET['id'], $company['id']]);
$application = $stmt->fetch();

// Vérifier si la candidature existe et appartient à l'entreprise
if (!$application) {
    header('Location: manage_applications.php');
    exit;
}

// Récupérer les compétences du candidat
$stmt = $pdo->prepare("
    SELECT skill_name, level
    FROM candidate_skills
    WHERE candidate_id = ?
    ORDER BY skill_name
");
$stmt->execute([$application['candidate_id']]);
$skills = $stmt->fetchAll();

// Récupérer les expériences du candidat
$stmt = $pdo->prepare("
    SELECT *
    FROM experiences
    WHERE candidate_id = ?
    ORDER BY start_date DESC
");
$stmt->execute([$application['candidate_id']]);
$experiences = $stmt->fetchAll();

// Traiter la mise à jour du statut
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $stmt = $pdo->prepare("
        UPDATE applications 
        SET status = ? 
        WHERE id = ? AND job_id IN (
            SELECT id FROM jobs WHERE company_id = ?
        )
    ");
    $stmt->execute([$_POST['status'], $application['id'], $company['id']]);
    
    // Rediriger pour éviter la soumission multiple du formulaire
    header('Location: view_application.php?id=' . $application['id']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidature - <?= htmlspecialchars($application['first_name'] . ' ' . $application['last_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .profile-picture {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
        }
        .skill-badge {
            font-size: 0.9rem;
            margin: 0.2rem;
        }
        .experience-card {
            transition: transform 0.2s;
        }
        .experience-card:hover {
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
                <h1 class="mb-3">
                    Candidature de <?= htmlspecialchars($application['first_name'] . ' ' . $application['last_name']) ?>
                </h1>
                <h4 class="text-muted">
                    <?= htmlspecialchars($application['job_title']) ?> - 
                    <?= htmlspecialchars($company['name']) ?>
                </h4>
            </div>
            <div class="col-md-4 text-end">
                <a href="manage_applications.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Retour aux candidatures
                </a>
            </div>
        </div>

        <div class="row">
            <!-- Informations du candidat -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <img src="<?= $application['profile_picture'] ?: 'assets/img/default-profile.png' ?>" 
                             alt="Photo de profil" class="profile-picture mb-3">
                        <h3><?= htmlspecialchars($application['first_name'] . ' ' . $application['last_name']) ?></h3>
                        <p class="text-muted"><?= htmlspecialchars($application['current_position']) ?></p>
                        
                        <div class="d-grid gap-2">
                            <a href="mailto:<?= htmlspecialchars($application['candidate_email']) ?>" 
                               class="btn btn-outline-primary">
                                <i class="bi bi-envelope"></i> Contacter
                            </a>
                            <?php if ($application['linkedin_url']): ?>
                                <a href="<?= htmlspecialchars($application['linkedin_url']) ?>" 
                                   class="btn btn-outline-primary" target="_blank">
                                    <i class="bi bi-linkedin"></i> LinkedIn
                                </a>
                            <?php endif; ?>
                            <?php if ($application['portfolio_url']): ?>
                                <a href="<?= htmlspecialchars($application['portfolio_url']) ?>" 
                                   class="btn btn-outline-primary" target="_blank">
                                    <i class="bi bi-globe"></i> Portfolio
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Informations de contact -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informations de contact</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2">
                                <i class="bi bi-envelope"></i>
                                <?= htmlspecialchars($application['candidate_email']) ?>
                            </li>
                            <li class="mb-2">
                                <i class="bi bi-telephone"></i>
                                <?= htmlspecialchars($application['candidate_phone']) ?>
                            </li>
                            <li class="mb-2">
                                <i class="bi bi-geo-alt"></i>
                                <?= htmlspecialchars($application['address']) ?><br>
                                <?= htmlspecialchars($application['postal_code'] . ' ' . $application['city']) ?><br>
                                <?= htmlspecialchars($application['country']) ?>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Compétences -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Compétences</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($skills as $skill): ?>
                            <span class="badge bg-primary skill-badge">
                                <?= htmlspecialchars($skill['skill_name']) ?>
                                <small>(<?= htmlspecialchars($skill['level']) ?>)</small>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Détails de la candidature -->
            <div class="col-md-8">
                <!-- Statut et actions -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h5 class="mb-0">Statut de la candidature</h5>
                                <span class="badge bg-<?= $application['status_color'] ?>">
                                    <?= $application['status_label'] ?>
                                </span>
                            </div>
                            <div class="col-md-6 text-end">
                                <form method="POST" class="d-inline">
                                    <select name="status" class="form-select d-inline-block w-auto">
                                        <option value="pending" <?= $application['status'] === 'pending' ? 'selected' : '' ?>>
                                            En attente
                                        </option>
                                        <option value="reviewed" <?= $application['status'] === 'reviewed' ? 'selected' : '' ?>>
                                            En cours
                                        </option>
                                        <option value="accepted" <?= $application['status'] === 'accepted' ? 'selected' : '' ?>>
                                            Acceptée
                                        </option>
                                        <option value="rejected" <?= $application['status'] === 'rejected' ? 'selected' : '' ?>>
                                            Refusée
                                        </option>
                                    </select>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-lg"></i> Mettre à jour
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lettre de motivation -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Lettre de motivation</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($application['cover_letter']): ?>
                            <p class="mb-0"><?= nl2br(htmlspecialchars($application['cover_letter'])) ?></p>
                        <?php else: ?>
                            <p class="text-muted mb-0">Aucune lettre de motivation fournie.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CV -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">CV</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($application['resume_path']): ?>
                            <a href="<?= htmlspecialchars($application['resume_path']) ?>" 
                               class="btn btn-primary" target="_blank">
                                <i class="bi bi-file-earmark-text"></i> Télécharger le CV
                            </a>
                        <?php else: ?>
                            <p class="text-muted mb-0">Aucun CV fourni.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Expériences -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Expériences professionnelles</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($experiences)): ?>
                            <p class="text-muted mb-0">Aucune expérience renseignée.</p>
                        <?php else: ?>
                            <?php foreach ($experiences as $experience): ?>
                                <div class="card experience-card mb-3">
                                    <div class="card-body">
                                        <h5 class="card-title">
                                            <?= htmlspecialchars($experience['title']) ?>
                                        </h5>
                                        <h6 class="card-subtitle mb-2 text-muted">
                                            <?= htmlspecialchars($experience['company']) ?>
                                        </h6>
                                        <p class="card-text">
                                            <?= nl2br(htmlspecialchars($experience['description'])) ?>
                                        </p>
                                        <small class="text-muted">
                                            <?= date('d/m/Y', strtotime($experience['start_date'])) ?> - 
                                            <?= $experience['end_date'] ? date('d/m/Y', strtotime($experience['end_date'])) : 'Présent' ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 