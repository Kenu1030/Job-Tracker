<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/resume.php';

auth_require_login();

$currentUserId = auth_user_id();

// Delete requests should come from the form on the list page.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$message = 'Application not found.';

if ($id > 0) {
    // Read the current resume path first so we can remove the file after deleting the row.
    $statement = $pdo->prepare('SELECT resume FROM applications WHERE id = :id AND user_id = :user_id');
    $statement->execute([
        ':id' => $id,
        ':user_id' => $currentUserId,
    ]);

    $application = $statement->fetch();

    $delete = $pdo->prepare('DELETE FROM applications WHERE id = :id AND user_id = :user_id');
    $delete->execute([
        ':id' => $id,
        ':user_id' => $currentUserId,
    ]);

    if ($delete->rowCount() > 0) {
        // Delete the stored PDF from disk so old uploads do not pile up.
        resume_delete_file($application['resume'] ?? null);
        $message = 'Application deleted successfully.';
    }
}

header('Location: index.php?message=' . urlencode($message));
exit;
