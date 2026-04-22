<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

// 관리자 권한 체크 (생략 - 세션이 필요하면 추가)
// session_start(); if (!isset($_SESSION['admin_id'])) { die('Unauthorized'); }

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="reservations_' . date('Ymd_His') . '.xls"');
header('Cache-Control: max-age=0');

// DB 연결
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
} catch (Exception $e) {
    die("DB Error");
}

// 파라미터
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$status = $_GET['status'] ?? '';
$q = $_GET['q'] ?? '';

// 쿼리 빌드
$where = ["1=1"];
$params = [];

if ($start_date) {
    $where[] = "reserved_date >= :start_date";
    $params[':start_date'] = $start_date;
}
if ($end_date) {
    $where[] = "reserved_date <= :end_date";
    $params[':end_date'] = $end_date;
}
if ($status) {
    $where[] = "status = :status";
    $params[':status'] = $status;
}
if ($q) {
    $where[] = "(name LIKE :q OR phone LIKE :q OR group_name LIKE :q)";
    $params[':q'] = "%$q%";
}

$sql = "SELECT r.*, t.slot_label 
        FROM group_reservations r 
        LEFT JOIN group_reservation_timeslots t ON r.reserved_date = t.reserved_date AND r.slot_code = t.slot_code 
        WHERE " . implode(" AND ", $where) . " ORDER BY r.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// pricing label map (id/code -> label) for export formatting
$pricingLabelById = [];
$pricingLabelByCode = [];
$pricingAmountById = [];
$pricingAmountByCode = [];
try {
    $ps = $pdo->query("SELECT id, label, code, amount FROM group_reservation_pricing_base WHERE active=1 ORDER BY sort_order ASC, id ASC");
    $plist = $ps->fetchAll(PDO::FETCH_ASSOC);
    foreach ($plist as $p) {
        $pid = (int)($p['id'] ?? 0);
        $plabel = (string)($p['label'] ?? '');
        $pcode = (string)($p['code'] ?? '');
        $pamt = (int)($p['amount'] ?? 0);
        if ($pid > 0) {
            if ($plabel !== '') $pricingLabelById[$pid] = $plabel;
            $pricingAmountById[$pid] = $pamt;
        }
        if ($pcode !== '') {
            if ($plabel !== '') $pricingLabelByCode[$pcode] = $plabel;
            $pricingAmountByCode[$pcode] = $pamt;
        }
    }
} catch (Exception $e) {
    // ignore mapping errors and fallback to existing behavior
}

function format_breakdown($r, $pricingLabelById = [], $pricingLabelByCode = [], $pricingAmountById = [], $pricingAmountByCode = []) {
    $parts = [];
    $bdRaw = $r['pricing_breakdown'] ?? null;
    if ($bdRaw) {
        $bd = json_decode($bdRaw, true);
        if (is_array($bd)) {
            foreach ($bd as $it) {
                $pid = (int)($it['id'] ?? 0);
                $code = (string)($it['code'] ?? '');
                $label = (string)($it['label'] ?? '');
                if ($label === '') {
                    if ($pid > 0 && isset($pricingLabelById[$pid])) $label = (string)$pricingLabelById[$pid];
                    else if ($code !== '' && isset($pricingLabelByCode[$code])) $label = (string)$pricingLabelByCode[$code];
                    else $label = $code !== '' ? $code : (string)$pid;
                }
                $cnt = (int)($it['count'] ?? 0);
                $unit = (int)($it['amount'] ?? 0);
                if ($unit <= 0) {
                    if ($pid > 0 && isset($pricingAmountById[$pid])) $unit = (int)$pricingAmountById[$pid];
                    else if ($code !== '' && isset($pricingAmountByCode[$code])) $unit = (int)$pricingAmountByCode[$code];
                }
                if ($cnt <= 0) continue;
                if ($unit > 0) $parts[] = $label . ':' . $cnt . '(' . $unit . ')';
                else $parts[] = $label . ':' . $cnt;
            }
        }
    } else {
        $c = (int)($r['child_count'] ?? 0); if ($c > 0) $parts[] = '어린이:' . $c;
        $t = (int)($r['teen_count'] ?? 0); if ($t > 0) $parts[] = '청소년·군인:' . $t;
        $a = (int)($r['adult_count'] ?? 0); if ($a > 0) $parts[] = '일반:' . $a;
    }
    $f = (int)($r['free_count'] ?? 0);
    if ($f > 0) $parts[] = '무료:' . $f;
    return implode(' / ', $parts);
}

// 엑셀 내용 출력 (HTML Table 방식)
echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
echo '<table border="1">';
echo '<tr style="background-color:#eee;">
        <th>ID</th>
        <th>예약일</th>
        <th>이름</th>
        <th>연락처</th>
        <th>단체명</th>
        <th>인원</th>
        <th>인원 구성</th>
        <th>회차</th>
        <th>예상금액</th>
        <th>상태</th>
        <th>메모</th>
        <th>등록일</th>
      </tr>';

foreach ($rows as $r) {
    if (empty($r['slot_label']) && !empty($r['slot_code'])) {
        // Fallback if no label found
        $sc = $r['slot_code'];
        if (preg_match('/^(\d{1,2})-(\d{1,2})$/', $sc, $m)) {
            $sc = sprintf('%02d:00 ~ %02d:00', $m[1], $m[2]);
        }
        $r['slot_label'] = $sc;
    }
    
    // Date + Slot Label format: 2026년 2월 15일 1회차
    $dateStr = date('Y년 n월 j일', strtotime($r['reserved_date']));
    $slotStr = $dateStr . ' ' . ($r['slot_label'] ?? '');

    // Phone formatting
    $ph = preg_replace('/[^0-9]/', '', $r['phone']);
    if (substr($ph, 0, 2) === '10' && strlen($ph) === 10) {
        $ph = '0' . $ph;
    }
    if (strlen($ph) === 11) {
        $ph = substr($ph, 0, 3) . '-' . substr($ph, 3, 4) . '-' . substr($ph, 7);
    } elseif (strlen($ph) === 10) {
        $ph = substr($ph, 0, 3) . '-' . substr($ph, 3, 3) . '-' . substr($ph, 6);
    }
    // Allow other formats to pass through or just keep as is if not 10/11 digits
    
    $statusMap = [
        'pending' => '대기',
        'confirmed' => '확정',
        'cancelled' => '취소'
    ];
    $st = $statusMap[$r['status'] ?? ''] ?? $r['status'];
    
    echo '<tr>';
    echo '<td>' . $r['id'] . '</td>';
    echo '<td>' . $r['reserved_date'] . '</td>';
    echo '<td>' . htmlspecialchars($r['name']) . '</td>';
    echo '<td style="mso-number-format:\'\@\'">' . htmlspecialchars($ph) . '</td>';
    echo '<td>' . htmlspecialchars($r['group_name']) . '</td>';
    echo '<td>' . $r['people_count'] . '</td>';
    echo '<td>' . htmlspecialchars(format_breakdown($r, $pricingLabelById, $pricingLabelByCode, $pricingAmountById, $pricingAmountByCode)) . '</td>';
    echo '<td>' . htmlspecialchars($slotStr) . '</td>';
    echo '<td>' . number_format((int)($r['total_amount'] ?? 0)) . '</td>';
    echo '<td>' . $st . '</td>';
    echo '<td>' . htmlspecialchars($r['memo']) . '</td>';
    echo '<td>' . $r['created_at'] . '</td>';
    echo '</tr>';
}
echo '</table>';
