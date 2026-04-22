<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

// DB 연결 및 데이터 조회 로직은 excel과 동일
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
} catch (Exception $e) { die("DB Error"); }

$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$status = $_GET['status'] ?? '';
$q = $_GET['q'] ?? '';

$where = ["1=1"];
$params = [];
$titleDate = "";

if ($start_date) {
    $where[] = "reserved_date >= :start_date";
    $params[':start_date'] = $start_date;
    $titleDate .= $start_date;
}
if ($end_date) {
    $where[] = "reserved_date <= :end_date";
    $params[':end_date'] = $end_date;
    $titleDate .= " ~ " . $end_date;
}
if ($status) {
    $where[] = "status = :status";
    $params[':status'] = $status;
}
if ($q) {
    $where[] = "(name LIKE :q OR phone LIKE :q OR group_name LIKE :q)";
    $params[':q'] = "%$q%";
}

$sql = "SELECT * FROM group_reservations WHERE " . implode(" AND ", $where) . " ORDER BY reserved_date ASC, slot_code ASC";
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
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>예약현황 인쇄</title>
    <style>
        body { font-family: 'Malgun Gothic', sans-serif; font-size: 12px; }
        h1 { text-align: center; font-size: 18px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: center; }
        th { background-color: #f0f0f0; }
        .text-left { text-align: left; }
        .print-btn { text-align: center; margin-bottom: 20px; }
        @media print {
            .print-btn { display: none; }
        }
    </style>
</head>
<body>
    <div class="print-btn">
        <button onclick="window.print()" style="padding:10px 20px; cursor:pointer;">인쇄하기 (PDF 저장)</button>
    </div>

    <h1>단체예약 현황 <?php echo $titleDate ? "($titleDate)" : "(전체)"; ?></h1>
    
    <table>
        <thead>
            <tr>
                <th width="40">ID</th>
                <th width="80">예약일</th>
                <th width="60">회차</th>
                <th width="100">단체명</th>
                <th width="80">대표자</th>
                <th width="100">연락처</th>
                <th width="50">인원</th>
                <th width="180">인원 구성</th>
                <th width="70">예상금액</th>
                <th width="60">상태</th>
                <th>메모</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
            <tr><td colspan="9">데이터가 없습니다.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r): 
                    $st = $r['status'];
                    if ($st == 'confirmed') $st = '확정';
                    elseif ($st == 'cancelled') $st = '취소';
                    elseif ($st == 'pending') $st = '대기';
                ?>
                <tr>
                    <td><?php echo $r['id']; ?></td>
                    <td><?php echo $r['reserved_date']; ?></td>
                    <td><?php echo htmlspecialchars($r['slot_code']); ?></td>
                    <td class="text-left"><?php echo htmlspecialchars($r['group_name']); ?></td>
                    <td><?php echo htmlspecialchars($r['name']); ?></td>
                    <td><?php echo htmlspecialchars($r['phone']); ?></td>
                    <td><?php echo number_format($r['people_count']); ?></td>
                    <td class="text-left"><?php echo htmlspecialchars(format_breakdown($r, $pricingLabelById, $pricingLabelByCode, $pricingAmountById, $pricingAmountByCode)); ?></td>
                    <td><?php echo number_format((int)($r['total_amount'] ?? 0)); ?></td>
                    <td><?php echo $st; ?></td>
                    <td class="text-left"><?php echo htmlspecialchars($r['memo']); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div style="text-align:right; margin-top:10px;">
        출력일시: <?php echo date('Y-m-d H:i:s'); ?>
    </div>

    <script>
        // 자동 인쇄 대화상자 띄우기
        window.onload = function() {
            // window.print(); 
        }
    </script>
</body>
</html>
