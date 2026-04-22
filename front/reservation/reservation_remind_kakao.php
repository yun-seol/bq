<?php

if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "This script must be run from CLI.\n");
    exit(1);
}

date_default_timezone_set('Asia/Seoul');

$opts = getopt('', [
    'date::',       // YYYY-MM-DD; default: tomorrow
    'dry-run',      // do not send
    'force',        // ignore duplicate-send check
    'template::',   // override template id for customer
]);

$now = new DateTime('now', new DateTimeZone('Asia/Seoul'));
$targetDate = isset($opts['date']) && $opts['date'] !== false && (string)$opts['date'] !== ''
    ? (string)$opts['date']
    : (clone $now)->modify('+1 day')->format('Y-m-d');

$dryRun = isset($opts['dry-run']);
$force = isset($opts['force']);
$overrideTemplateRes = isset($opts['template']) && $opts['template'] !== false && (string)$opts['template'] !== ''
    ? (string)$opts['template']
    : (getenv('SOLAPI_TEMPLATE_ID_REMIND') ?: null);

$root = dirname(__DIR__, 2); // /home/plant/html

require_once $root . '/admin/config/Database.php';
require_once $root . '/admin/config/config.php';
require_once $root . '/admin/services/NotificationService.php';

$lockPath = '/tmp/group_reservation_reminder_kakao.lock';
$lockFp = @fopen($lockPath, 'c');
if ($lockFp === false) {
    fwrite(STDERR, "Failed to open lock file: {$lockPath}\n");
    exit(2);
}
if (!flock($lockFp, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Another reminder job is running.\n");
    exit(0);
}

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, "DB connection failed\n");
    exit(3);
}

$notifier = new NotificationService();
if (!$notifier->ready()) {
    fwrite(STDERR, "NotificationService is not configured (missing SOLAPI env vars).\n");
    exit(4);
}

$runDate = $now->format('Y-m-d');

$sql = "
SELECT
  r.id,
  r.reserved_date,
  r.slot_code,
  r.name,
  r.phone,
  r.people_count,
  r.child_count,
  r.teen_count,
  r.adult_count,
  r.free_count,
  r.status,
  t.start_time,
  t.end_time,
  t.slot_label
FROM group_reservations r
LEFT JOIN group_reservation_timeslots t
  ON t.reserved_date = r.reserved_date
 AND t.slot_code = r.slot_code
WHERE r.reserved_date = ?
  AND r.status IN ('pending','confirmed')
  AND r.phone IS NOT NULL
  AND r.phone <> ''
ORDER BY r.id ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$targetDate]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($rows);
echo "Target date: {$targetDate}\n";
echo "Candidates: {$total}\n";

$sent = 0;
$skipped = 0;
$failed = 0;

$chk = $pdo->prepare("SELECT 1 FROM group_reservation_audit_log WHERE action=? AND entity='reservation' AND entity_id=? AND DATE(created_at)=? LIMIT 1");
$ins = $pdo->prepare("INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)");

foreach ($rows as $r) {
    $id = (string)($r['id'] ?? '');
    $phone = (string)($r['phone'] ?? '');

    if (!$force) {
        $chk->execute(['reservation_reminder_kakao', $id, $runDate]);
        if ($chk->fetchColumn()) {
            $skipped++;
            echo "SKIP id={$id} already reminded today\n";
            continue;
        }
    }

    $people = (int)($r['people_count'] ?? 0);
    $child = (int)($r['child_count'] ?? 0);
    $teen = (int)($r['teen_count'] ?? 0);
    $adult = (int)($r['adult_count'] ?? 0);

    $vars = [
        '#{res-name}' => (string)($r['name'] ?? ''),
        '#{res-date}' => (string)($r['reserved_date'] ?? ''),
        '#{res-nums}' => (string)max(0, $people - 1),
        '#{res-phone}' => (string)$phone,
        '#{child-num}' => (string)$child,
        '#{citizen-num}' => '0',
        '#{general-num}' => (string)$adult,
        '#{mulitcitizen-num}' => '0',
        '#{fresh-num}' => (string)$teen,
        '#{free-num}' => (string)max(0, (int)($r['free_count'] ?? 0)),
    ];

    $details = [
        'run_date' => $runDate,
        'target_date' => $targetDate,
        'reserved_date' => (string)($r['reserved_date'] ?? ''),
        'slot_code' => (string)($r['slot_code'] ?? ''),
        'people_count' => $people,
        'free_count' => (int)($r['free_count'] ?? 0),
        'status' => (string)($r['status'] ?? ''),
    ];

    if ($dryRun) {
        $sent++;
        echo "DRYRUN id={$id} phone={$phone}\n";
        try {
            $ins->execute([
                'reservation_reminder_kakao_dryrun',
                'reservation',
                $id,
                json_encode($details, JSON_UNESCAPED_UNICODE),
                'cli',
            ]);
        } catch (Throwable $e) { /* ignore */ }
        continue;
    }

    try {
        $notifier->sendReservationKakao($phone, $vars, $overrideTemplateRes, '', null);
        $sent++;
        echo "SENT id={$id} phone={$phone}\n";
        try {
            $ins->execute([
                'reservation_reminder_kakao',
                'reservation',
                $id,
                json_encode($details, JSON_UNESCAPED_UNICODE),
                'cli',
            ]);
        } catch (Throwable $e) { /* ignore */ }
    } catch (Throwable $e) {
        $failed++;
        echo "FAIL id={$id} msg=" . $e->getMessage() . "\n";
        try {
            $details['error'] = $e->getMessage();
            $ins->execute([
                'reservation_reminder_kakao_failed',
                'reservation',
                $id,
                json_encode($details, JSON_UNESCAPED_UNICODE),
                'cli',
            ]);
        } catch (Throwable $e2) { /* ignore */ }
    }
}

echo "Done. sent={$sent} skipped={$skipped} failed={$failed}\n";

flock($lockFp, LOCK_UN);
@fclose($lockFp);
