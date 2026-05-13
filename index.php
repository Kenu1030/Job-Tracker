<?php

require_once __DIR__ . '/config/auth.php';

auth_require_login();

$currentUser = auth_current_user();
$currentUserId = auth_user_id();

// Read the optional status message from the redirect query string.
$message = filter_input(INPUT_GET, 'message', FILTER_SANITIZE_SPECIAL_CHARS) ?: '';

// Read search and status filter values from the query string.
$search = trim((string) filter_input(INPUT_GET, 'search', FILTER_UNSAFE_RAW));
$statusFilter = trim((string) filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW));

// Load summary statistics for the dashboard cards and chart.
$statsStatement = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_applications,
        SUM(CASE WHEN LOWER(status) = 'applied' THEN 1 ELSE 0 END) AS applied_count,
        SUM(CASE WHEN LOWER(status) IN ('interview', 'interviewing') THEN 1 ELSE 0 END) AS interview_count,
        SUM(CASE WHEN LOWER(status) = 'offer' THEN 1 ELSE 0 END) AS offer_count,
        SUM(CASE WHEN LOWER(status) = 'rejected' THEN 1 ELSE 0 END) AS rejected_count
    FROM applications
    WHERE user_id = :user_id"
);
$statsStatement->execute([':user_id' => $currentUserId]);
$dashboardStats = $statsStatement->fetch() ?: [];

$totalApplications = (int) ($dashboardStats['total_applications'] ?? 0);
$appliedCount = (int) ($dashboardStats['applied_count'] ?? 0);
$interviewCount = (int) ($dashboardStats['interview_count'] ?? 0);
$offerCount = (int) ($dashboardStats['offer_count'] ?? 0);
$rejectedCount = (int) ($dashboardStats['rejected_count'] ?? 0);

// Build a secure dynamic query for search and status filtering.
$queryConditions = [];
$queryParameters = [];

$queryConditions[] = 'user_id = :user_id';
$queryParameters[':user_id'] = $currentUserId;

if ($search !== '') {
    $queryConditions[] = '(company LIKE :search OR role LIKE :search)';
    $queryParameters[':search'] = '%' . $search . '%';
}

if ($statusFilter !== '' && strtolower($statusFilter) !== 'all') {
    if ($statusFilter === 'Interview') {
        $queryConditions[] = "LOWER(status) IN ('interview', 'interviewing')";
    } else {
        $queryConditions[] = 'LOWER(status) = :status';
        $queryParameters[':status'] = strtolower($statusFilter);
    }
}

$sql = 'SELECT id, company, role, status, notes, applied_date, created_at, resume FROM applications';
if ($queryConditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $queryConditions);
}
$sql .= ' ORDER BY applied_date DESC, created_at DESC';

$statement = $pdo->prepare($sql);
$statement->execute($queryParameters);
$applications = $statement->fetchAll();

