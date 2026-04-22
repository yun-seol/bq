<?php
/**
 * Message API Controller (Broadcasting System)
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/Database.php';

class MessageController extends BaseController {
    protected $table = DB_PREFIX . 'messages';
    protected $tableHolidays = DB_PREFIX . 'holidays'; // Holiday table
    private static bool $columnsEnsured = false;
    

    public function __construct() {
        parent::__construct();
        $this->allowedRoles = ['super', 'admin', 'editor'];
        $this->ensureSchema();
    }

    // GET /admin/api/messages
    public function get() {
        try {
            // Check for POLL action
            if (isset($_GET['action']) && $_GET['action'] === 'poll') {
                $this->poll();
                return;
            }

            // Return ElevenLabs voices (Korean-supported only) for create form
            if (isset($_GET['action']) && $_GET['action'] === 'voices') {
                $this->listVoices();
                return;
            }

            $params = $this->getPaginationParams();
            $page = $params['page'];
            $perPage = $params['per_page'];
            $offset = $params['offset'];

            $filters = [];
            $where = ' WHERE 1=1 ';
            
            // Search
            if (isset($_GET['q']) && $_GET['q'] !== '') {
                $where .= " AND (title LIKE ? OR content LIKE ?)";
                $q = '%' . $_GET['q'] . '%';
                $filters[] = $q;
                $filters[] = $q;
            }
            
            // Filter by Active
            if (isset($_GET['is_active']) && $_GET['is_active'] !== '') {
                $where .= " AND is_active = ?";
                $filters[] = (int)$_GET['is_active'];
            }

            $row = $this->db->query("SELECT COUNT(*) AS cnt FROM {$this->table} {$where}", $filters)->first();
            $total = (int)($row->cnt ?? 0);

            $items = $this->db->query(
                "SELECT * FROM {$this->table} {$where} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}",
                $filters
            )->results();

            $this->sendSuccess($this->paginate($items, (int)$total, $page, $perPage));
        } catch (\Throwable $e) {
            $this->sendError('Failed to fetch messages.', ['detail' => $e->getMessage()], 500);
        }
    }

    private function listVoices() {
        try {
            $voices = $this->fetchElevenLabsVoices();
            $items = [];

            foreach ($voices as $voice) {
                $isKorean = $this->isKoreanSupportedVoice($voice);
                $gender = $this->extractVoiceGender($voice);
                $age = $this->extractVoiceAge($voice);

                // Requested list profile: young + korean + female
                if (!($isKorean && $gender === 'female' && $age === 'young')) {
                    continue;
                }

                $voiceId = (string)($voice['voice_id'] ?? '');
                if ($voiceId === '') {
                    continue;
                }

                $name = (string)($voice['name'] ?? $voiceId);
                $previewUrl = (string)($voice['preview_url'] ?? '');
                $labels = isset($voice['labels']) && is_array($voice['labels']) ? $voice['labels'] : [];
                $locale = (string)($labels['locale'] ?? '');

                $items[] = [
                    'voice_id' => $voiceId,
                    'name' => $name,
                    'gender' => $gender,
                    'age' => $age,
                    'korean_supported' => $isKorean,
                    'locale' => $locale,
                    'preview_url' => $previewUrl,
                ];
            }

            usort($items, function ($a, $b) {
                return strcmp($a['name'], $b['name']);
            });

            $this->sendSuccess($items);
        } catch (\Throwable $e) {
            $this->sendError('보이스 목록을 불러오지 못했습니다.', ['detail' => $e->getMessage()], 500);
        }
    }

    // Poll for playable properties
    private function poll() {
        $now = time();
        $currentDate = date('Y-m-d', $now);
        $currentMonth = (int)date('n', $now);
        $currentDay = date('w', $now); // 0=Sun, 6=Sat
        $currentTimeHourMin = date('H:i', $now); // HH:MM
        $currentDateTime = date('Y-m-d H:i:s', $now);

        // Determine Season
        $season = 'all';
        if ($currentMonth >= 3 && $currentMonth <= 5) $season = 'spring';
        elseif ($currentMonth >= 6 && $currentMonth <= 8) $season = 'summer';
        elseif ($currentMonth >= 9 && $currentMonth <= 11) $season = 'fall';
        else $season = 'winter';

        // Check if today is a holiday
        $isHoliday = $this->isHoliday($currentDate);

        // 1. Check Reservation (One-time exact match)
        // Play if: is_reserved=1, is_active=1, play_datetime matches current minute
        // And not played yet (last_played_at check)
        
        // We match minute precision: play_datetime BETWEEN now_minute_start AND now_minute_end
        // Actually, just match LIKE 'YYYY-MM-DD HH:MM%'
        $targetMin = date('Y-m-d H:i', $now);
        
        $reserved = $this->db->query(
            "SELECT * FROM {$this->table} WHERE is_reserved = 1 AND is_active = 1 AND play_datetime LIKE ? LIMIT 1",
            [$targetMin . '%']
        )->first();

        if ($reserved) {
            // Check if already played
            if ($this->hasPlayedRecently($reserved)) {
                // Already played
            } else {
                $this->markPlayed($reserved->id);
                // If it's a one-time reservation, maybe deactivate it? 
                // User said "Reservation Y/N", usually implies one-time. 
                // Let's deactivate it to be safe, or just let last_played_at handle it.
                // Assuming "Reservation" means one specific time.
                $this->db->query("UPDATE {$this->table} SET is_active = 0 WHERE id = ?", [$reserved->id]);
                
                $this->sendResponse(200, ['success' => true, 'data' => $reserved]);
                return;
            }
        }

        // 2. Check Repeat (Scheduled)
        // Play if: is_repeat=1, is_active=1
        // Season match
        // Day match
        // Time match
        // Exclude Holiday logic
        
        $sql = "SELECT * FROM {$this->table} WHERE is_repeat = 1 AND is_active = 1 AND play_time LIKE ? AND (season = 'all' OR season = ?)";
        $rows = $this->db->query($sql, ["{$currentTimeHourMin}%", $season])->results();

        foreach ($rows as $row) {
            // Check Holiday Exclusion
            if ($row->exclude_holiday == 1 && $isHoliday) {
                continue; // Skip if today is holiday and we exclude holidays
            }

            // Check Day of Week
            $days = $row->days_of_week ? explode(',', $row->days_of_week) : [];
            if (!in_array((string)$currentDay, $days)) {
                continue;
            }

            // Check if played recently (within 60s)
            if ($this->hasPlayedRecently($row)) {
                continue;
            }

            // Play
            $this->markPlayed($row->id);
            $this->sendResponse(200, ['success' => true, 'data' => $row]);
            return;
        }

        // Nothing to play
        $this->sendResponse(200, ['data' => null]); 
    }

    private function hasPlayedRecently($item) {
        if (!$item->last_played_at) return false;
        $last = strtotime($item->last_played_at);
        // If played within last 60 seconds
        return (time() - $last < 60);
    }

    private function markPlayed($id) {
        $this->db->query("UPDATE {$this->table} SET last_played_at = NOW() WHERE id = ?", [$id]);
    }

    private function isHoliday($date) {
        try {
            // Check holidays table
            $res = $this->db->query("SELECT 1 FROM {$this->tableHolidays} WHERE date = ?", [$date])->first();
            return (bool)$res;
        } catch(\Exception $e) {
            return false;
        }
    }

    // GET /admin/api/messages/{id}
    public function getOne($id) {
        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) { return $this->sendError('Message not found.', [], 404); }
        $this->sendSuccess($item);
    }

    // POST /admin/api/messages
    public function post() {
        if (isset($_GET['action']) && $_GET['action'] === 'preview_tts') {
            $this->previewTts();
            return;
        }

        $data = $this->getRequestData();
        $rules = ['title' => 'required', 'content' => 'required'];
        $errors = $this->validate($data, $rules);
        if (!empty($errors)) { return $this->sendError('Validation Error.', $errors, 422); }

        $content = $data['content'];
        $voiceModel = $this->normalizeVoiceModel($data['voice_model'] ?? null);

        try {
            // 1. Generate & Convert Audio
            $audioUrl = $this->generateAndConvertAudio($content, $voiceModel);

            // 2. Prepare Data
            $payload = [
                'title' => trim($data['title']),
                'content' => $content,
                'audio_path' => $audioUrl,
                'voice_model' => $voiceModel,
                'is_reserved' => isset($data['is_reserved']) ? (int)$data['is_reserved'] : 0,
                'play_datetime' => !empty($data['play_datetime']) ? $data['play_datetime'] : null,
                'is_repeat' => isset($data['is_repeat']) ? (int)$data['is_repeat'] : 0,
                'season' => $data['season'] ?? 'all',
                'days_of_week' => isset($data['days_of_week']) ? implode(',', (array)$data['days_of_week']) : null,
                'play_time' => !empty($data['play_time']) ? $data['play_time'] : null,
                'exclude_holiday' => isset($data['exclude_holiday']) ? (int)$data['exclude_holiday'] : 0,
                'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
                'created_by' => $this->userId ?? 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'last_played_at' => null
            ];

            // Validation logic for combinations
            if ($payload['is_reserved'] && empty($payload['play_datetime'])) {
                return $this->sendError('예약 일시를 입력해주세요.', [], 422);
            }
            if ($payload['is_repeat'] && empty($payload['play_time'])) {
                return $this->sendError('반복 재생 시간을 입력해주세요.', [], 422);
            }

            $cols = array_keys($payload);
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            $sql = "INSERT INTO {$this->table} (" . implode(', ', $cols) . ") VALUES ({$placeholders})";
            $values = array_values($payload);

            $this->db->query($sql, $values);
            $id = $this->db->lastInsertId();
            $created = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [$id])->first();

            $this->sendResponse(201, ['success' => true, 'message' => 'Message created.', 'data' => $created]);

        } catch (\Exception $e) {
            error_log("Message Create Error: " . $e->getMessage());
            $this->sendError('Error creating message: ' . $e->getMessage(), [], 500);
        }
    }

    private function previewTts() {
        $data = $this->getRequestData();
        $text = trim((string)($data['text'] ?? ''));
        $voiceModel = $this->normalizeVoiceModel($data['voice_model'] ?? null);

        if ($text === '') {
            return $this->sendError('테스트 문장을 입력해주세요.', [], 422);
        }
        if (mb_strlen($text, 'UTF-8') > 300) {
            return $this->sendError('테스트 문장은 300자 이하로 입력해주세요.', [], 422);
        }

        try {
            $audioUrl = $this->generateAndConvertAudio($text, $voiceModel, 'preview');
            $this->sendSuccess([
                'audio_path' => $audioUrl,
                'voice_model' => $voiceModel,
            ], '미리듣기 오디오가 생성되었습니다.');
        } catch (\Throwable $e) {
            $this->sendError('미리듣기 생성 실패: ' . $e->getMessage(), [], 500);
        }
    }

    // PUT /admin/api/messages/{id}
    public function put($id = null) {
        if ($id === null) { $id = $_GET['id'] ?? null; }
        if (!$id) { return $this->sendError('ID required.', [], 400); }

        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) { return $this->sendError('Message not found.', [], 404); }

        $data = $this->getRequestData();
        $sets = [];
        $vals = [];
        $requestedVoiceModel = array_key_exists('voice_model', $data) ? $data['voice_model'] : ($item->voice_model ?? null);
        $currentVoiceModel = $this->normalizeVoiceModel($item->voice_model ?? null);
        $targetVoiceModel = $this->normalizeVoiceModel($requestedVoiceModel);
        $contentForAudio = $item->content;
        $shouldRegenerateAudio = false;

        if (isset($data['content']) && $data['content'] !== $item->content) {
            $contentForAudio = $data['content'];
            $shouldRegenerateAudio = true;
        }

        if (array_key_exists('voice_model', $data) && $targetVoiceModel !== $currentVoiceModel) {
            $shouldRegenerateAudio = true;
        }

        if ($shouldRegenerateAudio) {
            try {
                $audioUrl = $this->generateAndConvertAudio($contentForAudio, $targetVoiceModel);
                $sets[] = "audio_path = ?";
                $vals[] = $audioUrl;
            } catch (\Exception $e) {
                return $this->sendError('Audio generation failed: ' . $e->getMessage());
            }
        }

        $simpleFields = [
            'title', 'content', 'play_datetime', 'play_time', 'season', 
             'is_reserved', 'is_repeat', 'exclude_holiday', 'is_active'
        ];

        foreach ($simpleFields as $f) {
            if (array_key_exists($f, $data)) {
                $sets[] = "$f = ?";
                $val = $data[$f];
                // Boolean/Int conversions
                if (in_array($f, ['is_reserved', 'is_repeat', 'exclude_holiday', 'is_active'])) {
                    $val = (int)$val;
                }
                // Null conversions for empty strings
                if (empty($val) && in_array($f, ['play_datetime', 'play_time'])) {
                    $val = null;
                }
                $vals[] = $val;
            }
        }

        if (array_key_exists('voice_model', $data)) {
            $sets[] = "voice_model = ?";
            $vals[] = $targetVoiceModel;
        }

        if (array_key_exists('days_of_week', $data)) {
            $sets[] = "days_of_week = ?";
            $vals[] = isset($data['days_of_week']) ? implode(',', (array)$data['days_of_week']) : null;
        }

        $sets[] = 'updated_at = ?';
        $vals[] = date('Y-m-d H:i:s');
        $vals[] = (int)$id;

        if (empty($sets)) { return $this->sendError('No changes.', [], 400); }

        try {
            $sql = "UPDATE {$this->table} SET " . implode(', ', $sets) . " WHERE id = ?";
            $this->db->query($sql, $vals);
            $updated = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
            $this->sendSuccess($updated, 'Message updated.');
        } catch (\Exception $e) {
             error_log("Update Error: ".$e->getMessage());
             $this->sendError('Update failed: '.$e->getMessage());
        }
    }

    // DELETE /admin/api/messages/{id}
    public function delete($id = null) {
        if ($id === null) { $id = $_GET['id'] ?? null; }
        if (!$id) { return $this->sendError('ID required.', [], 400); }

        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) { return $this->sendError('Message not found.', [], 404); }

        // Remove file
        if (!empty($item->audio_path)) {
            $filePath = __DIR__ . '/../../' . ltrim($item->audio_path, '/');
            if (file_exists($filePath)) { @unlink($filePath); }
        }

        $this->db->query("DELETE FROM {$this->table} WHERE id = ?", [(int)$id]);
        $this->sendSuccess(null, 'Message deleted.');
    }

    // ElevenLabs API Configuration
    private const ELEVENLABS_API_KEY = 'sk_8a7bf1c86ff94f21a48684d938cfca15d71896ab66e3d9e8';
    private const ELEVENLABS_VOICE_ID = 'KlstlYt9VVf3zgie2Oht'; // User requested voice

    private function getElevenLabsApiKey(): string {
        $candidates = [
            getenv('ELEVENLABS_API_KEY') ?: null,
            $_ENV['ELEVENLABS_API_KEY'] ?? null,
            self::ELEVENLABS_API_KEY,
        ];

        foreach ($candidates as $candidate) {
            $key = trim((string)$candidate);
            if ($key !== '') {
                return $key;
            }
        }

        return '';
    }

    private function normalizeVoiceModel($voiceModel): string {
        $voiceModel = trim((string)$voiceModel);
        if ($voiceModel === '') {
            return self::ELEVENLABS_VOICE_ID;
        }
        if (!preg_match('/^[A-Za-z0-9_-]{8,120}$/', $voiceModel)) {
            return self::ELEVENLABS_VOICE_ID;
        }
        return $voiceModel;
    }

    private function fetchElevenLabsVoices(): array {
        $cacheFile = sys_get_temp_dir() . '/elevenlabs_voices_cache.json';
        $cacheTtl = 300;

        if (is_file($cacheFile) && (time() - filemtime($cacheFile) < $cacheTtl)) {
            $cached = json_decode((string)file_get_contents($cacheFile), true);
            if (is_array($cached) && isset($cached['voices']) && is_array($cached['voices'])) {
                return $cached['voices'];
            }
        }

        $apiKey = $this->getElevenLabsApiKey();
        if ($apiKey === '') {
            throw new \RuntimeException('ELEVENLABS_API_KEY가 설정되지 않았습니다.');
        }

        $ch = curl_init('https://api.elevenlabs.io/v1/voices');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'xi-api-key: ' . $apiKey
        ]);

        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlErr) {
            throw new \RuntimeException('ElevenLabs 연결 실패: ' . ($curlErr ?: '알 수 없는 오류'));
        }

        $json = json_decode($response, true);
        if ($httpCode !== 200 || !is_array($json)) {
            $detail = '';
            if (is_array($json) && isset($json['detail']['message'])) {
                $detail = (string)$json['detail']['message'];
            }
            throw new \RuntimeException('ElevenLabs 응답 오류(' . $httpCode . ')' . ($detail !== '' ? ': ' . $detail : ''));
        }

        $voices = isset($json['voices']) && is_array($json['voices']) ? $json['voices'] : [];
        @file_put_contents($cacheFile, json_encode(['voices' => $voices], JSON_UNESCAPED_UNICODE));
        return $voices;
    }

    private function extractVoiceGender(array $voice): string {
        $labels = isset($voice['labels']) && is_array($voice['labels']) ? $voice['labels'] : [];
        $gender = strtolower(trim((string)($labels['gender'] ?? '')));
        if ($gender === 'male' || $gender === 'female') {
            return $gender;
        }
        return 'unknown';
    }

    private function extractVoiceAge(array $voice): string {
        $labels = isset($voice['labels']) && is_array($voice['labels']) ? $voice['labels'] : [];
        $age = strtolower(trim((string)($labels['age'] ?? '')));
        if (in_array($age, ['young', 'middle_aged', 'old'], true)) {
            return $age;
        }
        return 'unknown';
    }

    private function isKoreanSupportedVoice(array $voice): bool {
        $labels = isset($voice['labels']) && is_array($voice['labels']) ? $voice['labels'] : [];
        $labelLanguage = strtolower(trim((string)($labels['language'] ?? '')));
        if ($labelLanguage !== '' && (
            strpos($labelLanguage, 'ko') !== false ||
            strpos($labelLanguage, 'korean') !== false ||
            strpos($labelLanguage, 'kr') !== false
        )) {
            return true;
        }

        $verifiedLanguages = isset($voice['verified_languages']) && is_array($voice['verified_languages'])
            ? $voice['verified_languages'] : [];
        foreach ($verifiedLanguages as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $lang = strtolower(trim((string)($entry['language'] ?? '')));
            if ($lang === 'ko' || $lang === 'korean' || $lang === 'ko-kr' || $lang === 'kr') {
                return true;
            }
        }

        $stack = [$voice];
        while (!empty($stack)) {
            $node = array_pop($stack);
            if (is_array($node)) {
                foreach ($node as $v) {
                    $stack[] = $v;
                }
                continue;
            }

            $str = strtolower(trim((string)$node));
            if ($str === '') {
                continue;
            }

            if (strpos($str, 'korean') !== false || strpos($str, '한국어') !== false) {
                return true;
            }
            if (preg_match('/\bko(?:-kr)?\b/i', $str)) {
                return true;
            }
        }

        return false;
    }

    private function generateAndConvertAudio($text, ?string $voiceModel = null, string $namePrefix = 'broadcast') {
        // Ensure upload directory exists - pointing to FRONT uploads for public access
        $uploadDir = __DIR__ . '/../../front/uploads/broadcasts/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $timestamp = time();
        $random = uniqid();
        $safePrefix = preg_replace('/[^A-Za-z0-9_-]/', '', $namePrefix);
        if ($safePrefix === '') {
            $safePrefix = 'broadcast';
        }
        $baseName = "{$safePrefix}_{$timestamp}_{$random}";
        
        // Final destination
        $mp3Path = $uploadDir . $baseName . ".mp3";
        $webUrl = "/uploads/broadcasts/" . $baseName . ".mp3";
        
        // Ensure destination directory is writable by web server
        if (is_dir($uploadDir) && is_writable($uploadDir)) {
             @chmod($uploadDir, 0775); 
        }

        // ElevenLabs API Request
        $apiKey = $this->getElevenLabsApiKey();
        if ($apiKey === '') {
            throw new Exception('ELEVENLABS_API_KEY가 설정되지 않았습니다.');
        }
        $voiceId = $this->normalizeVoiceModel($voiceModel);
        $url = "https://api.elevenlabs.io/v1/text-to-speech/" . rawurlencode($voiceId);
        
        $payload = [
            'text' => $text,
            'model_id' => 'eleven_multilingual_v2',
            'voice_settings' => [
                'stability' => 0.5,
                'similarity_boost' => 0.5
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'xi-api-key: ' . $apiKey
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        // Debug Log to Temp Dir
        $tempDir = sys_get_temp_dir();
        $logFile = $tempDir . '/tts_debug.log';
        // Log only start of response to avoid binary data junk in logs
        $logMsg = date('[Y-m-d H:i:s] ') . "ElevenLabs | Voice: {$voiceId} | Text: {$text} | Code: {$httpCode} | Err: {$curlErr} | RespLen: " . strlen($response) . "\n";
        @file_put_contents($logFile, $logMsg, FILE_APPEND);
        
        if ($httpCode == 200 && strlen($response) > 0) {
            // ElevenLabs returns binary MP3 directly
            if (strpos($response, '{') === 0 && strpos($response, 'error') !== false) {
                 // Might be JSON error despite 200 code (unlikely, but safe check)
                 $json = json_decode($response, true);
                 if (isset($json['detail']['message'])) {
                      throw new Exception("ElevenLabs Error: " . $json['detail']['message']); 
                 }
            }
            file_put_contents($mp3Path, $response);
            @chmod($mp3Path, 0644);
        } else {
             // Fallback
             @file_put_contents($logFile, date('[Y-m-d H:i:s] ') . "ElevenLabs Failed. Response: " . substr($response, 0, 500) . "...\n", FILE_APPEND);
             
             $errMsg = "음성 생성 실패 (Code: $httpCode)";
             if ($httpCode == 401) $errMsg .= " - API 키 인증 실패";
             elseif ($httpCode == 402) $errMsg .= " - 결제(크레딧) 부족";
             elseif ($httpCode == 429) $errMsg .= " - 요청 한도 초과";
             
             // Extract detailed message if JSON
             $json = json_decode($response, true);
             if (isset($json['detail']['message'])) {
                 $errMsg .= ": " . $json['detail']['message'];
             }
             
             throw new Exception($errMsg);
        }

        return $webUrl;
    }

    private function createSilenceWav($filePath) {
        // RIFF header for WAV (44 bytes total)
        // ChunkID "RIFF", ChunkSize 36, Format "WAVE"
        // Subchunk1ID "fmt ", Subchunk1Size 16, AudioFormat 1 (PCM), NumChannels 1, SampleRate 44100
        // ByteRate 88200 (SampleRate * NumChannels * BitsPerSample/8), BlockAlign 2, BitsPerSample 16
        // Subchunk2ID "data", Subchunk2Size 0
        $header = pack('VvvVVvvVVv', 0x46464952, 36, 0x45564157, 0x20746d66, 16, 1, 1, 44100, 88200, 2, 16);
        $data = pack('V', 0x61746164); 
        $size = pack('V', 0);
        file_put_contents($filePath, $header . $data . $size);
    }

    private function ensureSchema() {
        if (self::$columnsEnsured) return;
        try {
            // Check if tables exist
            $this->db->query("SELECT 1 FROM {$this->table} LIMIT 1");
            $this->ensureColumns();
        } catch (\PDOException $e) {
            // Create Messages Table
            $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(255) NOT NULL,
                `content` MEDIUMTEXT NOT NULL,
                `audio_path` VARCHAR(512) NULL,
                `voice_model` VARCHAR(120) NOT NULL DEFAULT '" . self::ELEVENLABS_VOICE_ID . "',
                `is_reserved` TINYINT(1) NOT NULL DEFAULT 0,
                `play_datetime` DATETIME NULL,
                `is_repeat` TINYINT(1) NOT NULL DEFAULT 0,
                `season` VARCHAR(50) NOT NULL DEFAULT 'all',
                `days_of_week` VARCHAR(255) NULL,
                `play_time` TIME NULL,
                `exclude_holiday` TINYINT(1) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `last_played_at` DATETIME NULL,
                `created_by` INT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            $pdo = Database::getInstance()->getConnection();
            $pdo->exec($sql);
        }

        try {
            // Check holidays table
            $this->db->query("SELECT 1 FROM {$this->tableHolidays} LIMIT 1");
        } catch (\PDOException $e) {
             $sql = "CREATE TABLE IF NOT EXISTS `{$this->tableHolidays}` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `date` DATE NOT NULL,
                `name` VARCHAR(100) NOT NULL,
                `created_at` DATETIME NULL,
                 PRIMARY KEY (`id`),
                 UNIQUE (`date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            $pdo = Database::getInstance()->getConnection();
            $pdo->exec($sql);
        }

        self::$columnsEnsured = true;
    }

    private function ensureColumns() {
        // Migration helper
        try {
            $pdo = Database::getInstance()->getConnection();
            
            // Check columns
            $cols = [
                'voice_model' => "ADD COLUMN `voice_model` VARCHAR(120) NOT NULL DEFAULT '" . self::ELEVENLABS_VOICE_ID . "' AFTER `audio_path`",
                'is_reserved' => "ADD COLUMN `is_reserved` TINYINT(1) NOT NULL DEFAULT 0 AFTER `audio_path`",
                'play_datetime' => "ADD COLUMN `play_datetime` DATETIME NULL AFTER `is_reserved`",
                'is_repeat' => "ADD COLUMN `is_repeat` TINYINT(1) NOT NULL DEFAULT 0 AFTER `play_datetime`",
                'exclude_holiday' => "ADD COLUMN `exclude_holiday` TINYINT(1) NOT NULL DEFAULT 0 AFTER `play_time`",
                'season' => "ADD COLUMN `season` VARCHAR(50) NOT NULL DEFAULT 'all' AFTER `is_repeat`", 
                // ... Note: If standard columns like season were already there, we check existence
            ];

            foreach($cols as $name => $ddl) {
                $stmt = $pdo->query("SHOW COLUMNS FROM `{$this->table}` LIKE '$name'");
                if (!$stmt->fetch()) {
                    $pdo->exec("ALTER TABLE `{$this->table}` {$ddl}");
                }
            }
            
            // If outdated 'type' column exists, we might want to drop it or ignore it.
            // For now, we leave it.

        } catch(\Exception $e) {}
    }
}
