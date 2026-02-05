<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est un candidat
if (!isLoggedIn() || !isCandidate()) {
    header('Location: login.php');
    exit;
}

// Vérifier si l'ID de l'offre est fourni
if (!isset($_GET['job_id'])) {
    header('Location: jobs.php');
    exit;
}

// Récupérer les informations de l'offre d'emploi
$stmt = $pdo->prepare("
    SELECT j.*, c.name as company_name, c.logo_url as company_logo,
           ci.name as city_name, ci.postal_code
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    JOIN cities ci ON c.city_id = ci.id
    WHERE j.id = ? AND j.status = 'active'
");
$stmt->execute([$_GET['job_id']]);
$job = $stmt->fetch();

// Vérifier si l'offre existe et est active
if (!$job) {
    $_SESSION['flash_message'] = [
        'message' => 'Cette offre d\'emploi n\'existe pas ou n\'est plus active.',
        'type' => 'danger'
    ];
    header('Location: jobs.php');
    exit;
}

// Vérifier si le candidat a déjà postulé
$stmt = $pdo->prepare("
    SELECT id, status, created_at
    FROM applications
    WHERE job_id = ? AND candidate_id = (
        SELECT id FROM candidates WHERE user_id = ?
    )
");
$stmt->execute([$job['id'], $_SESSION['user_id']]);
$existing_application = $stmt->fetch();

// Récupérer les informations du candidat
$stmt = $pdo->prepare("
    SELECT c.*, u.email, u.first_name, u.last_name,
           el.name as education_level_name,
           ci.name as city_name, ci.postal_code
    FROM candidates c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN education_levels el ON c.education_level_id = el.id
    LEFT JOIN cities ci ON c.city_id = ci.id
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$candidate = $stmt->fetch();

// Récupérer les compétences du candidat
$stmt = $pdo->prepare("
    SELECT skill_name, level
    FROM candidate_skills
    WHERE candidate_id = ?
    ORDER BY skill_name
");
$stmt->execute([$candidate['id']]);
$skills = $stmt->fetchAll();

// Traiter la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Vérifier si le candidat a déjà postulé
        if ($existing_application) {
            throw new Exception('Vous avez déjà postulé à cette offre.');
        }

        // Insérer la candidature
        $stmt = $pdo->prepare("
            INSERT INTO applications (
                job_id, candidate_id, cover_letter, resume_path, status
            ) VALUES (?, ?, ?, ?, 'pending')
        ");

        // Gérer le CV
        $resume_path = null;
        if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/resumes/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_extension = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));
            $file_name = uniqid('resume_') . '.' . $file_extension;
            $target_path = $upload_dir . $file_name;

            if (move_uploaded_file($_FILES['resume']['tmp_name'], $target_path)) {
                $resume_path = $target_path;
            } else {
                throw new Exception('Erreur lors de l\'upload du CV.');
            }
        }

        $stmt->execute([
            $job['id'],
            $candidate['id'],
            $_POST['cover_letter'],
            $resume_path
        ]);

        $pdo->commit();

        $_SESSION['flash_message'] = [
            'message' => 'Votre candidature a été envoyée avec succès.',
            'type' => 'success'
        ];
        header('Location: applications.php');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['flash_message'] = [
            'message' => 'Erreur lors de l\'envoi de la candidature : ' . $e->getMessage(),
            'type' => 'danger'
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Postuler - <?= htmlspecialchars($job['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .company-logo {
            max-width: 150px;
            max-height: 75px;
            object-fit: contain;
        }
        .skill-badge {
            font-size: 0.9rem;
            margin: 0.2rem;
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
        <div class="row">
            <div class="col-md-8 mx-auto">
                <?php if ($existing_application): ?>
                    <div class="alert alert-info">
                        <h4 class="alert-heading">
                            <i class="bi bi-info-circle"></i> Candidature déjà envoyée
                        </h4>
                        <p>
                            Vous avez déjà postulé à cette offre le 
                            <?= date('d/m/Y', strtotime($existing_application['created_at'])) ?>.
                            <br>
                            Statut : 
                            <span class="badge bg-<?= $existing_application['status'] === 'pending' ? 'warning' : 
                                                   ($existing_application['status'] === 'reviewed' ? 'info' : 
                                                   ($existing_application['status'] === 'accepted' ? 'success' : 'danger')) ?>">
                                <?= $existing_application['status'] === 'pending' ? 'En attente' : 
                                   ($existing_application['status'] === 'reviewed' ? 'En cours' : 
                                   ($existing_application['status'] === 'accepted' ? 'Acceptée' : 'Refusée')) ?>
                            </span>
                        </p>
                        <hr>
                        <p class="mb-0">
                            <a href="applications.php" class="btn btn-primary">
                                <i class="bi bi-list"></i> Voir mes candidatures
                            </a>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <?php if ($job['company_logo']): ?>
                                    <img src="<?= htmlspecialchars($job['company_logo']) ?>" 
                                         alt="Logo <?= htmlspecialchars($job['company_name']) ?>" 
                                         class="company-logo me-3">
                                <?php endif; ?>
                                <div>
                                    <h2 class="card-title mb-1"><?= htmlspecialchars($job['title']) ?></h2>
                                    <h5 class="text-muted mb-0"><?= htmlspecialchars($job['company_name']) ?></h5>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <p class="mb-1">
                                        <i class="bi bi-geo-alt"></i>
                                        <?= htmlspecialchars($job['city_name']) ?> (<?= htmlspecialchars($job['postal_code']) ?>)
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1">
                                        <i class="bi bi-briefcase"></i>
                                        <?= htmlspecialchars($job['contract_type']) ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1">
                                        <i class="bi bi-graph-up"></i>
                                        <?= htmlspecialchars($job['experience_level']) ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1">
                                        <i class="bi bi-currency-euro"></i>
                                        <?= number_format($job['salary_min'], 0, ',', ' ') ?> - 
                                        <?= number_format($job['salary_max'], 0, ',', ' ') ?> €
                                    </p>
                                </div>
                            </div>

                            <h5 class="mb-3">Description du poste</h5>
                            <p class="mb-4"><?= nl2br(htmlspecialchars($job['description'])) ?></p>

                            <h5 class="mb-3">Compétences requises</h5>
                            <div class="mb-4">
                                <?php foreach (explode(',', $job['required_skills']) as $skill): ?>
                                    <span class="badge bg-primary skill-badge">
                                        <?= htmlspecialchars(trim($skill)) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title mb-0">Postuler à cette offre</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="mb-4">
                                    <label for="cover_letter" class="form-label">Lettre de motivation</label>
                                    <textarea class="form-control" id="cover_letter" name="cover_letter" 
                                              rows="5" required></textarea>
                                    <div class="form-text">
                                        Présentez-vous et expliquez pourquoi vous êtes intéressé par ce poste.
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="resume" class="form-label">CV</label>
                                    <input type="file" class="form-control" id="resume" name="resume" 
                                           accept=".pdf,.doc,.docx" required>
                                    <div class="form-text">
                                        Formats acceptés : PDF, DOC, DOCX. Taille maximale : 5 Mo.
                                    </div>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-send"></i> Envoyer ma candidature
                                    </button>
                                    <a href="jobs.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-lg"></i> Annuler
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 