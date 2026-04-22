<?php
// Simple RSS Generator for a board table
// Params: bo_table (required), site_url (optional), link_template (optional, e.g., "/board/view.php?table={table}&id={id}")

require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/rss+xml; charset=utf-8');

$bo_table = isset($_GET['bo_table']) ? trim($_GET['bo_table']) : '';
$site_url = isset($_GET['site_url']) ? trim($_GET['site_url']) : '';
$link_tmpl = isset($_GET['link_template']) ? trim($_GET['link_template']) : '';
$limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 20;

if ($bo_table === '') {
    http_response_code(400);
    echo '<rss version="2.0"><channel><title>Error</title><description>bo_table required</description></channel></rss>';
    exit;
}

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo '<rss version="2.0"><channel><title>Error</title><description>DB connection failed</description></channel></rss>';
    exit;
}

// Safety: ensure table exists
try {
    $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $check->execute([$bo_table]);
    if ((int)$check->fetchColumn() === 0) {
        http_response_code(404);
        echo '<rss version="2.0"><channel><title>Error</title><description>Table not found</description></channel></rss>';
        exit;
    }
} catch (Exception $e) {
    // fallback: attempt select
    try { $pdo->query("SELECT 1 FROM `".str_replace(['`','"'], '', $bo_table)."` LIMIT 1"); }
    catch (Exception $e2) {
        http_response_code(404);
        echo '<rss version="2.0"><channel><title>Error</title><description>Table not found</description></channel></rss>';
        exit;
    }
}

$tbl = '`'.str_replace(['`','"'],'', $bo_table).'`';
$sql = "SELECT wr_id, wr_subject, wr_content, wr_datetime FROM $tbl ORDER BY wr_id DESC LIMIT ".$limit;
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$title = htmlspecialchars("RSS - ".$bo_table, ENT_QUOTES | ENT_XML1, 'UTF-8');
$siteUrl = $site_url ?: (isset($_SERVER['REQUEST_SCHEME']) && isset($_SERVER['HTTP_HOST']) ? $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] : '');

function escape_xml($str){
    return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function build_link($tmpl, $siteUrl, $table, $id){
    if ($tmpl) {
        $link = str_replace(['{table}','{id}'], [rawurlencode($table), rawurlencode($id)], $tmpl);
        if (strpos($link, 'http') !== 0 && $siteUrl) { $link = rtrim($siteUrl,'/').'/'.ltrim($link,'/'); }
        return $link;
    }
    // default: /board/view.php?table=...&id=...
    $path = '/board/view.php?table='.rawurlencode($table).'&id='.rawurlencode($id);
    return $siteUrl ? rtrim($siteUrl,'/').$path : $path;
}

echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<rss version=\"2.0\">\n<channel>\n";
echo "<title>{$title}</title>\n";
echo "<link>".escape_xml($siteUrl)."</link>\n";
echo "<description>Latest posts for ".escape_xml($bo_table)."</description>\n";

foreach ($rows as $r) {
    $id = $r['wr_id'];
    $subject = $r['wr_subject'] ?? '';
    $content = $r['wr_content'] ?? '';
    // strip tags for description
    $summary = mb_substr(trim(strip_tags($content)), 0, 300, 'UTF-8');
    $pubDate = date(DATE_RSS, strtotime($r['wr_datetime'] ?? 'now'));
    $link = build_link($link_tmpl, $siteUrl, $bo_table, $id);
    echo "<item>\n";
    echo "  <title>".escape_xml($subject)."</title>\n";
    echo "  <link>".escape_xml($link)."</link>\n";
    echo "  <guid isPermaLink=\"false\">".escape_xml($bo_table.'-'.$id)."</guid>\n";
    echo "  <pubDate>".escape_xml($pubDate)."</pubDate>\n";
    echo "  <description><![CDATA[".$summary."]]></description>\n";
    echo "</item>\n";
}

echo "</channel>\n</rss>";
