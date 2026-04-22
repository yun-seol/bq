<?php
/**
 * 통합 검색 API
 * Integrated Search API for Public Institution
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Preflight 요청 처리
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// POST 요청만 허용
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// 입력 데이터 검증
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['query'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request data']);
    exit();
}

$query = trim($input['query']);
$category = $input['category'] ?? null;
$limit = min((int)($input['limit'] ?? 10), 50); // 최대 50개
$offset = max((int)($input['offset'] ?? 0), 0);

if (strlen($query) < 2) {
    http_response_code(400);
    echo json_encode(['error' => 'Query too short']);
    exit();
}

try {
    $searchResults = performSearch($query, $category, $limit, $offset);
    echo json_encode($searchResults);
} catch (Exception $e) {
    error_log("Search API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}

function performSearch($query, $category, $limit, $offset) {
    // 검색 가능한 데이터 소스
    $searchSources = [
        'pages' => getPageSearchResults($query, $category),
        'announcements' => getAnnouncementSearchResults($query, $category),
        'programs' => getProgramSearchResults($query, $category),
        'facilities' => getFacilitySearchResults($query, $category),
        'legal' => getLegalSearchResults($query, $category)
    ];
    
    // 모든 결과 합치기
    $allResults = [];
    foreach ($searchSources as $source => $results) {
        $allResults = array_merge($allResults, $results);
    }
    
    // 관련성 점수 기준으로 정렬
    usort($allResults, function($a, $b) {
        return $b['relevance'] <=> $a['relevance'];
    });
    
    // 페이징 적용
    $total = count($allResults);
    $paginatedResults = array_slice($allResults, $offset, $limit);
    $hasMore = ($offset + $limit) < $total;
    
    return [
        'query' => $query,
        'category' => $category,
        'total' => $total,
        'offset' => $offset,
        'limit' => $limit,
        'hasMore' => $hasMore,
        'items' => $paginatedResults,
        'searchTime' => microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']
    ];
}

function getPageSearchResults($query, $category) {
    if ($category && $category !== '전체' && $category !== '페이지') {
        return [];
    }
    
    $pages = [
        [
            'title' => '뉴연수원 소개',
            'content' => '뉴연수원은 자연과 함께하는 힐링 공간으로 다양한 식물들과 교육 프로그램을 제공합니다.',
            'url' => '/intro/about.php',
            'category' => '소개',
            'type' => '페이지',
            'date' => '2024-01-01',
            'author' => '관리자'
        ],
        [
            'title' => '시설 안내',
            'content' => '온실, 야외정원, 교육관, 휴게시설 등 다양한 시설을 안내합니다.',
            'url' => '/intro/facilities.php',
            'category' => '소개',
            'type' => '페이지',
            'date' => '2024-01-01',
            'author' => '관리자'
        ],
        [
            'title' => '교육 프로그램',
            'content' => '어린이부터 성인까지 다양한 연령층을 위한 식물 교육 프로그램을 운영합니다.',
            'url' => '/programs/education.php',
            'category' => '교육프로그램',
            'type' => '페이지',
            'date' => '2024-01-01',
            'author' => '교육팀'
        ]
    ];
    
    return filterAndScoreResults($pages, $query);
}

function getAnnouncementSearchResults($query, $category) {
    if ($category && $category !== '전체' && $category !== '공지사항') {
        return [];
    }
    
    $announcements = [
        [
            'title' => '2024년 봄꽃 축제 개최 안내',
            'content' => '올해도 어김없이 찾아온 봄꽃 축제가 3월 25일부터 4월 10일까지 개최됩니다. 벚꽃, 진달래, 개나리 등 아름다운 봄꽃들을 만나보세요.',
            'url' => '/notice/announcement.php?id=1',
            'category' => '공지사항',
            'type' => '공지',
            'date' => '2024-03-15',
            'author' => '행사기획팀'
        ],
        [
            'title' => '시설 보수공사로 인한 일부 구역 출입 제한',
            'content' => '온실 2동의 보수공사로 인해 3월 20일부터 3월 30일까지 해당 구역 출입이 제한됩니다.',
            'url' => '/notice/announcement.php?id=2',
            'category' => '공지사항',
            'type' => '공지',
            'date' => '2024-03-18',
            'author' => '시설관리팀'
        ],
        [
            'title' => '어린이 교육 프로그램 참가자 모집',
            'content' => '4월부터 시작되는 어린이 식물 탐험대 프로그램 참가자를 모집합니다. 초등학생 대상으로 매주 토요일 진행됩니다.',
            'url' => '/notice/announcement.php?id=3',
            'category' => '공지사항',
            'type' => '모집',
            'date' => '2024-03-20',
            'author' => '교육팀'
        ]
    ];
    
    return filterAndScoreResults($announcements, $query);
}

function getProgramSearchResults($query, $category) {
    if ($category && $category !== '전체' && $category !== '교육프로그램') {
        return [];
    }
    
    $programs = [
        [
            'title' => '어린이 식물 탐험대',
            'content' => '초등학생을 대상으로 하는 체험형 교육 프로그램입니다. 직접 식물을 관찰하고 기를 수 있는 기회를 제공합니다.',
            'url' => '/programs/children.php',
            'category' => '교육프로그램',
            'type' => '체험',
            'date' => '2024-01-01',
            'author' => '교육팀'
        ],
        [
            'title' => '성인 원예치료 프로그램',
            'content' => '식물을 통한 심리적 안정과 치유를 목적으로 하는 원예치료 프로그램입니다.',
            'url' => '/programs/therapy.php',
            'category' => '교육프로그램',
            'type' => '치료',
            'date' => '2024-01-01',
            'author' => '치료팀'
        ],
        [
            'title' => '시니어 정원 가꾸기',
            'content' => '60세 이상 시니어를 위한 정원 가꾸기 프로그램입니다. 건강한 노후 생활을 지원합니다.',
            'url' => '/programs/senior.php',
            'category' => '교육프로그램',
            'type' => '활동',
            'date' => '2024-01-01',
            'author' => '시니어팀'
        ]
    ];
    
    return filterAndScoreResults($programs, $query);
}

function getFacilitySearchResults($query, $category) {
    if ($category && $category !== '전체' && $category !== '시설정보') {
        return [];
    }
    
    $facilities = [
        [
            'title' => '열대식물 온실',
            'content' => '연중 일정한 온도와 습도를 유지하여 열대식물들을 만날 수 있는 온실입니다.',
            'url' => '/facilities/greenhouse.php',
            'category' => '시설정보',
            'type' => '시설',
            'date' => '2024-01-01',
            'author' => '시설관리팀'
        ],
        [
            'title' => '야외정원',
            'content' => '계절별 다양한 꽃과 나무를 감상할 수 있는 야외정원입니다.',
            'url' => '/facilities/garden.php',
            'category' => '시설정보',
            'type' => '시설',
            'date' => '2024-01-01',
            'author' => '시설관리팀'
        ],
        [
            'title' => '교육관',
            'content' => '각종 교육 프로그램과 세미나가 진행되는 교육 전용 공간입니다.',
            'url' => '/facilities/education.php',
            'category' => '시설정보',
            'type' => '시설',
            'date' => '2024-01-01',
            'author' => '교육팀'
        ]
    ];
    
    return filterAndScoreResults($facilities, $query);
}

function getLegalSearchResults($query, $category) {
    if ($category && $category !== '전체' && $category !== '법정정보') {
        return [];
    }
    
    $legal = [
        [
            'title' => '개인정보처리방침',
            'content' => '뉴연수원의 개인정보 수집, 이용, 제공, 파기 등에 관한 방침을 안내합니다.',
            'url' => '/privacy-policy.php',
            'category' => '법정정보',
            'type' => '법정',
            'date' => '2024-01-01',
            'author' => '법무팀'
        ],
        [
            'title' => '정보공개',
            'content' => '공공기관 정보공개에 관한 법률에 따른 정보공개 제도를 안내합니다.',
            'url' => '/information-disclosure.php',
            'category' => '법정정보',
            'type' => '법정',
            'date' => '2024-01-01',
            'author' => '법무팀'
        ],
        [
            'title' => '이용약관',
            'content' => '뉴연수원 웹사이트 이용에 관한 약관을 안내합니다.',
            'url' => '/terms-of-service.php',
            'category' => '법정정보',
            'type' => '법정',
            'date' => '2024-01-01',
            'author' => '법무팀'
        ],
        [
            'title' => '웹접근성 지침',
            'content' => '장애인, 고령자 등이 웹사이트를 이용하는데 불편이 없도록 하는 접근성 지침입니다.',
            'url' => '/accessibility-statement.php',
            'category' => '법정정보',
            'type' => '법정',
            'date' => '2024-01-01',
            'author' => '웹관리팀'
        ]
    ];
    
    return filterAndScoreResults($legal, $query);
}

function filterAndScoreResults($items, $query) {
    $results = [];
    $queryLower = mb_strtolower($query);
    
    foreach ($items as $item) {
        $relevance = calculateRelevance($item, $queryLower);
        
        if ($relevance > 0) {
            $item['relevance'] = $relevance;
            $item['snippet'] = generateSnippet($item['content'], $query);
            $results[] = $item;
        }
    }
    
    return $results;
}

function calculateRelevance($item, $queryLower) {
    $score = 0;
    
    $titleLower = mb_strtolower($item['title']);
    $contentLower = mb_strtolower($item['content']);
    
    // 제목에서 완전 일치
    if (strpos($titleLower, $queryLower) !== false) {
        $score += 100;
    }
    
    // 제목에서 부분 일치
    $queryWords = explode(' ', $queryLower);
    foreach ($queryWords as $word) {
        if (strlen($word) > 1 && strpos($titleLower, $word) !== false) {
            $score += 50;
        }
    }
    
    // 내용에서 완전 일치
    if (strpos($contentLower, $queryLower) !== false) {
        $score += 30;
    }
    
    // 내용에서 부분 일치
    foreach ($queryWords as $word) {
        if (strlen($word) > 1 && strpos($contentLower, $word) !== false) {
            $score += 10;
        }
    }
    
    // 카테고리 일치 보너스
    if (strpos(mb_strtolower($item['category']), $queryLower) !== false) {
        $score += 20;
    }
    
    return $score;
}

function generateSnippet($content, $query, $maxLength = 150) {
    $queryLower = mb_strtolower($query);
    $contentLower = mb_strtolower($content);
    
    $pos = strpos($contentLower, $queryLower);
    
    if ($pos !== false) {
        // 검색어 주변 텍스트 추출
        $start = max(0, $pos - 50);
        $snippet = mb_substr($content, $start, $maxLength);
        
        if ($start > 0) {
            $snippet = '...' . $snippet;
        }
        
        if (mb_strlen($content) > $start + $maxLength) {
            $snippet = $snippet . '...';
        }
    } else {
        // 검색어가 없으면 처음부터 추출
        $snippet = mb_substr($content, 0, $maxLength);
        if (mb_strlen($content) > $maxLength) {
            $snippet = $snippet . '...';
        }
    }
    
    return $snippet;
}
?>