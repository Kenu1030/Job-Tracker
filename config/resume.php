<?php

function resume_storage_directory(): string
{
    return __DIR__ . '/../uploads';
}

function resume_public_path(string $fileName): string
{
    return 'uploads/' . $fileName;
}

function resume_delete_file(?string $filePath): void
{
    if (!$filePath) {
        return;
    }

    $absolutePath = __DIR__ . '/../' . ltrim($filePath, '/\\');
    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}

function resume_upload_file(array $file, ?string $existingFilePath = null): array
{
    // If no new file was selected, keep the current file path unchanged.
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [
            'success' => true,
            'path' => $existingFilePath,
            'error' => null,
        ];
    }

    // Reject any upload errors before inspecting the file content.
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [
            'success' => false,
            'path' => $existingFilePath,
            'error' => 'Resume upload failed. Please try again.',
        ];
    }

    // Confirm the temporary file was actually uploaded by PHP.
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return [
            'success' => false,
            'path' => $existingFilePath,
            'error' => 'Invalid resume upload.',
        ];
    }

    // Keep the file size small to reduce storage and abuse risk.
    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return [
            'success' => false,
            'path' => $existingFilePath,
            'error' => 'Resume must be smaller than 5MB.',
        ];
    }

    $originalName = (string) ($file['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    // Accept only PDFs by extension and MIME type.
    if ($extension !== 'pdf') {
        return [
            'success' => false,
            'path' => $existingFilePath,
            'error' => 'Only PDF files are allowed.',
        ];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $allowedMimeTypes = ['application/pdf', 'application/x-pdf'];

    if (!in_array($mimeType, $allowedMimeTypes, true)) {
        return [
            'success' => false,
            'path' => $existingFilePath,
            'error' => 'The uploaded file must be a PDF.',
        ];
    }

    // Create the folder automatically if it does not already exist.
    $storageDirectory = resume_storage_directory();
    if (!is_dir($storageDirectory) && !mkdir($storageDirectory, 0755, true) && !is_dir($storageDirectory)) {
        return [
            'success' => false,
            'path' => $existingFilePath,
            'error' => 'Could not create the uploads folder.',
        ];
    }

    // Use a unique filename so uploads never overwrite each other.
    $fileName = 'resume_' . uniqid('', true) . '.pdf';
    $destination = $storageDirectory . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return [
            'success' => false,
            'path' => $existingFilePath,
            'error' => 'Could not save the uploaded resume.',
        ];
    }

    return [
        'success' => true,
        'path' => resume_public_path($fileName),
        'error' => null,
    ];
}
