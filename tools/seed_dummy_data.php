<?php
// Seed dummy data for announcements (notice), plants encyclopedia, and education programs
// Usage:
//  php tools/seed_dummy_data.php                           # 테이블 비어있을 때 초기 샘플만 삽입
//  php tools/seed_dummy_data.php \
//     --append-notice=20 --append-announcement=20 \
//     --append-plants=30 --append-edu=10               # 기존 데이터에 누적 삽입

require_once __DIR__ . '/../front/config/config.php';
require_once __DIR__ . '/../front/config/Database.php';

function pdo(): PDO {
  static $pdo = null;
  if ($pdo === null) {
    $pdo = Database::getInstance()->getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  }
  return $pdo;
}

function appendNotice(PDO $db, string $table, string $filesTable, string $label, int $count, int $imgEach = 3): void {
  if ($count <= 0) return;
  $ins = $db->prepare("INSERT INTO `{$table}` (`title`,`username`,`content`,`view_count`,`is_notice`,`created_at`) VALUES (?,?,?,?,?,?)");
  $insFile = $db->prepare("INSERT INTO `{$filesTable}` (`post_id`,`file_url`,`file_name`,`file_size`,`mime_type`,`is_image`,`sort_order`) VALUES (?,?,?,?,?,?,?)");
  $now = new DateTimeImmutable('now');
  for ($i=0; $i<$count; $i++) {
    $isNotice = (rand(1,10) === 1) ? 1 : 0; // 약 10%
    $when = $now->modify('-'.rand(0, 1440).' minutes')->format('Y-m-d H:i:s');
    $title = sprintf('[더미] 알려드립니다 %d - %s', $i+1, date('YmdHis'));
    $username = (rand(0,1) ? '관리자' : '운영팀');
    $content = "<p>이 글은 누적 삽입된 더미 공지입니다.</p><p>테스트 이미지와 본문을 포함합니다.</p>";
    $views = rand(0, 500);
    $ins->execute([$title, $username, $content, $views, $isNotice, $when]);
    $postId = (int)$db->lastInsertId();
    for ($k=0; $k<$imgEach; $k++) {
      $imgId = 1200 + $postId + $k;
      $url = 'https://picsum.photos/id/' . $imgId . '/1200/800';
      $insFile->execute([$postId, $url, basename(parse_url($url, PHP_URL_PATH)), null, 'image/jpeg', 1, $k]);
    }
  }
  echo "[{$label}] 누적 더미 데이터 삽입 완료 (".$count."건)\n";
}

