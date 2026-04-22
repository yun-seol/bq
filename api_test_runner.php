<?php
// Local API Health Check Script (Root Version)
$baseDir = __DIR__ . '/';
$today = date('Y-m-d');

$endpoints = [
    [
        'name' => '식물 목록 조회 (Latest Plants)',
        'file' => 'front/api/plants/lastest.php',
        'query' => 'limit=5',
        'expect_json' => true
    ],
    [
        'name' => '공지사항 목록 조회 (Latest Notices)',
        'file' => 'front/api/notice/lastest.php',
        'query' => 'limit=5',
        'expect_json' => true
    ],
    [
        'name' => '예약 타임슬롯 조회 (Timeslots)',
        'file' => 'front/api/reservation/timeslots.php',
        'query' => "date=$today",
        'expect_json' => true
    ],
    [
        'name' => '관리자 예약 목록 (Admin List)',
        'file' => 'admin/api/reservation/list.php',
        'query' => '',
        'expect_json' => true
    ],
    [
        'name' => '관리자 식물 목록 (Admin Plants)',
        'file' => 'admin/api/plants/list.php',
        'query' => 'page=1&size=5',
        'expect_json' => true
    ],
    [
        'name' => '관리자 게시판 목록 (Admin Board - Notice)',
        'file' => 'admin/api/board/list.php',
        'query' => 'bo_table=notice&page=1',
        'expect_json' => true
    ],
    [
        'name' => '관리자 교육 목록 (Admin Edu)',
        'file' => 'admin/api/edu/list.php',
        'query' => 'page=1',
        'expect_json' => true
    ],
    [
        'name' => '관리자 메뉴 목록 (Admin Menu)',
        'file' => 'admin/api/menu/list.php',
        'query' => '',
        'expect_json' => true
    ]
];

function runPhpFile($path, $queryString) {
    $wrapper = "parse_str('$queryString', \$_GET); error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); include '$path';";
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
    $return_value = proc_close($process);
    
    return ['stdout' => $stdout, 'stderr' => $stderr, 'code' => $return_value];
}

echo "=== API 시스템 기능 테스트 및 연동 상태 점검 ===\n";
echo "점검 일시: " . date('Y-m-d H:i:s') . "\n\n";

$successCount = 0;
$totalCount = count($endpoints);

echo "[API 호출 테스트]\n";
foreach ($endpoints as $ep) {
    $fullPath = realpath($baseDir . $ep['file']);
    echo "Testing [{$ep['name']}]... ";
    
    if (!$fullPath || !file_exists($fullPath)) {
        echo "FAILED (File Not Found: {$ep['file']})\n";
        continue;
    }
    
    $result = runPhpFile($fullPath, $ep['query']);
    $output = trim($result['stdout']);
    
    $jsonStart = strpos($output, '{');
    $jsonStr = $jsonStart !== false ? substr($output, $jsonStart) : $output;
    $json = json_decode($jsonStr, true);
    
    $isSuccess = false;
    $msg = "";
    
    if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
        if (isset($json['success'])) {
            if ($json['success'] === true || $json['success'] === 'true' || $json['success'] === 1) {
                $isSuccess = true;
                $msg = "OK (Items: " . (isset($json['items']) ? count($json['items']) : 'N/A') . ")";
            } else {
                $msg = "App Error: " . ($json['message'] ?? 'Unknown error');
            }
        } else {
            $isSuccess = true;
            $msg = "OK (Valid JSON)";
        }
    } else {
        if (empty($output) && $result['stderr']) {
            $msg = "Script Error: " . trim($result['stderr']);
        } else {
            $msg = "Invalid Response";
        }
    }
    
    if ($isSuccess) {
        $successCount++;
        echo "SUCCESS - $msg\n";
    } else {
        echo "FAILED - $msg\n";
    }
}

echo "\n[연동 데이터 (Solapi/Kakao) 설정 점검]\n";
$envPath = $baseDir . '.env';
if (file_exists($envPath)) {
    $envContent = file_get_contents($envPath);
    $keys = ['SOLAPI_API_KEY', 'SOLAPI_API_SECRET', 'SOLAPI_PFID'];
    $foundKeys = 0;
    foreach ($keys as $key) {
        if (preg_match("/$key\s*=\s*([^\s]+)/", $envContent, $matches)) {
            $val = trim($matches[1]);
            if (!empty($val) && $val !== '""' && $val !== "''") {
                echo "- $key: 설정됨 (OK)\n";
                $foundKeys++;
            } else {
                echo "- $key: 비어있음 (WARNING)\n";
            }
        } else {
            echo "- $key: 설정 파일에 없음 (MISSING)\n";
        }
    }
    $matchRate = round(($foundKeys / count($keys)) * 100);
    echo ">> 설정 일치율: {$matchRate}%\n";
} else {
    echo ">> .env 파일 없음 (0%)\n";
}

echo "\n[종합 결과]\n";
$apiRate = round(($successCount / $totalCount) * 100);
echo "API 정상 호출 성공률: {$apiRate}% ($successCount/$totalCount)\n";

?>
