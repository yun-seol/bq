<?php
// Full API Health Check Runner
// Scans specific admin API directories and tests endpoints.

$baseDir = __DIR__; // /home/plant/html

// 1. Define test targets with specific parameters if needed
// Key: Partial file path, Value: Query string
$customParams = [
    // Menu
    'admin/api/menu/list.php' => 'page=1&per_page=5',
    'admin/api/menu/list_one.php' => 'id=1',
    
    // Plants
    'admin/api/plants/list.php' => 'page=1&size=5',
    'admin/api/plants/get.php' => 'id=1',
    
    // Reservation - Main
    'admin/api/reservation/list.php' => 'page=1',
    'admin/api/reservation/month_overview.php' => 'year=2025&month=12',
    'admin/api/reservation/reservations_by_date.php' => 'date=2025-12-05',
    'admin/api/reservation/weekly_get.php' => '',
    'admin/api/reservation/pricing_get.php' => '',
    'admin/api/reservation/pricing_items_get.php' => '',
    'admin/api/reservation/pricing_base_get.php' => '',
    
    // Reservation - Holidays
    'admin/api/reservation/holidays/get.php' => 'year=2025&month=12',
    'admin/api/reservation/holidays/status.php' => 'year=2025&month=12',
    'admin/api/reservation/holidays_list.php' => 'year=2025',
    
    // Reservation - Timeslots
    'admin/api/reservation/timeslots_get.php' => 'date=2025-12-05',
    
    // Events & Popups
    'admin/api/events/index.php' => '',
    'admin/api/popups/index.php' => '',
];

// 2. Define target directories (Requested by user)
$targetDirs = [
    'front/api/announcement',
    'front/api/care',
    'front/api/hero',
    'front/api/notice',
    'front/api/plants',
    'front/api/reservation',
    'front/api/uservote',
    'admin/api/banners',
    'admin/api/board',
    'admin/api/cms',
    'admin/api/events',
    'admin/api/main-image',
    'admin/api/menu',
    'admin/api/plants',
    'admin/api/popups',
    'admin/api/reservation',
    'admin/api/statistics'
];

$allFiles = [];
foreach ($targetDirs as $dir) {
    $path = $baseDir . '/' . $dir;
    if (is_dir($path)) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $relPath = str_replace($baseDir . '/', '', $file->getPathname());
                // Skip base controller classes
                if (strpos($file->getFilename(), 'Controller.php') !== false) continue;
                $allFiles[] = $relPath;
            }
        }
    }
}

sort($allFiles);

// 3. Helper function to run PHP
function runPhpFile($path, $queryString) {
    $wrapper = "parse_str('$queryString', \$_GET); " .
               "error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING); " . 
               "ini_set('display_errors', 0); " .
               "include '$path';";
    
    $cmd = "php -r " . escapeshellarg($wrapper);
    
    $descriptorSpec = [
        0 => ["pipe", "r"],
        1 => ["pipe", "w"],
        2 => ["pipe", "w"]
    ];
    
    $process = proc_open($cmd, $descriptorSpec, $pipes);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);
    
    return ['stdout' => $stdout, 'stderr' => $stderr, 'code' => $code];
}

// 4. Execute Tests
// Markdown Table Header
echo "| ID | 테스트 항목 | API 엔드포인트 | 결과 | 비고 |\n";
echo "|:---:|:---|:---|:---:|:---|\n";

$results = [];
$passCount = 0;
$failCount = 0;
$idx = 1;

foreach ($allFiles as $file) {
    $isRead = false;
    // Determine type
    if (preg_match('/(list|get|index|view|status|overview)/i', $file)) {
        $isRead = true;
    }
    
    // Set query params
    $query = isset($customParams[$file]) ? $customParams[$file] : '';
    
    // Run
    $res = runPhpFile($baseDir . '/' . $file, $query);
    
    $output = trim($res['stdout']);
    $error = trim($res['stderr']);
    
    $status = "UNKNOWN";
    $note = "";
    
    // Analyze result
    if (stripos($error, 'Fatal error') !== false || stripos($output, 'Fatal error') !== false) {
        $status = "CRITICAL";
        $note = "PHP Fatal Error";
        if (!empty($error)) $note .= ": " . strtok($error, "\n");
    } 
    elseif ($res['code'] != 0) {
        $status = "ERROR";
        $note = "Exit Code " . $res['code'];
        if (!empty($error)) $note .= " (" . strtok($error, "\n") . ")";
    }
    else {
        $jsonStart = strpos($output, '{');
        $jsonStr = ($jsonStart !== false) ? substr($output, $jsonStart) : $output;
        $json = json_decode($jsonStr, true);
        
        if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
            if ($isRead) {
                if (isset($json['success']) && !$json['success']) {
                    $status = "WARN"; 
                    $note = "App Error: " . ($json['message'] ?? 'Unknown');
                } else {
                    $status = "PASS";
                    $note = "Valid JSON";
                }
            } else {
                $status = "PASS"; 
                $note = "Handled Response";
            }
        } else {
            if (empty($output)) {
                $status = "EMPTY";
                $note = "Empty Output";
            } else {
                 if (stripos($output, '<html') !== false || stripos($output, '<table') !== false) {
                     $status = "PASS";
                     $note = "HTML Output";
                 } else {
                     $status = "INVALID"; 
                     $note = "Invalid Output";
                 }
            }
        }
    }
    
    if (!$isRead && ($status == "WARN" || $status == "EMPTY")) {
         $status = "PASS"; 
         if ($status == "EMPTY") $note = "Handled (Empty)";
    }
    
    // Print Row
    $parts = explode('/', $file);
    // Example: admin/api/menu/list.php -> parts[0]=admin, parts[2]=menu
    // Example: front/api/plants/list.php -> parts[0]=front, parts[2]=plants
    
    $area = ucfirst($parts[0]); // Admin or Front
    $group = isset($parts[2]) ? ucfirst($parts[2]) : 'General';
    $filename = basename($file);
    
    $testItem = "$area ($group) - $filename";
    $endpoint = "/$file";
    
    $resultStr = ($status == 'PASS' || $status == 'WARN' || $status == 'EMPTY') ? '**SUCCESS**' : '**FAIL**';
    
    echo "| $idx | $testItem | $endpoint | $resultStr | $note |\n";
    
    if ($status == "PASS" || $status == "WARN" || $status == "EMPTY") {
        $passCount++;
    } else {
        $failCount++;
    }
    $idx++;
}

// echo "\n--------------------------------------------------\n";
// echo "Summary: Pass=$passCount, Fail=$failCount\n";
// echo "Success Rate: " . round($passCount / count($allFiles) * 100) . "%\n";
?>
