<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est un recruteur
if (!isLoggedIn() || !isRecruiter()) {
    header('Location: login.php');
    exit;
}

// Vérifier si l'ID de l'offre est fourni
if (!isset($_GET['id'])) {
    header('Location: recruiter_dashboard.php');
    exit;
}

$job_id = $_GET['id'];

// Récupérer les informations de l'offre
$stmt = $pdo->prepare("
    SELECT j.*, c.name as company_name 
    FROM jobs j 
    JOIN companies c ON j.company_id = c.id 
    WHERE j.id = ? AND j.company_id IN (
        SELECT company_id FROM recruiters WHERE user_id = ?
    )
");
$stmt->execute([$job_id, $_SESSION['user_id']]);
$job = $stmt->fetch();

// Vérifier si l'offre existe et appartient au recruteur
if (!$job) {
    header('Location: recruiter_dashboard.php');
    exit;
}

// Récupérer les candidatures
$stmt = $pdo->prepare("
    SELECT a.*, c.first_name, c.last_name, c.email, c.phone, c.cv_url,
           CASE 
               WHEN c.profile_completed = 1 THEN 'Complet'
               ELSE 'Incomplet'
           END as profile_status
    FROM applications a 
    JOIN candidates c ON a.candidate_id = c.id 
    WHERE a.job_id = ? 
    ORDER BY a.created_at DESC
");
$stmt->execute([$job_id]);
$applications = $stmt->fetchAll();

// Traiter le changement de statut
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_id']) && isset($_POST['status'])) {
    $application_id = $_POST['application_id'];
    $status = $_POST['status'];

    try {
        $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ? AND job_id = ?");
        $stmt->execute([$status, $application_id, $job_id]);
        $_SESSION['success_message'] = 'Statut de la candidature mis à jour avec succès.';
        header("Location: job_applications.php?id=$job_id");
        exit;
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Une erreur est survenue lors de la mise à jour du statut.';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidatures - <?= htmlspecialchars($job['title']) ?> - Recrutement</title>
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
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-body">
                        <h2 class="card-title"><?= htmlspecialchars($job['title']) ?></h2>
                        <h6 class="card-subtitle mb-2 text-muted"><?= htmlspecialchars($job['company_name']) ?></h6>
                        <p class="card-text">
                            <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($job['location']) ?><br>
                            <i class="bi bi-briefcase"></i> <?= htmlspecialchars($job['contract_type']) ?>
                        </p>
                    </div>
                </div>

                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($_SESSION['success_message']) ?>
                        <?php unset($_SESSION['success_message']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($_SESSION['error_message']) ?>
                        <?php unset($_SESSION['error_message']); ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <h3 class="card-title mb-4">Candidatures (<?= count($applications) ?>)</h3>

                        <?php if (empty($applications)): ?>
                            <p>Aucune candidature pour le moment.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Candidat</th>
                                            <th>Contact</th>
                                            <th>Profil</th>
                                            <th>Date de candidature</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($applications as $application): ?>
                                            <tr>
                                                <td>
                                                    <?= htmlspecialchars($application['first_name'] . ' ' . $application['last_name']) ?>
                                                </td>
                                                <td>
                                                    <i class="bi bi-envelope"></i> <?= htmlspecialchars($application['email']) ?><br>
                                                    <?php if ($application['phone']): ?>
                                                        <i class="bi bi-telephone"></i> <?= htmlspecialchars($application['phone']) ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $application['profile_status'] === 'Complet' ? 'success' : 'warning' ?>">
                                                        <?= $application['profile_status'] ?>
                                                    </span>
                                                    <?php if ($application['cv_url']): ?>
                                                        <br>
                                                        <a href="<?= htmlspecialchars($application['cv_url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary mt-1">
                                                            <i class="bi bi-file-earmark-text"></i> Voir CV
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= date('d/m/Y H:i', strtotime($application['created_at'])) ?>
                                                </td>
                                                <td>
                                                    <form method="POST" action="" class="d-inline">
                                                        <input type="hidden" name="application_id" value="<?= $application['id'] ?>">
                                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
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
                                                    </form>
                                                </td>
                                                <td>
                                                    <a href="view_candidate.php?id=<?= $application['candidate_id'] ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i> Voir profil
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