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

// Traiter la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Démarrer une transaction
        $pdo->beginTransaction();

        // Mettre à jour l'offre d'emploi
        $stmt = $pdo->prepare("
            UPDATE jobs SET
                title = ?,
                description = ?,
                location = ?,
                contract_type = ?,
                experience_level = ?,
                salary_min = ?,
                salary_max = ?,
                skills_required = ?,
                status = ?
            WHERE id = ? AND company_id = ?
        ");

        $stmt->execute([
            $_POST['title'],
            $_POST['description'],
            $_POST['location'],
            $_POST['contract_type'],
            $_POST['experience_level'],
            $_POST['salary_min'] ?: null,
            $_POST['salary_max'] ?: null,
            $_POST['skills_required'],
            $_POST['status'],
            $job_id,
            $job['company_id']
        ]);

        // Valider la transaction
        $pdo->commit();

        // Rediriger vers la page de gestion des offres
        header('Location: manage_jobs.php?success=1');
        exit;

    } catch (Exception $e) {
        // Annuler la transaction en cas d'erreur
        $pdo->rollBack();
        $error = "Une erreur est survenue lors de la modification de l'offre d'emploi.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier l'offre - <?= htmlspecialchars($job['company_name']) ?></title>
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
        <!-- En-tête -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h1 class="mb-3">Modifier l'offre d'emploi</h1>
                <h4 class="text-muted"><?= htmlspecialchars($job['company_name']) ?></h4>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> 
                <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- Formulaire -->
        <div class="card">
            <div class="card-body">
                <form method="POST" class="needs-validation" novalidate>
                    <!-- Informations principales -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <h5 class="mb-3">Informations principales</h5>
                            <div class="mb-3">
                                <label class="form-label">Titre du poste *</label>
                                <input type="text" class="form-control" name="title" 
                                       value="<?= htmlspecialchars($job['title']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description *</label>
                                <textarea class="form-control" name="description" rows="5" required><?= htmlspecialchars($job['description']) ?></textarea>
                                <div class="form-text">
                                    Décrivez le poste, les responsabilités et les exigences.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <h5 class="mb-3">Détails</h5>
                            <div class="mb-3">
                                <label class="form-label">Localisation *</label>
                                <input type="text" class="form-control" name="location" 
                                       value="<?= htmlspecialchars($job['location']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Type de contrat *</label>
                                <select class="form-select" name="contract_type" required>
                                    <option value="">Sélectionner...</option>
                                    <option value="CDI" <?= $job['contract_type'] === 'CDI' ? 'selected' : '' ?>>CDI</option>
                                    <option value="CDD" <?= $job['contract_type'] === 'CDD' ? 'selected' : '' ?>>CDD</option>
                                    <option value="Stage" <?= $job['contract_type'] === 'Stage' ? 'selected' : '' ?>>Stage</option>
                                    <option value="Alternance" <?= $job['contract_type'] === 'Alternance' ? 'selected' : '' ?>>Alternance</option>
                                    <option value="Freelance" <?= $job['contract_type'] === 'Freelance' ? 'selected' : '' ?>>Freelance</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Niveau d'expérience *</label>
                                <select class="form-select" name="experience_level" required>
                                    <option value="">Sélectionner...</option>
                                    <option value="Débutant" <?= $job['experience_level'] === 'Débutant' ? 'selected' : '' ?>>Débutant</option>
                                    <option value="Junior" <?= $job['experience_level'] === 'Junior' ? 'selected' : '' ?>>Junior (1-3 ans)</option>
                                    <option value="Intermédiaire" <?= $job['experience_level'] === 'Intermédiaire' ? 'selected' : '' ?>>Intermédiaire (3-5 ans)</option>
                                    <option value="Senior" <?= $job['experience_level'] === 'Senior' ? 'selected' : '' ?>>Senior (5-10 ans)</option>
                                    <option value="Expert" <?= $job['experience_level'] === 'Expert' ? 'selected' : '' ?>>Expert (10+ ans)</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Statut *</label>
                                <select class="form-select" name="status" required>
                                    <option value="active" <?= $job['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="closed" <?= $job['status'] === 'closed' ? 'selected' : '' ?>>Fermée</option>
                                    <option value="draft" <?= $job['status'] === 'draft' ? 'selected' : '' ?>>Brouillon</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Salaire -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="mb-3">Salaire</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Salaire minimum</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" name="salary_min" min="0"
                                                   value="<?= $job['salary_min'] ?>">
                                            <span class="input-group-text">€</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Salaire maximum</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" name="salary_max" min="0"
                                                   value="<?= $job['salary_max'] ?>">
                                            <span class="input-group-text">€</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Compétences requises -->
                    <div class="mb-4">
                        <h5 class="mb-3">Compétences requises</h5>
                        <div class="mb-3">
                            <textarea class="form-control" name="skills_required" rows="3" 
                                      placeholder="Listez les compétences requises, séparées par des virgules"><?= htmlspecialchars($job['skills_required']) ?></textarea>
                            <div class="form-text">
                                Exemple : PHP, MySQL, JavaScript, React, Git
                            </div>
                        </div>
                    </div>

                    <!-- Boutons -->
                    <div class="d-flex justify-content-end gap-2">
                        <a href="manage_jobs.php" class="btn btn-secondary">
                            Annuler
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i> Enregistrer les modifications
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validation des formulaires Bootstrap
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()
    </script>
</body>
</html> 