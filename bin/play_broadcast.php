<?php
/**
 * CLI Script for Broadcasting System
 * Usage: php play_broadcast.php
 * Add to crontab: * * * * * /usr/bin/php /home/plant/html/bin/play_broadcast.php
 */

define('BASE_PATH', __DIR__ . '/..');

require_once BASE_PATH . '/admin/config/Database.php';

// Helper function to play audio (Adjust command for your OS)
// Helper function to play audio (Adjust command for your OS)
function playAudio($path) {
    if (!file_exists($path)) {
        echo "[Error] File not found: $path\n";
        return;
    }
    
    // Command selection based on OS/availability
    $cmd = "";
    
    if (trim(shell_exec('which cvlc'))) {
        $cmd = "cvlc --play-and-exit " . escapeshellarg($path) . " > /dev/null 2>&1 &";
    } elseif (trim(shell_exec('which mpg123'))) {
        $cmd = "mpg123 " . escapeshellarg($path) . " > /dev/null 2>&1 &";
    } elseif (trim(shell_exec('which ffplay'))) {
        $cmd = "ffplay -nodisp -autoexit " . escapeshellarg($path) . " > /dev/null 2>&1 &";
    } else {
        echo "[Error] No suitable audio player found (cvlc, mpg123, or ffplay).\n";
        return;
    }
    
    echo "[Playing] " . basename($path) . " using " . explode(' ', $cmd)[0] . "\n";
    exec($cmd);
}

// Logic similar to MessageController::poll()
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $now = time();
    $currentDate = date('Y-m-d', $now);
    $currentMonth = (int)date('n', $now);
    $currentDay = date('w', $now);
    $currentTime = date('H:i', $now);
    
    // Season Logic
    $season = 'all';
    if ($currentMonth >= 3 && $currentMonth <= 5) $season = 'spring';
    elseif ($currentMonth >= 6 && $currentMonth <= 8) $season = 'summer';
    elseif ($currentMonth >= 9 && $currentMonth <= 11) $season = 'fall';
    else $season = 'winter';

    // 1. One-time Reservation
    $stmt = $pdo->prepare("SELECT * FROM " . DB_PREFIX . "messages WHERE is_reserved = 1 AND is_active = 1 AND play_datetime LIKE ? LIMIT 1");
    $targetMin = date('Y-m-d H:i', $now);
    $stmt->execute([$targetMin . '%']);
    $reserved = $stmt->fetch(PDO::FETCH_OBJ);
    
    if ($reserved) {
        $last = strtotime($reserved->last_played_at ?? '1970-01-01');
        if (time() - $last > 60) {
            playAudio(BASE_PATH . $reserved->audio_path);
            $pdo->prepare("UPDATE " . DB_PREFIX . "messages SET is_active = 0, last_played_at = NOW() WHERE id = ?")->execute([$reserved->id]);
            exit;
        }
    }

    // 2. Repeat Schedule
    // Check holiday exclusion
    $isHoliday = false;
    $hStmt = $pdo->prepare("SELECT 1 FROM " . DB_PREFIX . "holidays WHERE date = ?");
    $hStmt->execute([$currentDate]);
    if ($hStmt->fetch()) $isHoliday = true;

    $sql = "SELECT * FROM " . DB_PREFIX . "messages WHERE is_repeat = 1 AND is_active = 1 AND play_time LIKE ? AND (season = 'all' OR season = ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["{$currentTime}%", $season]);
    $repeats = $stmt->fetchAll(PDO::FETCH_OBJ);

    foreach ($repeats as $row) {
        if ($row->exclude_holiday == 1 && $isHoliday) continue;
        
        $days = explode(',', $row->days_of_week ?? '');
        if (!in_array((string)$currentDay, $days)) continue;
        
        $last = strtotime($row->last_played_at ?? '1970-01-01');
        if (time() - $last < 60) continue;
        
        playAudio(BASE_PATH . $row->audio_path);
        
        $pdo->prepare("UPDATE " . DB_PREFIX . "messages SET last_played_at = NOW() WHERE id = ?")->execute([$row->id]);
        
        // Play one at a time for collision? Or allow overlap? 
        // Break to prevent multiple voices overlap unless intended.
        break; 
    }
    
} catch (Exception $e) {
    echo "[Exception] " . $e->getMessage() . "\n";
}
