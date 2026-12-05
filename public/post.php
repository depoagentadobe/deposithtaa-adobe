<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// CHECK MULTIPLE POSSIBLE PATHS FOR RAILWAY COMPATIBILITY
$possibleDirs = [
    __DIR__,
    '/app',
    '/var/www/html',
    getenv('RAILWAY_VOLUME_MOUNT_PATH') ?: '/app'
];

$masterFile = null;
$payloadDir = null;

foreach ($possibleDirs as $dir) {
    $testDir = rtrim($dir, '/') . '/payload';
    $testFile = $testDir . '/master.hta';
    
    if (file_exists($testFile)) {
        $payloadDir = $testDir;
        $masterFile = $testFile;
        break;
    }
}

if ($_GET['route'] !== 'get-unique-payload') {
    echo json_encode(['error' => 'Invalid route']);
    exit;
}

// RETURN DETAILED DIAGNOSTICS IF FILE NOT FOUND
if (!$masterFile) {
    http_response_code(404);
    echo json_encode([
        'error' => 'Master payload not found in any expected location',
        'searched_paths' => array_map(fn($d) => $d . '/payload/master.hta', $possibleDirs),
        'current_script_dir' => __DIR__,
        'cwd' => getcwd(),
        'env_railway_path' => getenv('RAILWAY_VOLUME_MOUNT_PATH'),
        'php_version' => phpversion()
    ]);
    exit;
}

// GENERATE UNIQUE ZOOM PAYLOAD
$uniqueId = substr(md5(time() . rand()), 0, 8);
$timestamp = date('His');
$uniqueFilename = "Zoom_Update_{$uniqueId}_{$timestamp}.hta";
$uniquePath = $payloadDir . '/' . $uniqueFilename;

if (copy($masterFile, $uniquePath)) {
    echo json_encode([
        'filename' => $uniqueFilename,
        'url' => '/payload/' . $uniqueFilename,
        'resolved_payload_dir' => $payloadDir
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to copy payload',
        'source' => $masterFile,
        'destination' => $uniquePath,
        'is_writable' => is_writable($payloadDir)
    ]);
}
?>
