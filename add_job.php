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

// Récupérer la liste des villes
$stmt = $pdo->query("SELECT * FROM cities ORDER BY name");
$cities = $stmt->fetchAll();

// Récupérer la liste des catégories
$stmt = $pdo->prepare("SELECT * FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Traiter la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Démarrer une transaction
        $pdo->beginTransaction();

        // Insérer l'offre d'emploi
        $stmt = $pdo->prepare("
            INSERT INTO jobs (
                company_id, category_id, title, description, requirements,
                location, contract_type, salary_min, salary_max, city_id,
                created_at, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'active')
        ");

        $stmt->execute([
            $company['id'],
            $_POST['category_id'],
            $_POST['title'],
            $_POST['description'],
            $_POST['requirements'],
            $_POST['location'],
            $_POST['contract_type'],
            $_POST['salary_min'] ?: null,
            $_POST['salary_max'] ?: null,
            $_POST['city_id']
        ]);

        $job_id = $pdo->lastInsertId();

        // Valider la transaction
        $pdo->commit();

        // Rediriger vers la page de gestion des offres
        header('Location: manage_jobs.php?success=1');
        exit;

    } catch (Exception $e) {
        // Annuler la transaction en cas d'erreur
        $pdo->rollBack();
        $error = "Une erreur est survenue lors de la création de l'offre d'emploi.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publier une offre - <?= htmlspecialchars($company['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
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
                <h1 class="mb-3">Publier une offre d'emploi</h1>
                <h4 class="text-muted"><?= htmlspecialchars($company['name']) ?></h4>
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
                                <input type="text" class="form-control" name="title" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description *</label>
                                <textarea class="form-control" name="description" rows="5" required></textarea>
                                <div class="form-text">
                                    Décrivez le poste, les responsabilités et les exigences.
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Prérequis</label>
                                <textarea class="form-control" name="requirements" rows="3"></textarea>
                                <div class="form-text">
                                    Liste des compétences et qualifications requises.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <h5 class="mb-3">Détails</h5>
                            <div class="mb-3">
                                <label class="form-label">Catégorie *</label>
                                <select class="form-select select2" name="category_id" required>
                                    <option value="">Sélectionner une catégorie...</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['id'] ?>">
                                            <?= htmlspecialchars($category['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Ville *</label>
                                <select class="form-select select2" name="city_id" required>
                                    <option value="">Sélectionner une ville...</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?= $city['id'] ?>">
                                            <?= htmlspecialchars($city['name']) ?> (<?= $city['postal_code'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Localisation complète</label>
                                <input type="text" class="form-control" name="location" 
                                       placeholder="Ex: 123 rue Example, 75001 Paris">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Type de contrat *</label>
                                <select class="form-select" name="contract_type" required>
                                    <option value="">Sélectionner...</option>
                                    <option value="CDI">CDI</option>
                                    <option value="CDD">CDD</option>
                                    <option value="Stage">Stage</option>
                                    <option value="Alternance">Alternance</option>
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
                                            <input type="number" class="form-control" name="salary_min" min="0">
                                            <span class="input-group-text">€</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Salaire maximum</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" name="salary_max" min="0">
                                            <span class="input-group-text">€</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Boutons -->
                    <div class="d-flex justify-content-end gap-2">
                        <a href="manage_jobs.php" class="btn btn-secondary">
                            Annuler
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i> Publier l'offre
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        // Initialisation de Select2 pour la sélection de ville et catégorie
        $(document).ready(function() {
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
        });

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