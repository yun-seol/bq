<?php
/**
 * Statistic API Controller
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/Database.php';

class StatisticController extends BaseController {
    protected $table = DB_PREFIX . 'statistics';

    public function __construct() {
        parent::__construct();
        // 통계 조회는 에디터 권한도 허용
        $this->allowedRoles = ['super','admin','editor'];
    }

    // GET /admin/api/statistics?granularity=daily|monthly|yearly&from=YYYY-MM-DD&to=YYYY-MM-DD
    public function get() {
        try {
            $this->db->query(
                "CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "statistics (
                  id INT(11) NOT NULL AUTO_INCREMENT,
                  visit_date DATE NOT NULL,
                  visit_time TIME NOT NULL,
                  ip_address VARCHAR(45) NOT NULL,
                  user_agent TEXT DEFAULT NULL,
                  referer TEXT DEFAULT NULL,
                  page_url TEXT DEFAULT NULL,
                  page_title VARCHAR(255) DEFAULT NULL,
                  is_bot TINYINT(1) NOT NULL DEFAULT 0,
                  bot_name VARCHAR(100) DEFAULT NULL,
                  os VARCHAR(50) DEFAULT NULL,
                  browser VARCHAR(50) DEFAULT NULL,
                  device ENUM('desktop','mobile','tablet') DEFAULT NULL,
                  country VARCHAR(100) DEFAULT NULL,
                  city VARCHAR(100) DEFAULT NULL,
                  session_id VARCHAR(100) DEFAULT NULL,
                  user_id INT(11) DEFAULT NULL,
                  created_at DATETIME NOT NULL DEFAULT current_timestamp(),
                  PRIMARY KEY (id),
                  KEY visit_date (visit_date),
                  KEY ip_address (ip_address),
                  KEY is_bot (is_bot),
                  KEY os (os),
                  KEY browser (browser),
                  KEY device (device),
                  KEY country (country),
                  KEY session_id (session_id),
                  KEY user_id (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci"
            );
        } catch (\Throwable $e) { /* ignore */ }

        $gran = $_GET['granularity'] ?? ($_GET['period'] ?? 'daily');
        $from = $_GET['from'] ?? null;
        $to = $_GET['to'] ?? null;

        switch ($gran) {
            case 'yearly':
                $groupExpr = 'YEAR(visit_date)';
                $label = 'year';
                break;
            case 'monthly':
                $groupExpr = 'DATE_FORMAT(visit_date, "%Y-%m")';
                $label = 'month';
                break;
            case 'daily':
            default:
                $groupExpr = 'visit_date';
                $label = 'date';
                break;
        }

        $where = ' WHERE 1=1 ';
        $params = [];
        if ($from) { $where .= ' AND visit_date >= ?'; $params[] = $from; }
        if ($to) { $where .= ' AND visit_date <= ?'; $params[] = $to; }

        try {
            $sql = "SELECT {$groupExpr} AS label, COUNT(*) AS visits, COUNT(DISTINCT ip_address) AS unique_ips FROM {$this->table} {$where} GROUP BY {$groupExpr} ORDER BY {$groupExpr} ASC";
            $rows = $this->db->query($sql, $params)->results();
            $this->sendSuccess(['granularity'=>$gran,'items'=>$rows]);
        } catch (\Throwable $e) {
            // 테이블 미존재 등으로 인한 서버 오류를 사용자 메시지로 전달
            $this->sendError('통계를 조회하는 중 오류가 발생했습니다. 관리자에게 문의하세요.', ['detail'=>$e->getMessage()], 500);
        }
    }
}
