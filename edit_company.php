<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est un recruteur
if (!isLoggedIn() || !isRecruiter()) {
    header('Location: login.php');
    exit;
}

// Récupérer les informations de l'entreprise
$stmt = $pdo->prepare("
    SELECT c.* 
    FROM companies c 
    JOIN recruiters r ON c.id = r.company_id 
    WHERE r.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$company = $stmt->fetch();

// Si l'entreprise n'existe pas, rediriger vers la page d'ajout
if (!$company) {
    header('Location: add_company.php');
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
            $stmt = $pdo->prepare("
                UPDATE companies 
                SET name = ?, description = ?, address = ?, website = ?, logo_url = ? 
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $address, $website, $logo_url, $company['id']]);

            $success = 'Entreprise mise à jour avec succès !';
            
            // Recharger les données de l'entreprise
            $stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ?");
            $stmt->execute([$company['id']]);
            $company = $stmt->fetch();
        } catch (Exception $e) {
            $error = 'Une erreur est survenue lors de la mise à jour de l\'entreprise';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier l'entreprise - Recrutement</title>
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
                        <h2 class="card-title text-center mb-4">Modifier l'entreprise</h2>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="name" class="form-label">Nom de l'entreprise *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?= htmlspecialchars($company['name']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description *</label>
                                <textarea class="form-control" id="description" name="description" 
                                          rows="4" required><?= htmlspecialchars($company['description']) ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="address" class="form-label">Adresse *</label>
                                <textarea class="form-control" id="address" name="address" 
                                          rows="2" required><?= htmlspecialchars($company['address'] ?? '') ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Site web</label>
                                <input type="url" class="form-control" name="website_url" 
                                       value="<?= htmlspecialchars($company['website_url'] ?? '') ?>" 
                                       placeholder="https://www.example.com">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">URL du logo</label>
                                <input type="url" class="form-control" name="logo_url" 
                                       value="<?= htmlspecialchars($company['logo_url'] ?? '') ?>" 
                                       placeholder="https://www.example.com/logo.png">
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Mettre à jour l'entreprise</button>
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