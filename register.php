<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $user_type = $_POST['user_type'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';

    // Validation
    if (empty($email) || empty($password) || empty($confirm_password) || empty($user_type) || empty($first_name) || empty($last_name)) {
        $error = 'Veuillez remplir tous les champs';
    } elseif ($password !== $confirm_password) {
        $error = 'Les mots de passe ne correspondent pas';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email invalide';
    } elseif (strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères';
    } else {
        try {
            // Vérifier si l'email existe déjà
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Cet email est déjà utilisé';
            } else {
                // Créer le compte utilisateur
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (email, password, user_type, first_name, last_name) VALUES (?, ?, ?, ?, ?)");
                
                $pdo->beginTransaction();
                
                $stmt->execute([$email, $hashed_password, $user_type, $first_name, $last_name]);
                $user_id = $pdo->lastInsertId();

                // Créer le profil spécifique selon le type d'utilisateur
                if ($user_type === 'recruiter') {
                    // Créer d'abord une entreprise par défaut pour le recruteur
                    $stmt = $pdo->prepare("INSERT INTO companies (name, description) VALUES (?, ?)");
                    $stmt->execute([$first_name . ' ' . $last_name . ' - Entreprise', 'Description de l\'entreprise']);
                    $company_id = $pdo->lastInsertId();
                    
                    // Puis créer le profil recruteur avec les informations nécessaires
                    $stmt = $pdo->prepare("INSERT INTO recruiters (user_id, company_id, first_name, last_name) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$user_id, $company_id, $first_name, $last_name]);
                } else {
                    // Créer le profil candidat
                    $stmt = $pdo->prepare("INSERT INTO candidates (user_id, first_name, last_name) VALUES (?, ?, ?)");
                    $stmt->execute([$user_id, $first_name, $last_name]);
                }

                $pdo->commit();
                $success = 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Erreur lors de la création du compte : ' . $e->getMessage();
            // Log de l'erreur pour le débogage
            error_log('Erreur inscription : ' . $e->getMessage());
            error_log('Stack trace : ' . $e->getTraceAsString());
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Erreur lors de la création du compte : ' . $e->getMessage();
            // Log de l'erreur pour le débogage
            error_log('Erreur inscription : ' . $e->getMessage());
            error_log('Stack trace : ' . $e->getTraceAsString());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Recrutement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .register-container {
            max-width: 500px;
            margin: 50px auto;
        }
        .error-details {
            margin-top: 10px;
            padding: 10px;
            background-color: #f8d7da;
            border-radius: 5px;
            font-size: 0.9em;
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
            </div>
        </div>
    </nav>

    <!-- Register Form -->
    <div class="container">
        <div class="register-container">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title text-center mb-4">Inscription</h2>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error) ?>
                            <?php if (strpos($error, 'SQLSTATE') !== false): ?>
                                <div class="error-details">
                                    <strong>Détails de l'erreur :</strong><br>
                                    <?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">Prénom</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">Nom</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text">Le mot de passe doit contenir au moins 8 caractères</div>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Type de compte</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="user_type" id="candidate" value="candidate" checked>
                                <label class="form-check-label" for="candidate">
                                    Je suis un candidat
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="user_type" id="recruiter" value="recruiter">
                                <label class="form-check-label" for="recruiter">
                                    Je suis un recruteur
                                </label>
                            </div>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">S'inscrire</button>
                        </div>
                    </form>

                    <div class="text-center mt-3">
                        <p>Déjà un compte ? <a href="login.php">Se connecter</a></p>
                    </div>
                </div>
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