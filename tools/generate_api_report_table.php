<?php
// Full API Health Check Runner (HTML Output for Report)
// Scans specific admin API directories and tests endpoints.

$baseDir = __DIR__;
$targetDir = 'admin/api';
$path = $baseDir . '/' . $targetDir;

// Custom parameters for specific files
$customParams = [
    'admin/api/menu/list.php' => 'page=1&per_page=5',
    'admin/api/menu/list_one.php' => 'id=1',
    'admin/api/plants/list.php' => 'page=1&size=5',
    'admin/api/plants/get.php' => 'id=1',
    'admin/api/reservation/list.php' => 'page=1',
    'admin/api/reservation/month_overview.php' => 'year=2025&month=12',
    'admin/api/reservation/reservations_by_date.php' => 'date=2025-12-05',
    'admin/api/reservation/weekly_get.php' => '',
    'admin/api/reservation/pricing_get.php' => '',
    'admin/api/reservation/pricing_items_get.php' => '',
    'admin/api/reservation/pricing_base_get.php' => '',
    'admin/api/reservation/holidays/get.php' => 'year=2025&month=12',
    'admin/api/reservation/holidays/status.php' => 'year=2025&month=12',
    'admin/api/reservation/holidays_list.php' => 'year=2025',
    'admin/api/reservation/timeslots_get.php' => 'date=2025-12-05',
];

// Auto-discovery
$allFiles = [];
if (is_dir($path)) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $relPath = str_replace($baseDir . '/', '', $file->getPathname());
            if (strpos($file->getFilename(), 'Controller.php') !== false) continue;
            $allFiles[] = $relPath;
        }
    }
}
sort($allFiles);

// Execution
$results = [];
foreach ($allFiles as $file) {
    $isRead = preg_match('/(list|get|index|view|status|overview)/i', $file);
    $query = isset($customParams[$file]) ? $customParams[$file] : '';
    
    // Run PHP
    $wrapper = "parse_str('$query', \$_GET); error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING); ini_set('display_errors', 0); include '" . $baseDir . '/' . $file . "';";
    $cmd = "php -r " . escapeshellarg($wrapper);
    $descriptorSpec = [0 => ["pipe", "r"], 1 => ["pipe", "w"], 2 => ["pipe", "w"]];
    $process = proc_open($cmd, $descriptorSpec, $pipes);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    $status = "UNKNOWN";
    $note = "";

    if (stripos($stderr, 'Fatal error') !== false || stripos($stdout, 'Fatal error') !== false) {
        $status = "CRITICAL";
        $note = "PHP Fatal Error";
    } elseif ($code != 0) {
        $status = "ERROR";
        $note = "Exit Code $code";
    } else {
        $jsonStart = strpos($stdout, '{');
        $jsonStr = ($jsonStart !== false) ? substr($stdout, $jsonStart) : $stdout;
        $json = json_decode($jsonStr, true);
        
        if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
            if ($isRead && isset($json['success']) && !$json['success']) {
                $status = "WARN";
                $note = "App Error: " . ($json['message'] ?? 'Unknown');
            } else {
                $status = "PASS";
                $note = "Valid JSON";
            }
        } else {
            if (empty($stdout)) {
                $status = (!$isRead) ? "PASS" : "EMPTY"; 
                if ($status == "PASS") $note = "Empty (Expected)";
            } else {
                 // Check if it looks like HTML
                 if (stripos($stdout, '<html') !== false || stripos($stdout, '<table') !== false) {
                     $status = "PASS";
                     $note = "HTML Output";
                 } else {
                     $status = "INVALID";
                     $note = "Invalid Output";
                 }
            }
        }
    }
    
    // Grouping
    $parts = explode('/', $file);
    $group = isset($parts[2]) ? ucfirst($parts[2]) : 'Other';
    
    $results[] = [
        'group' => $group,
        'file' => $file,
        'status' => $status,
        'note' => $note
    ];
}

// Generate Markdown Table
echo "### 2.2 관리자 API 전수 점검 (Full Scan)\n\n";
echo "| 구분 | 파일 경로 | 결과 | 비고 |\n";
echo "|:---|:---|:---:|:---|\n";

foreach ($results as $r) {
    $statusIcon = $r['status'] == 'PASS' ? '**SUCCESS**' : ($r['status'] == 'WARN' ? 'WARN' : '**FAIL**');
    echo "| {$r['group']} | `{$r['file']}` | {$statusIcon} | {$r['note']} |\n";
}
?>