function ensureNoticeTables(PDO $db, string $table, string $filesTable): void {
  // Minimal schema compatible with existing front APIs
  $db->exec("CREATE TABLE IF NOT EXISTS `{$table}` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `username` VARCHAR(100) DEFAULT '관리자',
    `content` MEDIUMTEXT NULL,
    `view_count` INT NOT NULL DEFAULT 0,
    `is_notice` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `is_notice` (`is_notice`),
    KEY `created_at` (`created_at`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  $db->exec("CREATE TABLE IF NOT EXISTS `{$filesTable}` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `post_id` INT NOT NULL,
    `file_url` VARCHAR(512) NOT NULL,
    `file_name` VARCHAR(255) NULL,
    `file_size` INT NULL,
    `mime_type` VARCHAR(100) NULL,
    `is_image` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `post_id` (`post_id`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

function seedNotice(PDO $db, string $table, string $filesTable, string $label): void {
  $total = (int)$db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
  if ($total > 0) { echo "[{$label}] 기존 데이터가 있어 삽입을 건너뜁니다. (rows={$total})\n"; return; }

  $posts = [
    [
      'title' => "알려드립니다: 정기 점검 안내",
      'username' => '관리자',
      'is_notice' => 1,
      'content' => "<p>더 나은 서비스 제공을 위해 정기 점검을 진행합니다.</p><p>점검 시간 중에는 일부 기능 이용이 제한될 수 있습니다.</p>"
    ],
    [
      'title' => "봄꽃 전시 개막 소식",
      'username' => '식물원 운영팀',
      'is_notice' => 0,
      'content' => "<p>다양한 봄꽃을 감상할 수 있는 전시가 시작되었습니다.</p><p>가족과 함께 방문해 보세요.</p>"
    ],
    [
      'title' => "주차장 이용 안내",
      'username' => '관리자',
      'is_notice' => 0,
      'content' => "<p>주말 오후에는 주차장이 혼잡할 수 있으니 대중교통 이용을 권장드립니다.</p>"
    ],
    [
      'title' => "체험 프로그램 사전 예약",
      'username' => '교육팀',
      'is_notice' => 0,
      'content' => "<p>인기 체험 프로그램은 사전 예약이 필요합니다.</p>"
    ],
    [
      'title' => "태풍 대비 휴원 안내",
      'username' => '관리자',
      'is_notice' => 0,
      'content' => "<p>안전 상의 이유로 기상 악화 시 임시 휴원할 수 있습니다.</p>"
    ],
  ];

  $ins = $db->prepare("INSERT INTO `{$table}` (`title`,`username`,`content`,`view_count`,`is_notice`,`created_at`) VALUES (?,?,?,?,?,NOW())");
  $insFile = $db->prepare("INSERT INTO `{$filesTable}` (`post_id`,`file_url`,`file_name`,`file_size`,`mime_type`,`is_image`,`sort_order`) VALUES (?,?,?,?,?,?,?)");

  $imgSets = [
    [
      ['https://picsum.photos/id/1018/1200/800','notice-1.jpg'],
      ['https://picsum.photos/id/1025/1200/800','notice-2.jpg'],
      ['https://picsum.photos/id/1035/1200/800','notice-3.jpg'],
    ],
    [
      ['https://picsum.photos/id/1041/1200/800','notice-4.jpg'],
      ['https://picsum.photos/id/1050/1200/800','notice-5.jpg'],
      ['https://picsum.photos/id/1062/1200/800','notice-6.jpg'],
    ],
    [
      ['https://picsum.photos/id/1074/1200/800','notice-7.jpg'],
      ['https://picsum.photos/id/1084/1200/800','notice-8.jpg'],
      ['https://picsum.photos/id/109/1200/800','notice-9.jpg'],
    ],
    [
      ['https://picsum.photos/id/110/1200/800','notice-10.jpg'],
      ['https://picsum.photos/id/111/1200/800','notice-11.jpg'],
      ['https://picsum.photos/id/112/1200/800','notice-12.jpg'],
    ],
    [
      ['https://picsum.photos/id/113/1200/800','notice-13.jpg'],
      ['https://picsum.photos/id/114/1200/800','notice-14.jpg'],
      ['https://picsum.photos/id/115/1200/800','notice-15.jpg'],
    ],
  ];

  foreach ($posts as $i => $p) {
    $ins->execute([$p['title'], $p['username'], $p['content'], rand(10,200), (int)$p['is_notice']]);
    $postId = (int)$db->lastInsertId();
    $set = $imgSets[$i % count($imgSets)];
    $sort = 0;
    foreach ($set as [$url,$name]) {
      $insFile->execute([$postId, $url, $name, null, 'image/jpeg', 1, $sort++]);
    }
  }
  echo "[{$label}] 더미 데이터 삽입 완료 (" . count($posts) . "건)\n";
}

function ensurePlantsTables(PDO $db): void {
  // Admin ensure_schema already defines, but call minimal DDL to be safe
  $db->exec("CREATE TABLE IF NOT EXISTS `plants` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `korean_name` VARCHAR(255) NOT NULL,
    `scientific_name` VARCHAR(255) NULL,
    `english_name` VARCHAR(255) NULL,
    `usage` VARCHAR(255) NULL,
    `flower_language` VARCHAR(255) NULL,
    `origin` VARCHAR(255) NULL,
    `distribution_area` VARCHAR(255) NULL,
    `feature` TEXT NULL,
    `culture_note` TEXT NULL,
    `places_note` TEXT NULL,
    `places_geojson` MEDIUMTEXT NULL,
    `thumb_url` VARCHAR(512) NULL,
    `tags_json` MEDIUMTEXT NULL,
    `views` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  $db->exec("CREATE TABLE IF NOT EXISTS `plant_photos` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `plant_id` INT NOT NULL,
    `file_url` VARCHAR(512) NOT NULL,
    `original_name` VARCHAR(255) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX (`plant_id`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

function seedPlants(PDO $db): void {
  $total = (int)$db->query("SELECT COUNT(*) FROM `plants`")->fetchColumn();
  if ($total > 0) { echo "[식물도감] 기존 데이터가 있어 삽입을 건너뜁니다. (rows={$total})\n"; return; }

  $plants = [
    [
      'ko' => '무궁화', 'sci' => 'Hibiscus syriacus', 'en' => 'Rose of Sharon',
      'usage' => '관상용', 'flang' => '섬세한 아름다움', 'origin' => '동아시아', 'dist' => '전국',
      'feature' => '대한민국의 국화로 여름부터 가을까지 꽃이 핀다.',
      'thumb' => 'https://picsum.photos/id/200/800/600',
      'tags' => ['꽃','관목','국화']
    ],
    [
      'ko' => '벚나무', 'sci' => 'Prunus yedoensis', 'en' => 'Yoshino Cherry',
      'usage' => '관상용', 'flang' => '순결', 'origin' => '일본', 'dist' => '전국',
      'feature' => '봄에 화려한 벚꽃이 개화한다.',
      'thumb' => 'https://picsum.photos/id/201/800/600',
      'tags' => ['꽃','가로수','봄']
    ],
    [
      'ko' => '소철', 'sci' => 'Cycas revoluta', 'en' => 'Sago palm',
      'usage' => '조경용', 'flang' => '불사', 'origin' => '일본 류큐', 'dist' => '남해안',
      'feature' => '겉모습은 야자와 유사하나 고사리문 식물.',
      'thumb' => 'https://picsum.photos/id/202/800/600',
      'tags' => ['열대','상록','관엽']
    ],
  ];

  $ins = $db->prepare("INSERT INTO `plants` (`korean_name`,`scientific_name`,`english_name`,`usage`,`flower_language`,`origin`,`distribution_area`,`feature`,`thumb_url`,`tags_json`,`views`) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
  $insPhoto = $db->prepare("INSERT INTO `plant_photos` (`plant_id`,`file_url`,`original_name`,`sort_order`) VALUES (?,?,?,?)");

  foreach ($plants as $p) {
    $ins->execute([
      $p['ko'], $p['sci'], $p['en'], $p['usage'], $p['flang'], $p['origin'], $p['dist'], $p['feature'], $p['thumb'], json_encode($p['tags'], JSON_UNESCAPED_UNICODE), rand(0,1000)
    ]);
    $pid = (int)$db->lastInsertId();
    for ($i=0;$i<4;$i++) {
      $url = 'https://picsum.photos/id/' . (300+$pid+$i) . '/1200/800';
      $insPhoto->execute([$pid, $url, basename(parse_url($url, PHP_URL_PATH)), $i]);
    }
  }
  echo "[식물도감] 더미 데이터 삽입 완료 (" . count($plants) . "종)\n";
}

function appendPlants(PDO $db, int $count, int $imgEach = 4): void {
  if ($count <= 0) return;
  $ins = $db->prepare("INSERT INTO `plants` (`korean_name`,`scientific_name`,`english_name`,`usage`,`flower_language`,`origin`,`distribution_area`,`feature`,`thumb_url`,`tags_json`,`views`) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
  $insPhoto = $db->prepare("INSERT INTO `plant_photos` (`plant_id`,`file_url`,`original_name`,`sort_order`) VALUES (?,?,?,?)");
  $koPool = ['무궁화','벚나무','소철','단풍나무','해바라기','수국','라벤더','장미','국화','튤립'];
  $usagePool = ['관상용','조경용','약용','식용'];
  for ($i=0; $i<$count; $i++) {
    $ko = $koPool[$i % count($koPool)] . ' 더미' . ($i+1);
    $sci = 'Dummy species ' . strtoupper(dechex($i+1));
    $en = 'Dummy Plant ' . ($i+1);
    $usage = $usagePool[array_rand($usagePool)];
    $flang = '테스트 꽃말';
    $origin = '테스트 원산지';
    $dist = '전국';
    $feature = '이 식물은 누적 더미 데이터로 생성되었습니다.';
    $thumbId = 1500 + $i;
    $thumb = 'https://picsum.photos/id/' . $thumbId . '/800/600';
    $tags = json_encode(['더미','테스트'], JSON_UNESCAPED_UNICODE);
    $views = rand(0,1000);
    $ins->execute([$ko,$sci,$en,$usage,$flang,$origin,$dist,$feature,$thumb,$tags,$views]);
    $pid = (int)$db->lastInsertId();
    for ($k=0; $k<$imgEach; $k++) {
      $imgId = 1600 + $pid + $k;
      $url = 'https://picsum.photos/id/' . $imgId . '/1200/800';
      $insPhoto->execute([$pid, $url, basename(parse_url($url, PHP_URL_PATH)), $k]);
    }
  }
  echo "[식물도감] 누적 더미 데이터 삽입 완료 (".$count."종)\n";
}

function ensureEduTables(PDO $db): void {
  $db->exec("CREATE TABLE IF NOT EXISTS `edu_programs` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `target` VARCHAR(255) NULL,
    `apply_start` DATETIME NULL,
    `apply_end` DATETIME NULL,
    `place` VARCHAR(255) NULL,
    `fee` VARCHAR(255) NULL,
    `capacity` INT NULL,
    `run_start` DATETIME NULL,
    `run_end` DATETIME NULL,
    `apply_method` ENUM('homepage_firstcome','homepage_lottery') NULL,
    `cancel_until` DATETIME NULL,
    `contact_phone` VARCHAR(64) NULL,
    `selection_method` VARCHAR(255) NULL,
    `summary` TEXT NULL,
    `materials` TEXT NULL,
    `description` MEDIUMTEXT NULL,
    `image_url` VARCHAR(512) NULL,
    `thumbnail_url` VARCHAR(512) NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

function seedEdu(PDO $db): void {
  $total = (int)$db->query("SELECT COUNT(*) FROM `edu_programs`")->fetchColumn();
  if ($total > 0) { echo "[교육프로그램] 기존 데이터가 있어 삽입을 건너뜁니다. (rows={$total})\n"; return; }

  $now = new DateTimeImmutable('now');
  $programs = [
    [
      'title' => '식물 해설 투어',
      'target' => '초등~성인',
      'apply_start' => $now->modify('-3 day')->format('Y-m-d 09:00:00'),
      'apply_end' => $now->modify('+7 day')->format('Y-m-d 18:00:00'),
      'place' => '야외정원 집합',
      'fee' => '무료',
      'capacity' => 30,
      'run_start' => $now->modify('+10 day')->format('Y-m-d 10:00:00'),
      'run_end' => $now->modify('+10 day')->format('Y-m-d 12:00:00'),
      'apply_method' => 'homepage_firstcome',
      'contact_phone' => '02-000-0000',
      'summary' => '해설사와 함께하는 식물 관찰 투어',
      'materials' => '필기구, 돋보기',
      'description' => '식물의 구조와 특징을 직접 관찰하는 체험형 프로그램입니다.',
      'image' => 'https://picsum.photos/id/410/1200/800',
      'thumb' => 'https://picsum.photos/id/410/600/400',
    ],
    [
      'title' => '씨앗 심기 워크숍',
      'target' => '어린이 동반 가족',
      'apply_start' => $now->modify('-1 day')->format('Y-m-d 09:00:00'),
      'apply_end' => $now->modify('+14 day')->format('Y-m-d 18:00:00'),
      'place' => '교육실 1',
      'fee' => '5,000원',
      'capacity' => 20,
      'run_start' => $now->modify('+15 day')->format('Y-m-d 14:00:00'),
      'run_end' => $now->modify('+15 day')->format('Y-m-d 16:00:00'),
      'apply_method' => 'homepage_lottery',
      'contact_phone' => '02-111-2222',
      'summary' => '씨앗부터 새싹까지 키워보는 경험',
      'materials' => '토분, 씨앗, 배양토',
      'description' => '손쉽게 참여할 수 있는 실습형 체험입니다.',
      'image' => 'https://picsum.photos/id/411/1200/800',
      'thumb' => 'https://picsum.photos/id/411/600/400',
    ],
    [
      'title' => '숲 속 미술놀이',
      'target' => '유아~초등',
      'apply_start' => $now->modify('+2 day')->format('Y-m-d 09:00:00'),
      'apply_end' => $now->modify('+20 day')->format('Y-m-d 18:00:00'),
      'place' => '숲 체험장',
      'fee' => '10,000원',
      'capacity' => 25,
      'run_start' => $now->modify('+22 day')->format('Y-m-d 10:00:00'),
      'run_end' => $now->modify('+22 day')->format('Y-m-d 12:00:00'),
      'apply_method' => 'homepage_firstcome',
      'contact_phone' => '02-333-4444',
      'summary' => '자연을 주제로 한 창의 미술 활동',
      'materials' => '크레파스, 도화지',
      'description' => '숲의 색과 질감을 느끼며 표현하는 프로그램입니다.',
      'image' => 'https://picsum.photos/id/412/1200/800',
      'thumb' => 'https://picsum.photos/id/412/600/400',
    ],
  ];

  $ins = $db->prepare("INSERT INTO `edu_programs` (`title`,`target`,`apply_start`,`apply_end`,`place`,`fee`,`capacity`,`run_start`,`run_end`,`apply_method`,`cancel_until`,`contact_phone`,`selection_method`,`summary`,`materials`,`description`,`image_url`,`thumbnail_url`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

  foreach ($programs as $p) {
    $ins->execute([
      $p['title'],$p['target'],$p['apply_start'],$p['apply_end'],$p['place'],$p['fee'],$p['capacity'],$p['run_start'],$p['run_end'],$p['apply_method'],null,$p['contact_phone'],null,$p['summary'],$p['materials'],$p['description'],$p['image'],$p['thumb']
    ]);
  }
  echo "[교육프로그램] 더미 데이터 삽입 완료 (" . count($programs) . "건)\n";
}

function appendEdu(PDO $db, int $count): void {
  if ($count <= 0) return;
  $ins = $db->prepare("INSERT INTO `edu_programs` (`title`,`target`,`apply_start`,`apply_end`,`place`,`fee`,`capacity`,`run_start`,`run_end`,`apply_method`,`cancel_until`,`contact_phone`,`selection_method`,`summary`,`materials`,`description`,`image_url`,`thumbnail_url`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
  $now = new DateTimeImmutable('now');
  for ($i=0; $i<$count; $i++) {
    $title = sprintf('더미 교육 프로그램 %02d', $i+1);
    $target = '전 연령';
    $applyStart = $now->modify('-'.rand(0,7).' day')->format('Y-m-d 09:00:00');
    $applyEnd = $now->modify('+'.rand(7,21).' day')->format('Y-m-d 18:00:00');
    $place = '교육실 ' . rand(1,3);
    $fee = (rand(0,1) ? '무료' : rand(1,3)*5000 . '원');
    $capacity = rand(15,40);
    $runStart = $now->modify('+'.rand(10,30).' day')->format('Y-m-d 10:00:00');
    $runEnd = $now->modify('+'.rand(10,30).' day')->format('Y-m-d 12:00:00');
    $applyMethod = (rand(0,1) ? 'homepage_firstcome' : 'homepage_lottery');
    $phone = '02-'.rand(100,999).'-'.str_pad((string)rand(0,9999),4,'0',STR_PAD_LEFT);
    $summary = '더미 요약';
    $materials = '준비물: 더미';
    $description = '누적 삽입된 더미 교육 프로그램 설명입니다.';
    $imgId = 1800 + $i;
    $img = 'https://picsum.photos/id/' . $imgId . '/1200/800';
    $thumb = 'https://picsum.photos/id/' . $imgId . '/600/400';
    $ins->execute([$title,$target,$applyStart,$applyEnd,$place,$fee,$capacity,$runStart,$runEnd,$applyMethod,null,$phone,null,$summary,$materials,$description,$img,$thumb]);
  }
  echo "[교육프로그램] 누적 더미 데이터 삽입 완료 (".$count."건)\n";
}

try {
  $db = pdo();

  // Parse CLI options for append mode
  $opts = getopt('', [
    'append-notice::',        // 소식 게시판
    'append-announcement::',  // 공지 게시판
    'append-plants::',        // 식물도감
    'append-edu::',           // 교육프로그램
    'help'
  ]);

  if (isset($opts['help'])) {
    echo "Usage: php tools/seed_dummy_data.php [--append-notice=N] [--append-announcement=N] [--append-plants=N] [--append-edu=N]\n";
    exit(0);
  }

  $appendNotice = isset($opts['append-notice']) ? (int)$opts['append-notice'] : 0;
  $appendAnn = isset($opts['append-announcement']) ? (int)$opts['append-announcement'] : 0;
  $appendPlants = isset($opts['append-plants']) ? (int)$opts['append-plants'] : 0;
  $appendEdu = isset($opts['append-edu']) ? (int)$opts['append-edu'] : 0;

  // Announcements/Notices
  ensureNoticeTables($db, 'botanical_notice_board', 'botanical_notice_files');
  ensureNoticeTables($db, 'botanical_announcement_board', 'botanical_announcement_files');
  if ($appendNotice > 0 || $appendAnn > 0) {
    appendNotice($db, 'botanical_notice_board', 'botanical_notice_files', '소식 게시판', max(0,$appendNotice));
    appendNotice($db, 'botanical_announcement_board', 'botanical_announcement_files', '공지 게시판', max(0,$appendAnn));
  } else {
    seedNotice($db, 'botanical_notice_board', 'botanical_notice_files', '소식 게시판');
    seedNotice($db, 'botanical_announcement_board', 'botanical_announcement_files', '공지 게시판');
  }

  // Plants encyclopedia
  ensurePlantsTables($db);
  if ($appendPlants > 0) { appendPlants($db, $appendPlants); } else { seedPlants($db); }

  // Education programs
  ensureEduTables($db);
  if ($appendEdu > 0) { appendEdu($db, $appendEdu); } else { seedEdu($db); }

  echo "\n모든 더미 데이터 작업이 완료되었습니다.\n";
} catch (Throwable $e) {
  http_response_code(500);
  echo "시드 작업 실패: " . $e->getMessage() . "\n";
  exit(1);
}