// Helper for safely outputting data inside HTML.
function e(string|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function status_badge_class(string|null $status): string
{
    $normalized = strtolower(trim((string) $status));

    return match ($normalized) {
        'applied' => 'status-badge status-applied',
        'interview', 'interviewing' => 'status-badge status-interview',
        'offer' => 'status-badge status-offer',
        'rejected' => 'status-badge status-rejected',
        default => 'status-badge status-applied',
    };
}

function status_label(string|null $status): string
{
    $normalized = strtolower(trim((string) $status));

    return match ($normalized) {
        'interviewing' => 'Interview',
        default => (string) $status,
    };
}

function status_filter_options(): array
{
    return [
        ['value' => 'all', 'label' => 'All Statuses'],
        ['value' => 'Applied', 'label' => 'Applied'],
        ['value' => 'Interview', 'label' => 'Interview'],
        ['value' => 'Offer', 'label' => 'Offer'],
        ['value' => 'Rejected', 'label' => 'Rejected'],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Application Tracker</title>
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
                    <a class="btn btn-outline-secondary btn-sm btn-soft" href="resume-feedback.html">Resume Feedback</a>
                    <a class="btn btn-outline-secondary btn-sm btn-soft" href="add.php">Add Application</a>
                    <form action="auth/logout.php" method="post" class="d-inline">
                        <button class="btn btn-dark btn-sm btn-soft" type="submit">Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <main class="container-fluid px-3 px-md-4 py-4 py-lg-5 app-main">
        <div class="row justify-content-center">
            <div class="col-12 col-xxl-11">
                <div class="card app-card section-fade">
                    <div class="card-body p-3 p-md-4 p-lg-5">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                            <div>
                                <p class="text-uppercase text-secondary small fw-semibold mb-1">Dashboard</p>
                                <h1 class="h3 mb-2">Job Application Tracker</h1>
                                <p class="text-secondary mb-0 hero-subtitle">Track companies, roles, and progress in one simple place.</p>
                            </div>
                            <div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn btn-primary btn-lg btn-soft" href="add.php">Add Application</a>
                                    <a class="btn btn-outline-secondary btn-lg btn-soft" href="resume-feedback.html">Resume Feedback</a>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="card dashboard-stat-card card-primary text-white h-100">
                                    <div class="card-body">
                                        <p class="text-uppercase small stat-label mb-1">Total Applications</p>
                                        <div class="display-6 fw-semibold stat-value mb-0"><?php echo $totalApplications; ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="card dashboard-stat-card card-secondary text-white h-100">
                                    <div class="card-body">
                                        <p class="text-uppercase small stat-label mb-1">Applied</p>
                                        <div class="display-6 fw-semibold stat-value mb-0"><?php echo $appliedCount; ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="card dashboard-stat-card card-info text-white h-100">
                                    <div class="card-body">
                                        <p class="text-uppercase small stat-label mb-1">Interview</p>
                                        <div class="display-6 fw-semibold stat-value mb-0"><?php echo $interviewCount; ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="card dashboard-stat-card card-success text-white h-100">
                                    <div class="card-body">
                                        <p class="text-uppercase small stat-label mb-1">Offer</p>
                                        <div class="display-6 fw-semibold stat-value mb-0"><?php echo $offerCount; ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="card dashboard-stat-card card-danger text-white h-100">
                                    <div class="card-body">
                                        <p class="text-uppercase small stat-label mb-1">Rejected</p>
                                        <div class="display-6 fw-semibold stat-value mb-0"><?php echo $rejectedCount; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($message !== ''): ?>
                            <div class="alert alert-success mb-4" role="alert"><?php echo e($message); ?></div>
                        <?php endif; ?>

                        <form method="get" action="index.php" class="card app-search-card mb-4 section-fade">
                            <div class="card-body">
                                <div class="row g-3 align-items-end">
                                    <div class="col-12 col-md-6">
                                        <label for="search" class="form-label">Search by company or role</label>
                                        <input type="search" id="search" name="search" value="<?php echo e($search); ?>" class="form-control" placeholder="Type a company or role">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label for="status" class="form-label">Filter by status</label>
                                        <select id="status" name="status" class="form-select">
                                            <?php foreach (status_filter_options() as $option): ?>
                                                <option value="<?php echo e($option['value']); ?>" <?php echo $statusFilter === $option['value'] || ($statusFilter === '' && $option['value'] === 'all') ? 'selected' : ''; ?>><?php echo e($option['label']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-2 d-grid gap-2">
                                        <button type="submit" class="btn btn-dark btn-soft">Apply</button>
                                        <a href="index.php" class="btn btn-outline-secondary btn-soft">Reset</a>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <div class="row g-4 mb-4 section-fade">
                            <div class="col-12 col-lg-4">
                                <div class="card dashboard-panel h-100">
                                    <div class="card-body">
                                        <h2 class="h6 text-uppercase text-secondary mb-3">Applications by Status</h2>
                                        <div style="height: 260px;">
                                            <canvas id="statusChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-lg-8">
                                <div class="alert alert-info dashboard-panel h-100 mb-0 d-flex align-items-center">
                                    <div>
                                        <h2 class="h6 text-uppercase fw-semibold mb-2">Quick Summary</h2>
                                        <p class="mb-0">Use the cards above to scan your pipeline quickly, then review the table below for the full application list and actions.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive table-modern table-load">
                            <table class="table table-striped table-hover align-middle table-borderless mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th scope="col">Company</th>
                                        <th scope="col">Role</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Notes</th>
                                        <th scope="col">Applied Date</th>
                                        <th scope="col">Created At</th>
                                        <th scope="col">Resume</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($applications)): ?>
                                        <tr>
                                            <td class="text-center text-secondary py-5" colspan="8">No applications found for the current search or filter.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($applications as $application): ?>
                                            <tr>
                                                <td class="fw-semibold"><?php echo e($application['company']); ?></td>
                                                <td><?php echo e($application['role']); ?></td>
                                                <td>
                                                    <span class="<?php echo e(status_badge_class($application['status'])); ?>">
                                                        <?php echo e(status_label($application['status'])); ?>
                                                    </span>
                                                </td>
                                                <td class="text-secondary" style="max-width: 320px; white-space: normal;">
                                                    <?php echo nl2br(e($application['notes'])); ?>
                                                </td>
                                                <td><?php echo e($application['applied_date']); ?></td>
                                                <td><?php echo e($application['created_at']); ?></td>
                                                <td>
                                                    <?php if (!empty($application['resume'])): ?>
                                                        <a class="btn btn-sm btn-outline-primary" href="<?php echo e($application['resume']); ?>" target="_blank" rel="noopener">View Resume</a>
                                                    <?php else: ?>
                                                        <span class="text-secondary">No Resume</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <a class="btn btn-sm btn-outline-primary" href="edit.php?id=<?php echo (int) $application['id']; ?>">Edit</a>
                                                        <form action="delete.php" method="post" onsubmit="return confirm('Delete this application?');" class="d-inline">
                                                            <input type="hidden" name="id" value="<?php echo (int) $application['id']; ?>">
                                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0Y3lHB60NNkmXc5s9fDVZLESaAA55ND0Pbld5Y9ENBO0LRn5q+8nbTov4" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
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

        const statusCanvas = document.getElementById('statusChart');

        if (statusCanvas) {
            new Chart(statusCanvas, {
                type: 'doughnut',
                data: {
                    labels: ['Applied', 'Interview', 'Offer', 'Rejected'],
                    datasets: [{
                        data: [
                            <?php echo $appliedCount; ?>,
                            <?php echo $interviewCount; ?>,
                            <?php echo $offerCount; ?>,
                            <?php echo $rejectedCount; ?>
                        ],
                        backgroundColor: ['#6c757d', '#0d6efd', '#198754', '#dc3545'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                    },
                    cutout: '62%',
                    responsive: true,
                    maintainAspectRatio: false,
                },
            });
        }
    </script>
</body>
</html>
