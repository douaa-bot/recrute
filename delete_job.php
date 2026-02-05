<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est un recruteur
if (!isLoggedIn() || !isRecruiter()) {
    header('Location: login.php');
    exit;
}

// Vérifier si l'ID de l'offre est fourni
if (!isset($_GET['id'])) {
    header('Location: manage_jobs.php');
    exit;
}

$job_id = $_GET['id'];

// Récupérer les informations de l'offre et vérifier qu'elle appartient au recruteur
$stmt = $pdo->prepare("
    SELECT j.*, c.name as company_name
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    JOIN recruiters r ON c.id = r.company_id
    WHERE j.id = ? AND r.id = ?
");
$stmt->execute([$job_id, $_SESSION['user_id']]);
$job = $stmt->fetch();

if (!$job) {
    header('Location: manage_jobs.php');
    exit;
}

// Traiter la confirmation de suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    try {
        // Démarrer une transaction
        $pdo->beginTransaction();

        // Supprimer les candidatures associées
        $stmt = $pdo->prepare("DELETE FROM applications WHERE job_id = ?");
        $stmt->execute([$job_id]);

        // Supprimer l'offre d'emploi
        $stmt = $pdo->prepare("DELETE FROM jobs WHERE id = ? AND company_id = ?");
        $stmt->execute([$job_id, $job['company_id']]);

        // Valider la transaction
        $pdo->commit();

        // Rediriger vers la page de gestion des offres
        header('Location: manage_jobs.php?deleted=1');
        exit;

    } catch (Exception $e) {
        // Annuler la transaction en cas d'erreur
        $pdo->rollBack();
        $error = "Une erreur est survenue lors de la suppression de l'offre d'emploi.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supprimer l'offre - <?= htmlspecialchars($job['company_name']) ?></title>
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
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <h2 class="card-title text-center mb-4">Confirmer la suppression</h2>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle"></i> 
                                <?= $error ?>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-warning">
                            <h4 class="alert-heading">
                                <i class="bi bi-exclamation-triangle"></i> Attention !
                            </h4>
                            <p>Vous êtes sur le point de supprimer l'offre d'emploi suivante :</p>
                            <hr>
                            <p class="mb-0">
                                <strong>Titre :</strong> <?= htmlspecialchars($job['title']) ?><br>
                                <strong>Entreprise :</strong> <?= htmlspecialchars($job['company_name']) ?><br>
                                <strong>Localisation :</strong> <?= htmlspecialchars($job['location']) ?>
                            </p>
                        </div>

                        <div class="alert alert-danger">
                            <p class="mb-0">
                                <i class="bi bi-info-circle"></i> 
                                Cette action est irréversible. Toutes les candidatures associées à cette offre seront également supprimées.
                            </p>
                        </div>

                        <form method="POST" class="text-center">
                            <div class="d-flex justify-content-center gap-2">
                                <a href="manage_jobs.php" class="btn btn-secondary">
                                    <i class="bi bi-x-lg"></i> Annuler
                                </a>
                                <button type="submit" name="confirm" class="btn btn-danger">
                                    <i class="bi bi-trash"></i> Confirmer la suppression
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 