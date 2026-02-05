<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est un recruteur
if (!isLoggedIn() || !isRecruiter()) {
    header('Location: login.php');
    exit;
}

// Vérifier si le recruteur a déjà une entreprise
$stmt = $pdo->prepare("SELECT company_id FROM recruiters WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$recruiter = $stmt->fetch();

if ($recruiter['company_id']) {
    header('Location: edit_company.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $address = $_POST['address'] ?? '';
    $website = $_POST['website'] ?? '';
    $logo_url = $_POST['logo_url'] ?? '';

    // Validation
    if (empty($name) || empty($description) || empty($address)) {
        $error = 'Veuillez remplir tous les champs obligatoires';
    } else {
        try {
            $pdo->beginTransaction();

            // Créer l'entreprise
            $stmt = $pdo->prepare("
                INSERT INTO companies (name, description, address, website, logo_url) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $description, $address, $website, $logo_url]);
            $company_id = $pdo->lastInsertId();

            // Mettre à jour le recruteur avec l'ID de l'entreprise
            $stmt = $pdo->prepare("UPDATE recruiters SET company_id = ? WHERE user_id = ?");
            $stmt->execute([$company_id, $_SESSION['user_id']]);

            $pdo->commit();
            $success = 'Entreprise ajoutée avec succès !';
            
            // Rediriger vers le tableau de bord après 2 secondes
            header("refresh:2;url=recruiter_dashboard.php");
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Une erreur est survenue lors de l\'ajout de l\'entreprise';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter une entreprise - Recrutement</title>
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
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <h2 class="card-title text-center mb-4">Ajouter votre entreprise</h2>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="name" class="form-label">Nom de l'entreprise *</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="address" class="form-label">Adresse *</label>
                                <textarea class="form-control" id="address" name="address" rows="2" required></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="website" class="form-label">Site web</label>
                                <input type="url" class="form-control" id="website" name="website" 
                                       placeholder="https://www.example.com">
                            </div>

                            <div class="mb-3">
                                <label for="logo_url" class="form-label">URL du logo</label>
                                <input type="url" class="form-control" id="logo_url" name="logo_url" 
                                       placeholder="https://www.example.com/logo.png">
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Ajouter l'entreprise</button>
                                <a href="recruiter_dashboard.php" class="btn btn-outline-secondary">Annuler</a>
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