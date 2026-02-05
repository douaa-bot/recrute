<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Récupérer les informations de l'utilisateur
$stmt = $pdo->prepare("
    SELECT u.*, c.*, e.name as education_level_name, ci.name as city_name
    FROM users u
    LEFT JOIN candidates c ON u.id = c.user_id
    LEFT JOIN education_levels e ON c.education_level_id = e.id
    LEFT JOIN cities ci ON c.city_id = ci.id
    WHERE u.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Si l'utilisateur n'existe pas, rediriger vers la page de connexion
if (!$user) {
    header('Location: login.php');
    exit;
}

// Récupérer les compétences du candidat
$stmt = $pdo->prepare("
    SELECT skill_name, level 
    FROM candidate_skills 
    WHERE candidate_id = ?
");
$stmt->execute([$user['id']]);
$skills = $stmt->fetchAll();

// Récupérer les expériences professionnelles
$stmt = $pdo->prepare("
    SELECT * FROM candidate_experiences 
    WHERE candidate_id = ? 
    ORDER BY start_date DESC
");
$stmt->execute([$user['id']]);
$experiences = $stmt->fetchAll();

// Récupérer les formations
$stmt = $pdo->prepare("
    SELECT * FROM candidate_education 
    WHERE candidate_id = ? 
    ORDER BY start_date DESC
");
$stmt->execute([$user['id']]);
$education = $stmt->fetchAll();

// Récupérer les villes et niveaux d'études
$stmt = $pdo->prepare("SELECT id, name, postal_code FROM cities ORDER BY name");
$stmt->execute();
$cities = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM education_levels ORDER BY name");
$stmt->execute();
$education_levels = $stmt->fetchAll();

// Traiter le formulaire de mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Validation des champs obligatoires
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($first_name) || empty($last_name) || empty($email)) {
            throw new Exception("Les champs Prénom, Nom et Email sont obligatoires");
        }

        // Mettre à jour les informations de l'utilisateur
        $stmt = $pdo->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, email = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $first_name,
            $last_name,
            $email,
            $_SESSION['user_id']
        ]);

        // Mettre à jour ou insérer les informations du candidat
        if ($user['id']) {
            $stmt = $pdo->prepare("
                UPDATE candidates 
                SET birth_date = ?, address = ?, city_id = ?, education_level_id = ?,
                    current_position = ?, linkedin_url = ?, portfolio_url = ?,
                    profile_picture = ?, cv_url = ?
                WHERE user_id = ?
            ");
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO candidates 
                (user_id, birth_date, address, city_id, education_level_id,
                 current_position, linkedin_url, portfolio_url, profile_picture, cv_url)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
        }

        // Gérer l'upload de la photo de profil
        $profile_picture = $user['profile_picture'] ?? null;
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/profiles/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
            $new_filename = uniqid() . '.' . $file_extension;
            $target_path = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_path)) {
                $profile_picture = $target_path;
            }
        }

        // Gestion du téléchargement du CV
        $cv_url = $user['cv_url'] ?? null;
        if (isset($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
            $cv_dir = 'uploads/cvs/';
            if (!file_exists($cv_dir)) {
                mkdir($cv_dir, 0777, true);
            }
            
            $cv_extension = strtolower(pathinfo($_FILES['cv']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'doc', 'docx'];
            
            if (!in_array($cv_extension, $allowed_extensions)) {
                throw new Exception("Format de CV non supporté. Formats acceptés : PDF, DOC, DOCX");
            } else {
                $cv_filename = uniqid() . '_' . $_FILES['cv']['name'];
                $cv_path = $cv_dir . $cv_filename;
                
                if (move_uploaded_file($_FILES['cv']['tmp_name'], $cv_path)) {
                    // Supprimer l'ancien CV s'il existe
                    if (!empty($user['cv_url'])) {
                        $old_cv_path = $user['cv_url'];
                        if (file_exists($old_cv_path)) {
                            unlink($old_cv_path);
                        }
                    }
                    $cv_url = $cv_path;
                } else {
                    throw new Exception("Erreur lors du téléchargement du CV");
                }
            }
        }

        // Préparer les paramètres pour la requête
        $birth_date = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
        $city_id = !empty($_POST['city_id']) ? $_POST['city_id'] : null;
        $education_level_id = !empty($_POST['education_level_id']) ? $_POST['education_level_id'] : null;

        $params = [
            $birth_date,
            $_POST['address'] ?? null,
            $city_id,
            $education_level_id,
            $_POST['current_position'] ?? null,
            $_POST['linkedin_url'] ?? null,
            $_POST['portfolio_url'] ?? null,
            $profile_picture,
            $cv_url
        ];

        if ($user['id']) {
            $params[] = $_SESSION['user_id'];
            $stmt->execute($params);
        } else {
            array_unshift($params, $_SESSION['user_id']);
            $stmt->execute($params);
        }

        // Mettre à jour les compétences
        if (isset($_POST['skills'])) {
            $stmt = $pdo->prepare("DELETE FROM candidate_skills WHERE candidate_id = ?");
            $stmt->execute([$user['id']]);

            $stmt = $pdo->prepare("INSERT INTO candidate_skills (candidate_id, skill_name, level) VALUES (?, ?, ?)");
            foreach ($_POST['skills'] as $skill) {
                if (!empty($skill['name']) && !empty($skill['level'])) {
                    $stmt->execute([$user['id'], $skill['name'], $skill['level']]);
                }
            }
        }

        $pdo->commit();
        $_SESSION['success'] = "Profil mis à jour avec succès";
        header('Location: profile.php');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Une erreur est survenue lors de la mise à jour du profil : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier mon profil - Recrutement</title>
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
                        <a class="nav-link active" href="profile.php">Mon profil</a>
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
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0">Modifier mon profil</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger">
                                <?= $_SESSION['error'] ?>
                                <?php unset($_SESSION['error']) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <!-- Informations personnelles -->
                            <h5 class="mb-3">Informations personnelles</h5>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="first_name" class="form-label">Prénom <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="last_name" class="form-label">Nom <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="birth_date" class="form-label">Date de naissance</label>
                                    <input type="date" class="form-control" id="birth_date" name="birth_date" 
                                           value="<?= $user['birth_date'] ?>">
                                </div>
                            </div>

                            <!-- Informations de localisation -->
                            <h5 class="mb-3">Localisation</h5>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="address" class="form-label">Adresse</label>
                                    <input type="text" class="form-control" id="address" name="address" 
                                           value="<?= htmlspecialchars($user['address'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="city_id" class="form-label">Ville</label>
                                    <select class="form-select" id="city_id" name="city_id">
                                        <option value="">Sélectionner une ville</option>
                                        <?php foreach ($cities as $city): ?>
                                            <option value="<?= $city['id'] ?>" 
                                                    <?= ($user['city_id'] ?? '') == $city['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($city['name']) ?> 
                                                (<?= htmlspecialchars($city['postal_code']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Informations professionnelles -->
                            <h5 class="mb-3">Informations professionnelles</h5>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="current_position" class="form-label">Poste actuel</label>
                                    <input type="text" class="form-control" id="current_position" name="current_position" 
                                           value="<?= htmlspecialchars($user['current_position'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="education_level_id" class="form-label">Niveau d'études</label>
                                    <select class="form-select" id="education_level_id" name="education_level_id">
                                        <option value="">Sélectionner un niveau</option>
                                        <?php foreach ($education_levels as $level): ?>
                                            <option value="<?= $level['id'] ?>" 
                                                    <?= ($user['education_level_id'] ?? '') == $level['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($level['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Liens externes -->
                            <h5 class="mb-3">Liens externes (optionnels)</h5>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="linkedin_url" class="form-label">Profil LinkedIn</label>
                                    <input type="url" class="form-control" id="linkedin_url" name="linkedin_url" 
                                           value="<?= htmlspecialchars($user['linkedin_url'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="portfolio_url" class="form-label">Portfolio</label>
                                    <input type="url" class="form-control" id="portfolio_url" name="portfolio_url" 
                                           value="<?= htmlspecialchars($user['portfolio_url'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- Photo de profil -->
                            <h5 class="mb-3">Photo de profil</h5>
                            <div class="mb-3">
                                <?php if (!empty($user['profile_picture'])): ?>
                                    <img src="<?= htmlspecialchars($user['profile_picture']) ?>" 
                                         alt="Photo de profil" class="rounded-circle mb-2" 
                                         style="width: 100px; height: 100px; object-fit: cover;">
                                <?php endif; ?>
                                <input type="file" class="form-control" id="profile_picture" name="profile_picture" 
                                       accept="image/*">
                            </div>

                            <!-- CV -->
                            <h5 class="mb-3">CV</h5>
                            <div class="mb-3">
                                <label for="cv" class="form-label">CV</label>
                                <input type="file" class="form-control" id="cv" name="cv" accept=".pdf,.doc,.docx">
                                <?php if (!empty($user['cv_url'])): ?>
                                    <div class="mt-2">
                                        <a href="<?php echo htmlspecialchars($user['cv_url']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-file-pdf"></i> Voir le CV actuel
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Compétences -->
                            <h5 class="mb-3">Compétences</h5>
                            <div id="skills-container">
                                <?php foreach ($skills as $index => $skill): ?>
                                    <div class="row mb-2 skill-row">
                                        <div class="col-md-6">
                                            <input type="text" class="form-control" name="skills[<?= $index ?>][name]" 
                                                   placeholder="Nom de la compétence" 
                                                   value="<?= htmlspecialchars($skill['skill_name']) ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <select class="form-select" name="skills[<?= $index ?>][level]">
                                                <option value="beginner" <?= $skill['level'] === 'beginner' ? 'selected' : '' ?>>Débutant</option>
                                                <option value="intermediate" <?= $skill['level'] === 'intermediate' ? 'selected' : '' ?>>Intermédiaire</option>
                                                <option value="advanced" <?= $skill['level'] === 'advanced' ? 'selected' : '' ?>>Avancé</option>
                                                <option value="expert" <?= $skill['level'] === 'expert' ? 'selected' : '' ?>>Expert</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="button" class="btn btn-danger remove-skill">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-secondary mb-3" id="add-skill">
                                <i class="bi bi-plus-lg"></i> Ajouter une compétence
                            </button>

                            <div class="text-end">
                                <a href="profile.php" class="btn btn-outline-secondary me-2">Annuler</a>
                                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const skillsContainer = document.getElementById('skills-container');
            const addSkillButton = document.getElementById('add-skill');
            let skillCount = <?= count($skills) ?>;

            addSkillButton.addEventListener('click', function() {
                const row = document.createElement('div');
                row.className = 'row mb-2 skill-row';
                row.innerHTML = `
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="skills[${skillCount}][name]" 
                               placeholder="Nom de la compétence">
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" name="skills[${skillCount}][level]">
                            <option value="beginner">Débutant</option>
                            <option value="intermediate">Intermédiaire</option>
                            <option value="advanced">Avancé</option>
                            <option value="expert">Expert</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger remove-skill">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                `;
                skillsContainer.appendChild(row);
                skillCount++;
            });

            skillsContainer.addEventListener('click', function(e) {
                if (e.target.closest('.remove-skill')) {
                    e.target.closest('.skill-row').remove();
                }
            });
        });
    </script>
</body>
</html> 