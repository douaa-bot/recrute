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
$job_id = isset($_GET['job_id']) ? $_GET['job_id'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Construire la requête SQL
$sql = "
    SELECT 
        a.*,
        j.title as job_title,
        j.location as job_location,
        c.first_name,
        c.last_name,
        c.profile_picture,
        c.current_position,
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
    WHERE j.company_id = ?
";
$params = [$company['id']];

if ($status !== 'all') {
    $sql .= " AND a.status = ?";
    $params[] = $status;
}

if ($job_id !== 'all') {
    $sql .= " AND j.id = ?";
    $params[] = $job_id;
}

if ($search) {
    $sql .= " AND (c.first_name LIKE ? OR c.last_name LIKE ? OR j.title LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($date_from) {
    $sql .= " AND DATE(a.created_at) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $sql .= " AND DATE(a.created_at) <= ?";
    $params[] = $date_to;
}

$sql .= " ORDER BY a.created_at DESC";

// Exécuter la requête
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Récupérer les offres d'emploi pour le filtre
$stmt = $pdo->prepare("
    SELECT id, title 
    FROM jobs 
    WHERE company_id = ? 
    ORDER BY title
");
$stmt->execute([$company['id']]);
$jobs = $stmt->fetchAll();

// Traiter la mise à jour du statut
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_id']) && isset($_POST['status'])) {
    $stmt = $pdo->prepare("
        UPDATE applications 
        SET status = ? 
        WHERE id = ? AND job_id IN (
            SELECT id FROM jobs WHERE company_id = ?
        )
    ");
    $stmt->execute([$_POST['status'], $_POST['application_id'], $company['id']]);
    
    // Rediriger pour éviter la soumission multiple du formulaire
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les candidatures - <?= htmlspecialchars($company['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .profile-picture {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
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
                <h1 class="mb-3">Gérer les candidatures</h1>
                <h4 class="text-muted"><?= htmlspecialchars($company['name']) ?></h4>
            </div>
        </div>

        <!-- Filtres -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Rechercher</label>
                        <input type="text" class="form-control" name="search" 
                               value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Nom ou poste...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Statut</label>
                        <select class="form-select" name="status">
                            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tous</option>
                            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>En attente</option>
                            <option value="reviewed" <?= $status === 'reviewed' ? 'selected' : '' ?>>En cours</option>
                            <option value="accepted" <?= $status === 'accepted' ? 'selected' : '' ?>>Acceptées</option>
                            <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Refusées</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Offre d'emploi</label>
                        <select class="form-select" name="job_id">
                            <option value="all" <?= $job_id === 'all' ? 'selected' : '' ?>>Toutes</option>
                            <?php foreach ($jobs as $job): ?>
                                <option value="<?= $job['id'] ?>" <?= $job_id == $job['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($job['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date début</label>
                        <input type="date" class="form-control" name="date_from" 
                               value="<?= htmlspecialchars($date_from) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date fin</label>
                        <input type="date" class="form-control" name="date_to" 
                               value="<?= htmlspecialchars($date_to) ?>">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Liste des candidatures -->
        <?php if (empty($applications)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> 
                Aucune candidature ne correspond à vos critères.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Candidat</th>
                            <th>Poste</th>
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
                                        <img src="<?= $application['profile_picture'] ?: 'https://via.placeholder.com/40' ?>" 
                                             alt="<?= htmlspecialchars($application['first_name']) ?>" 
                                             class="profile-picture me-3">
                                        <div>
                                            <div class="fw-bold">
                                                <?= htmlspecialchars($application['first_name'] . ' ' . $application['last_name']) ?>
                                            </div>
                                            <small class="text-muted">
                                                <?= htmlspecialchars($application['current_position']) ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold">
                                        <?= htmlspecialchars($application['job_title']) ?>
                                    </div>
                                    <small class="text-muted">
                                        <i class="bi bi-geo-alt"></i> 
                                        <?= htmlspecialchars($application['job_location']) ?>
                                    </small>
                                </td>
                                <td>
                                    <?= date('d/m/Y', strtotime($application['created_at'])) ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= date('H:i', strtotime($application['created_at'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $application['status_color'] ?> status-badge">
                                        <?= $application['status_label'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="view_candidate.php?id=<?= $application['candidate_id'] ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> Voir
                                        </a>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-success"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#updateStatusModal<?= $application['id'] ?>">
                                            <i class="bi bi-check2"></i> Mettre à jour
                                        </button>
                                    </div>

                                    <!-- Modal de mise à jour du statut -->
                                    <div class="modal fade" id="updateStatusModal<?= $application['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Mettre à jour le statut</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="application_id" value="<?= $application['id'] ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label">Nouveau statut</label>
                                                            <select class="form-select" name="status" required>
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
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                            Annuler
                                                        </button>
                                                        <button type="submit" class="btn btn-primary">
                                                            Mettre à jour
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 