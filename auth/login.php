<?php

require_once __DIR__ . '/../config/auth.php';

auth_require_guest();

$email = '';
$error = '';
$success = auth_flash('success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $statement = $pdo->prepare('SELECT id, name, email, password FROM users WHERE email = :email LIMIT 1');
        $statement->execute([':email' => $email]);
        $user = $statement->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];

            header('Location: ../index.php');
            exit;
        }
    }
}

function e(string|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Job Tracker</title>
    <script src="../assets/js/theme-init.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="../assets/css/app.css" rel="stylesheet">
</head>
<body class="app-shell">
    <main class="container min-vh-100 d-flex align-items-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-md-10 col-lg-6 col-xl-5">
                <div class="card app-form-card section-fade">
                    <div class="card-body p-4 p-md-5">
                        <p class="text-uppercase text-secondary small fw-semibold mb-1">Welcome back</p>
                        <h1 class="h3 mb-2">Sign in</h1>
                        <p class="text-secondary mb-4 hero-subtitle">Log in to manage your job applications.</p>

                        <?php if ($success !== null): ?>
                            <div class="alert alert-success" role="alert"><?php echo e($success); ?></div>
                        <?php endif; ?>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger" role="alert"><?php echo e($error); ?></div>
                        <?php endif; ?>

                        <form method="post" action="login.php" class="row g-4 modern-form">
                            <div class="col-12">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" id="email" name="email" value="<?php echo e($email); ?>" class="form-control form-control-lg" required>
                            </div>

                            <div class="col-12">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" id="password" name="password" class="form-control form-control-lg" required>
                            </div>

                            <div class="col-12 d-grid gap-2 pt-2">
                                <button class="btn btn-primary btn-lg btn-soft" type="submit">Login</button>
                                <a class="btn btn-outline-secondary btn-lg btn-soft" href="register.php">Create an account</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script src="../assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0Y3lHB60NNkmXc5s9fDVZLESaAA55ND0Pbld5Y9ENBO0LRn5q+8nbTov4" crossorigin="anonymous"></script>
</body>
</html>
