<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/resume.php';

auth_require_login();

$currentUser = auth_current_user();
$currentUserId = auth_user_id();

// Default values keep the form easy to reuse after validation errors.
$company = '';
$role = '';
$status = 'Applied';
$notes = '';
$appliedDate = date('Y-m-d');
$resumePath = null;
$error = '';

// Handle form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company = trim($_POST['company'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $status = trim($_POST['status'] ?? 'Applied');
    $notes = trim($_POST['notes'] ?? '');
    $appliedDate = trim($_POST['applied_date'] ?? '');

    // Validate the optional resume upload before saving the record.
    $resumeUpload = resume_upload_file($_FILES['resume'] ?? [], null);
    $resumePath = $resumeUpload['path'];

    // Basic validation keeps the MVP simple and readable.
    if ($company === '' || $role === '' || $status === '' || $appliedDate === '') {
        $error = 'Please fill in all required fields.';
    } elseif ($resumeUpload['success'] !== true) {
        $error = (string) $resumeUpload['error'];
    } else {
        try {
            // Save the uploaded PDF path together with the application.
            $statement = $pdo->prepare('INSERT INTO applications (user_id, company, role, status, notes, applied_date, resume) VALUES (:user_id, :company, :role, :status, :notes, :applied_date, :resume)');
            $statement->execute([
                ':user_id' => $currentUserId,
                ':company' => $company,
                ':role' => $role,
                ':status' => $status,
                ':notes' => $notes,
                ':applied_date' => $appliedDate,
                ':resume' => $resumePath,
            ]);

            header('Location: index.php?message=' . urlencode('Application added successfully.'));
            exit;
        } catch (Throwable $throwable) {
            resume_delete_file($resumePath);
            $error = 'Unable to save the application.';
        }
    }
}

function e(string|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function status_options(): array
{
    return [
        ['value' => 'Applied', 'label' => 'Applied'],
        ['value' => 'Interviewing', 'label' => 'Interview'],
        ['value' => 'Offer', 'label' => 'Offer'],
        ['value' => 'Rejected', 'label' => 'Rejected'],
        ['value' => 'Withdrawn', 'label' => 'Withdrawn'],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Application</title>
    <script src="assets/js/theme-init.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="app-shell">
    <nav class="navbar navbar-expand-lg navbar-dark app-navbar">
        <div class="container-fluid px-3 px-md-4">
            <a class="navbar-brand fw-semibold app-brand" href="index.php">Job Tracker</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav" aria-controls="topNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="topNav">
                <div class="ms-auto d-flex flex-column flex-lg-row align-items-lg-center gap-2 mt-3 mt-lg-0">
                    <div class="text-lg-end small text-dark-emphasis me-lg-2">
                        Signed in as <span class="fw-semibold"><?php echo e($currentUser['name'] ?? 'User'); ?></span>
                    </div>
                    <button class="btn btn-outline-secondary btn-sm btn-soft theme-toggle" type="button" data-theme-toggle aria-pressed="false" title="Toggle dark mode">
                        <span class="theme-toggle-icon" data-theme-icon aria-hidden="true">☾</span>
                        <span class="theme-toggle-label" data-theme-label>Dark</span>
                    </button>
                    <a class="btn btn-outline-secondary btn-sm btn-soft" href="index.php">Dashboard</a>
                    <form action="auth/logout.php" method="post" class="d-inline">
                        <button class="btn btn-dark btn-sm btn-soft" type="submit">Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <main class="container py-4 py-lg-5 app-main">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-9 col-xl-8">
                <div class="card app-form-card section-fade">
                    <div class="card-body p-3 p-md-4 p-lg-5">
                        <p class="text-uppercase text-secondary small fw-semibold mb-1">New entry</p>
                        <h1 class="h3 mb-2">Add Application</h1>
                        <p class="text-secondary mb-4 hero-subtitle">Use this form to store a new job application in the database.</p>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger" role="alert"><?php echo e($error); ?></div>
                        <?php endif; ?>

                        <form method="post" action="add.php" class="row g-4 modern-form" enctype="multipart/form-data">
                            <div class="col-12">
                                <label for="company" class="form-label">Company</label>
                                <input type="text" id="company" name="company" value="<?php echo e($company); ?>" class="form-control form-control-lg" required>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="role" class="form-label">Role</label>
                                <input type="text" id="role" name="role" value="<?php echo e($role); ?>" class="form-control form-control-lg" required>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="status" class="form-label">Status</label>
                                <select id="status" name="status" class="form-select form-select-lg" required>
                                    <?php foreach (status_options() as $option): ?>
                                        <option value="<?php echo e($option['value']); ?>" <?php echo $status === $option['value'] ? 'selected' : ''; ?>><?php echo e($option['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="applied_date" class="form-label">Applied Date</label>
                                <input type="date" id="applied_date" name="applied_date" value="<?php echo e($appliedDate); ?>" class="form-control form-control-lg" required>
                            </div>

                            <div class="col-12">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea id="notes" name="notes" class="form-control" rows="5"><?php echo e($notes); ?></textarea>
                            </div>

                            <div class="col-12">
                                <label for="resume" class="form-label">Resume PDF</label>
                                <div class="input-group upload-group">
                                    <span class="input-group-text upload-icon">PDF</span>
                                    <input type="file" id="resume" name="resume" class="form-control" accept="application/pdf,.pdf">
                                </div>
                                <div class="form-text">Optional. PDF only, max 5MB.</div>
                            </div>

                            <div class="col-12 pt-2 d-flex flex-wrap gap-2">
                                <button class="btn btn-primary btn-lg btn-soft" type="submit">Save Application</button>
                                <a class="btn btn-outline-secondary btn-lg btn-soft" href="index.php">Back to List</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0Y3lHB60NNkmXc5s9fDVZLESaAA55ND0Pbld5Y9ENBO0LRn5q+8nbTov4" crossorigin="anonymous"></script>
    <script>
        const navbar = document.querySelector('.app-navbar');

        const updateNavbarShadow = () => {
            if (!navbar) {
                return;
            }

            navbar.classList.toggle('navbar-scrolled', window.scrollY > 8);
        };

        updateNavbarShadow();
        window.addEventListener('scroll', updateNavbarShadow, { passive: true });
    </script>
</body>
</html>
