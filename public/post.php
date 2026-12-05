<?php
// Replace hardcoded /app/payload with dynamic path
$baseDir = __DIR__; // Gets current directory of post.php
$payloadDir = $baseDir . '/payload';
$masterFile = $payloadDir . '/master.hta';

if (!file_exists($masterFile)) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'Master payload not found at: ' . $masterFile,
        'debug_path' => __DIR__,
        'files_in_payload' => scandir($payloadDir) ?: []
    ]);
    exit;
}

// Rest of your unique filename generation logic...
?>
