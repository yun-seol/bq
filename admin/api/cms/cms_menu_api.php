<?php
/**
 * Admin CMS 메뉴/페이지 API (포팅)
 * 필요한 액션만 우선 구현: get_stats, get_menu_settings, save_menu_settings,
 * get_page_content, save_page_content, add_menu, delete_menu, update_menu_order,
 * get_menu_details, update_menu
 */
// Fix include path: from /admin/api/cms -> /admin/config/cms_config.php
require_once __DIR__ . '/../../config/cms_config.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getCMSConnection();
if (!$pdo) {
    echo json_encode(['success' => false, 'error' => 'DB 연결 실패']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_stats':
            $site_id = (int)($_POST['site_id'] ?? $_GET['site_id'] ?? 0);
            $total_menus = (int)$pdo->query("SELECT COUNT(*) cnt FROM ".CMS_TABLE_MENUS." WHERE mn_site = ".$site_id)->fetchColumn();
            $total_pages = (int)$pdo->query("SELECT COUNT(*) cnt FROM ".CMS_TABLE_PAGES." WHERE page_site = ".$site_id)->fetchColumn();
            $published_pages = (int)$pdo->query("SELECT COUNT(*) cnt FROM ".CMS_TABLE_PAGES." WHERE page_site = ".$site_id." AND page_status='published'")->fetchColumn();
            $draft_pages = (int)$pdo->query("SELECT COUNT(*) cnt FROM ".CMS_TABLE_PAGES." WHERE page_site = ".$site_id." AND page_status='draft'")->fetchColumn();
            echo json_encode(['success'=>true,'data'=>compact('total_menus','total_pages','published_pages','draft_pages')]);
            break;

        case 'get_menu_settings':
            $menu_id = $_POST['menu_id'] ?? '';
            if (!$menu_id) throw new Exception('메뉴 ID 필요');
            $stmt = $pdo->prepare("SELECT * FROM ".CMS_TABLE_MENUS." WHERE mn_id = ?");
            $stmt->execute([$menu_id]);
            $menu = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$menu) throw new Exception('메뉴를 찾을 수 없습니다');
            echo json_encode(['success'=>true, 'menu'=>$menu]);
            break;

        case 'save_menu_settings':
            $menu_id = $_POST['menu_id'] ?? '';
            if (!$menu_id) throw new Exception('메뉴 ID 필요');
            $menu_name = $_POST['menu_name'] ?? '';
            $menu_intro1 = $_POST['menu_intro1'] ?? '';
            $menu_intro2 = $_POST['menu_intro2'] ?? '';
            $menu_link = $_POST['menu_link'] ?? '';
            $menu_target = isset($_POST['menu_target']) ? 1 : 0;
            $menu_auth = isset($_POST['menu_auth']) ? 1 : 0;
            $stmt = $pdo->prepare("UPDATE ".CMS_TABLE_MENUS." SET mn_name=?, mn_intro1=?, mn_intro2=?, mn_url=?, mn_target=?, mn_auth=?, updated_at=NOW() WHERE mn_id=?");
            $ok = $stmt->execute([$menu_name,$menu_intro1,$menu_intro2,$menu_link,$menu_target,$menu_auth,$menu_id]);
            echo json_encode(['success'=> (bool)$ok]);
            break;

        case 'get_page_content':
            $menu_code = $_POST['menu_code'] ?? '';
            $site_id = (int)($_POST['site_id'] ?? 0);
            if (!$menu_code) throw new Exception('메뉴 코드 필요');
            $sql = "SELECT * FROM ".CMS_TABLE_PAGES." 
                    WHERE page_code=?
                      AND (page_site = ? OR (page_site IS NULL AND ? = 0) OR (page_site = 0 AND ? = 0))
                    ORDER BY CASE WHEN page_site = ? THEN 0 ELSE 1 END, page_date DESC
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$menu_code, $site_id, $site_id, $site_id, $site_id]);
            $page = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success'=>true,'page'=>$page]);
            break;

        case 'save_page_content':
            $menu_id = $_POST['menu_id'] ?? '';
            $content = $_POST['content'] ?? '';
            $html = $_POST['html'] ?? '';
            $site_id = (int)($_POST['site_id'] ?? 0);
            if (!$menu_id) throw new Exception('메뉴 ID 필요');
            $stmt = $pdo->prepare("SELECT mn_code FROM ".CMS_TABLE_MENUS." WHERE mn_id=?");
            $stmt->execute([$menu_id]);
            $menu = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$menu) throw new Exception('메뉴를 찾을 수 없습니다');
            $page_code = $menu['mn_code'];
            $check = $pdo->prepare("SELECT * FROM ".CMS_TABLE_PAGES." WHERE page_code=? AND page_site=? ORDER BY page_date DESC LIMIT 1");
            $check->execute([$page_code,$site_id]);
            $existing = $check->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                $bk = $pdo->prepare("INSERT INTO ".CMS_TABLE_PAGES_BACKUP." (page_code,page_site,page_html,page_content,page_date,backup_reason) VALUES (?,?,?,?,?, 'auto_backup')");
                $bk->execute([$page_code,$site_id,$existing['page_html'],$existing['page_content'] ?? '',$existing['page_date']]);
                $up = $pdo->prepare("UPDATE ".CMS_TABLE_PAGES." SET page_html=?, page_content=?, page_date=NOW(), updated_by=? WHERE page_code=? AND page_site=?");
                $ok = $up->execute([$html,$content,($_SESSION['mb_id'] ?? 'admin'),$page_code,$site_id]);
            } else {
                $ins = $pdo->prepare("INSERT INTO ".CMS_TABLE_PAGES." (page_code,page_site,page_html,page_content,page_status,created_by,page_date) VALUES (?,?,?,?, 'published', ?, NOW())");
                $ok = $ins->execute([$page_code,$site_id,$html,$content,($_SESSION['mb_id'] ?? 'admin')]);
            }
            echo json_encode(['success'=>(bool)$ok]);
            break;

        case 'add_menu':
            $menu_name = $_POST['menu_name'] ?? '';
            $parent_code = $_POST['parent_code'] ?? '';
            $level = (int)($_POST['level'] ?? 1);
            $site_id = (int)($_POST['site_id'] ?? 0);
            $menu_url = $_POST['menu_url'] ?? '';
            $menu_target = isset($_POST['menu_target']) ? (int)$_POST['menu_target'] : 0; // 0 self, 1 blank
            $menu_slug = $_POST['menu_slug'] ?? '';
            $auto_fs = isset($_POST['auto_fs']) && (string)$_POST['auto_fs'] === '1';
            if (!$menu_name) throw new Exception('메뉴 이름 필요');
            
            // 3자리 체계 코드 생성: 최상위 3자리, 1차 하위 6자리, 2차 하위 9자리
            if ($parent_code === '') {
                // 최상위: 길이 3 고정
                $stmt = $pdo->prepare("SELECT MAX(CAST(mn_code AS UNSIGNED)) FROM ".CMS_TABLE_MENUS." WHERE (mn_parent='' OR mn_parent IS NULL) AND mn_site=? AND LENGTH(mn_code)=3");
                $stmt->execute([$site_id]);
                $next = ((int)$stmt->fetchColumn()) + 1;
                $mn_code = str_pad($next, 3, '0', STR_PAD_LEFT);
                $mn_parent = '';
            } else {
                // 하위: 부모 코드 뒤에 3자리 suffix 추가
                $stmt = $pdo->prepare("SELECT MAX(CAST(RIGHT(mn_code,3) AS UNSIGNED)) FROM ".CMS_TABLE_MENUS." WHERE mn_parent=? AND mn_site=?");
                $stmt->execute([$parent_code, $site_id]);
                $next = ((int)$stmt->fetchColumn()) + 1;
                $mn_code = $parent_code . str_pad($next, 3, '0', STR_PAD_LEFT);
                $mn_parent = $parent_code;
            }
            
            // 순서(rank)
            $rk = $pdo->prepare("SELECT MAX(mn_rank) FROM ".CMS_TABLE_MENUS." WHERE mn_parent=? AND mn_site=?");
            $rk->execute([$mn_parent, $site_id]);
            $rank = ((int)$rk->fetchColumn()) + 1;
            
            // 경로는 전체 코드 사용 (중복 연결 방지)
            $mn_path = $mn_code;
            
            // 레벨 자동 계산: 코드 길이로 산정 (3자리 단위)
            $calc_level = max(1, (int)(strlen($mn_code) / 3));
            // 정책: 외부에서 전달된 level 값에 관계없이 시스템이 계산한 값을 사용
            $level = $calc_level;

            // 허용 깊이: 최상위(3) + 1차(6) + 2차(9) = 최대 9자리
            if (strlen($mn_code) > 9) {
                throw new Exception('메뉴는 2차 하위(총 3단계)까지 생성할 수 있습니다.');
            }
            
            // Ensure mn_slug column exists when provided
            if ($menu_slug !== '') {
                try { $pdo->exec("ALTER TABLE ".CMS_TABLE_MENUS." ADD COLUMN IF NOT EXISTS mn_slug VARCHAR(128) NULL AFTER mn_code"); } catch (Exception $ex) { /* ignore */ }
                try {
                    $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'mn_slug'");
                    $chk->execute([CMS_TABLE_MENUS]);
                    if ((int)$chk->fetchColumn() === 0) {
                        $pdo->exec("ALTER TABLE ".CMS_TABLE_MENUS." ADD COLUMN mn_slug VARCHAR(128) NULL AFTER mn_code");
                    }
                } catch (Exception $e) { /* ignore */ }
            }

            $ins = $pdo->prepare("INSERT INTO ".CMS_TABLE_MENUS." (mn_code,mn_parent,mn_name,mn_url,mn_site,mn_rank,mn_level,mn_path,mn_target,mn_visible,mn_type,mn_auth,created_at" . ($menu_slug!==''?", mn_slug":"") . ") VALUES (?,?,?,?,?,?,?,?,?,?,0,0,NOW()" . ($menu_slug!==''?", ?":"") . ")");
            $params = [$mn_code,$mn_parent,$menu_name,$menu_url,$site_id,$rank,$level,$mn_path,$menu_target,1];
            if ($menu_slug !== '') { $params[] = $menu_slug; }
            $ok = $ins->execute($params);

            $new_id = (int)$pdo->lastInsertId();

            // Optional: create folder/file from template for internal URLs
            $fs_result = null;
            if ($ok && $auto_fs && $menu_url !== '') {
                $u = trim($menu_url);
                $is_external = (stripos($u, 'http://') === 0 || stripos($u, 'https://') === 0);
                if (!$is_external) {
                    $pathOnly = parse_url($u, PHP_URL_PATH) ?: '';
                    if ($pathOnly !== '' && strpos($pathOnly, '..') === false) {
                        // Absolute internal path expected starting with '/'
                        if ($pathOnly[0] !== '/') { $pathOnly = '/' . $pathOnly; }
                        $docRoot = rtrim(dirname(__DIR__, 3), '/'); // /home/plant/html
                        $absPath = $docRoot . $pathOnly;
                        $created = false; $fileCreated = false;
                        if (substr($absPath, -1) === '/') {
                            // Directory → create and place index.php
                            if (!is_dir($absPath)) { @mkdir($absPath, 0775, true); $created = is_dir($absPath); }
                            $targetFile = rtrim($absPath, '/') . '/index.php';
                            if (!file_exists($targetFile)) {
                                $tpl = rtrim(dirname(__DIR__, 3), '/') . '/pages/_templates/blank-index.php';
                                if (!file_exists($tpl)) {
                                    // Fallback content if template is missing
                                    @file_put_contents($targetFile, "<?php\nrequire_once '../../includes/config.php';\n\n\$page_title = '새 페이지';\ninclude __DIR__ . '/../../includes/header.php';\n?>\n<div class=\"container\"><p>새 페이지가 생성되었습니다.</p></div>\n<?php include __DIR__ . '/../../includes/footer.php'; ?>\n");
                                } else {
                                    @copy($tpl, $targetFile);
                                }
                                $fileCreated = file_exists($targetFile);
                            }
                        } else {
                            // File path
                            $dir = dirname($absPath);
                            if (!is_dir($dir)) { @mkdir($dir, 0775, true); $created = is_dir($dir); }
                            if (strtolower(substr($absPath, -4)) === '.php' && !file_exists($absPath)) {
                                $tpl = rtrim(dirname(__DIR__, 3), '/') . '/pages/_templates/blank-index.php';
                                if (file_exists($tpl)) { @copy($tpl, $absPath); } else { @file_put_contents($absPath, "<?php echo '페이지'; ?>"); }
                                $fileCreated = file_exists($absPath);
                            }
                        }
                        $fs_result = ['dirCreated' => $created, 'fileCreated' => $fileCreated, 'path' => $absPath];
                    }
                }
            }

            echo json_encode(['success'=>(bool)$ok,'menu_code'=>$mn_code,'menu_id'=>$new_id,'fs'=>$fs_result]);
            break;

        case 'delete_menu':
            $menu_id = $_POST['menu_id'] ?? '';
            if (!$menu_id) throw new Exception('메뉴 ID 필요');
            $s = $pdo->prepare("SELECT mn_code FROM " . CMS_TABLE_MENUS . " WHERE mn_id=?");
            $s->execute([$menu_id]);
            $m = $s->fetch(PDO::FETCH_ASSOC);
            if (!$m) throw new Exception('메뉴 없음');
            $child = $pdo->prepare("SELECT COUNT(*) FROM " . CMS_TABLE_MENUS . " WHERE mn_parent=?");
            $child->execute([$m['mn_code']]);
            if ((int)$child->fetchColumn() > 0) throw new Exception('하위 메뉴가 있어 삭제할 수 없습니다');
            $del = $pdo->prepare("DELETE FROM " . CMS_TABLE_MENUS . " WHERE mn_id=?");
            $ok = $del->execute([$menu_id]);
            echo json_encode(['success' => (bool)$ok]);
            break;

        case 'update_menu_order':
            $orders = $_POST['menu_orders'] ?? [];
            if (is_string($orders)) {
                $decoded = json_decode($orders, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $orders = $decoded;
                }
            }
            if (!$orders || !is_array($orders)) throw new Exception('순서 정보 필요');
            $pdo->beginTransaction();
            foreach ($orders as $o) {
                $st = $pdo->prepare("UPDATE " . CMS_TABLE_MENUS . " SET mn_rank=? WHERE mn_id=?");
                $st->execute([(int)$o['rank'], (int)$o['menu_id']]);
            }
            $pdo->commit();
            echo json_encode(['success'=>true]);
            break;

        case 'get_menu_details':
            $menu_id = $_POST['menu_id'] ?? '';
            if (!$menu_id) throw new Exception('메뉴 ID 필요');
            $st = $pdo->prepare("SELECT * FROM ".CMS_TABLE_MENUS." WHERE mn_id=?");
            $st->execute([$menu_id]);
            $menu = $st->fetch(PDO::FETCH_ASSOC);
            if (!$menu) throw new Exception('메뉴 없음');
            echo json_encode(['success'=>true,'menu'=>$menu]);
            break;

        case 'get_menu_by_code':
            // 코드와 사이트로 메뉴 조회 (빌더 헤더에서 메뉴명/슬러그 표시용)
            $menu_code = $_POST['menu_code'] ?? '';
            $site_id = (int)($_POST['site_id'] ?? 0);
            if ($menu_code === '') throw new Exception('메뉴 코드 필요');
            // 우선: 정확히 일치 + (site 일치 또는 NULL/0)
            $sql = "SELECT mn_id, mn_code, mn_name, mn_slug, mn_site FROM ".CMS_TABLE_MENUS." WHERE mn_code=? AND (mn_site=? OR mn_site IS NULL OR mn_site=0) LIMIT 1";
            $st = $pdo->prepare($sql);
            $st->execute([$menu_code, $site_id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            // 보조: 어떠한 사이트라도 해당 코드가 있으면 하나 반환
            if (!$row) {
                $st2 = $pdo->prepare("SELECT mn_id, mn_code, mn_name, mn_slug, mn_site FROM ".CMS_TABLE_MENUS." WHERE mn_code=? LIMIT 1");
                $st2->execute([$menu_code]);
                $row = $st2->fetch(PDO::FETCH_ASSOC);
            }
            if (!$row) throw new Exception('메뉴를 찾을 수 없습니다');
            echo json_encode(['success'=>true, 'menu'=>$row]);
            break;

        case 'update_menu':
            $menu_id = $_POST['menu_id'] ?? '';
            if (!$menu_id) throw new Exception('메뉴 ID 필요');
            $menu_name = $_POST['menu_name'] ?? '';
            $menu_subtitle = $_POST['menu_subtitle'] ?? '';
            $menu_url = $_POST['menu_url'] ?? '';
            $menu_description = $_POST['menu_description'] ?? '';
            $menu_target = isset($_POST['menu_target']) ? 1 : 0;
            $menu_visible = isset($_POST['menu_visible']) ? 1 : 0;
            // link configuration
            $menu_type = isset($_POST['menu_type']) ? (int)$_POST['menu_type'] : null; // 0: page, 1: board, 2: link
            $menu_page_code = $_POST['menu_page_code'] ?? null;
            $menu_board_table = $_POST['menu_board_table'] ?? null;
            $menu_slug = $_POST['menu_slug'] ?? null; // 영문 페이지명 (slug)
            // exposure positions: comma separated values among gnb,footer,lnb
            $menu_positions = isset($_POST['menu_positions']) ? trim((string)$_POST['menu_positions']) : null;

            // Fetch current for safety checks
            $cur = $pdo->prepare("SELECT mn_code FROM ".CMS_TABLE_MENUS." WHERE mn_id=?");
            $cur->execute([$menu_id]);
            $curr = $cur->fetch(PDO::FETCH_ASSOC);
            if (!$curr) throw new Exception('메뉴 없음');
            $current_code = trim((string)($curr['mn_code'] ?? ''));

            // Disallow changing mn_code through this endpoint
            if ($menu_page_code !== null && $menu_page_code !== '' && $menu_page_code !== $current_code) {
                throw new Exception('메뉴 코드(mn_code)는 이 경로로 변경할 수 없습니다. 하위 메뉴 구조 안정성을 위해 코드 변경은 금지됩니다.');
            }
            $sql = "UPDATE ".CMS_TABLE_MENUS." SET mn_name=?, mn_intro1=?, mn_url=?, mn_description=?, mn_target=?, mn_visible=?";
            $params = [$menu_name,$menu_subtitle,$menu_url,$menu_description,$menu_target,$menu_visible];
            if ($menu_type !== null) { $sql .= ", mn_type=?"; $params[] = $menu_type; }
            // Code change is not allowed here (validated above). Keep existing mn_code.
            if ($menu_board_table !== null) { $sql .= ", mn_board=?"; $params[] = $menu_board_table; }
            // Try to persist slug if column exists; create it if missing
            if ($menu_slug !== null) {
                try {
                    $pdo->exec("ALTER TABLE ".CMS_TABLE_MENUS." ADD COLUMN IF NOT EXISTS mn_slug VARCHAR(128) NULL AFTER mn_code");
                } catch (Exception $ex) { /* ignore for older MySQL; fallback below */ }
                try {
                    // Fallback detection for MySQL versions without IF NOT EXISTS
                    $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'mn_slug'");
                    $chk->execute([CMS_TABLE_MENUS]);
                    if ((int)$chk->fetchColumn() === 0) {
                        $pdo->exec("ALTER TABLE ".CMS_TABLE_MENUS." ADD COLUMN mn_slug VARCHAR(128) NULL AFTER mn_code");
                    }
                    $sql .= ", mn_slug=?"; $params[] = $menu_slug;
                } catch (Exception $ex2) { /* ignore */ }
            }
            // Persist exposure positions if provided
            if ($menu_positions !== null) {
                try {
                    $pdo->exec("ALTER TABLE ".CMS_TABLE_MENUS." ADD COLUMN IF NOT EXISTS mn_positions VARCHAR(64) NULL AFTER mn_slug");
                } catch (Exception $ex) { /* ignore for older MySQL */ }
                try {
                    $chk2 = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'mn_positions'");
                    $chk2->execute([CMS_TABLE_MENUS]);
                    if ((int)$chk2->fetchColumn() === 0) {
                        $pdo->exec("ALTER TABLE ".CMS_TABLE_MENUS." ADD COLUMN mn_positions VARCHAR(64) NULL AFTER mn_slug");
                    }
                    $sql .= ", mn_positions=?"; $params[] = $menu_positions;
                } catch (Exception $ex3) { /* ignore */ }
            }
            $sql .= ", updated_at=NOW() WHERE mn_id=?"; $params[] = $menu_id;
            $st = $pdo->prepare($sql);
            $ok = $st->execute($params);
            echo json_encode(['success'=>(bool)$ok]);
            break;

        case 'link_menu':
            // Dedicated endpoint to bind menu to a page/board/link target
            $menu_id = $_POST['menu_id'] ?? '';
            if (!$menu_id) throw new Exception('메뉴 ID 필요');
            $menu_type = (int)($_POST['menu_type'] ?? 0); // 0 page, 1 board, 2 link
            $page_code = $_POST['page_code'] ?? '';
            $board_table = $_POST['board_table'] ?? '';
            $url = $_POST['url'] ?? '';
            $target = isset($_POST['target']) ? (int)$_POST['target'] : 0; // 0 self, 1 blank
            // Fetch current code and disallow changing it
            $cur = $pdo->prepare("SELECT mn_code FROM ".CMS_TABLE_MENUS." WHERE mn_id=?");
            $cur->execute([$menu_id]);
            $curr = $cur->fetch(PDO::FETCH_ASSOC);
            if (!$curr) throw new Exception('메뉴 없음');
            $current_code = trim((string)($curr['mn_code'] ?? ''));
            if ($menu_type === 0 && $page_code !== '' && $page_code !== $current_code) {
                throw new Exception('메뉴 코드(mn_code)는 링크 설정에서 변경할 수 없습니다.');
            }
            $sql = "UPDATE ".CMS_TABLE_MENUS." SET mn_type=?, mn_board=?, mn_url=?, mn_target=?, updated_at=NOW() WHERE mn_id=?";
            $st = $pdo->prepare($sql);
            $ok = $st->execute([$menu_type, $board_table, $url, $target, $menu_id]);
            echo json_encode(['success'=>(bool)$ok]);
            break;

        case 'delete_page_content':
            // Delete stored content for a given page_code and site_id (with backup)
            $page_code = $_POST['page_code'] ?? '';
            $site_id = (int)($_POST['site_id'] ?? 0);
            if (!$page_code) throw new Exception('페이지 코드 필요');
            $pdo->beginTransaction();
            try {
                // Backup all matching rows
                $sel = $pdo->prepare("SELECT * FROM ".CMS_TABLE_PAGES." WHERE page_code=? AND (page_site = ? OR (page_site IS NULL AND ? = 0) OR (page_site=0 AND ?=0))");
                $sel->execute([$page_code, $site_id, $site_id, $site_id]);
                $rows = $sel->fetchAll(PDO::FETCH_ASSOC);
                if ($rows) {
                    $bk = $pdo->prepare("INSERT INTO ".CMS_TABLE_PAGES_BACKUP." (page_code,page_site,page_html,page_content,page_date,backup_reason) VALUES (?,?,?,?,?, 'admin_delete')");
                    foreach ($rows as $r) {
                        $bk->execute([$r['page_code'], $r['page_site'], $r['page_html'] ?? '', $r['page_content'] ?? '', $r['page_date']]);
                    }
                }
                // Delete
                $del = $pdo->prepare("DELETE FROM ".CMS_TABLE_PAGES." WHERE page_code=? AND (page_site = ? OR (page_site IS NULL AND ? = 0) OR (page_site=0 AND ?=0))");
                $ok = $del->execute([$page_code, $site_id, $site_id, $site_id]);
                $pdo->commit();
                echo json_encode(['success'=>(bool)$ok]);
            } catch (Exception $ex) {
                $pdo->rollBack();
                throw $ex;
            }
            break;

        case 'migrate_codes_3digit':
            // 모든 메뉴 코드를 2자리 세그먼트에서 3자리 세그먼트로 변환
            // 예: 01 -> 001, 0101 -> 001001
            $confirm = $_POST['confirm'] ?? '';
            if ($confirm !== 'YES') throw new Exception('확인 토큰이 필요합니다. confirm=YES');
            $pdo->beginTransaction();
            try {
                // 전체 메뉴 조회 (코드 길이 오름차순으로 처리)
                $rows = $pdo->query("SELECT mn_id, mn_code, mn_parent FROM ".CMS_TABLE_MENUS." ORDER BY LENGTH(mn_code) ASC, mn_code ASC")->fetchAll(PDO::FETCH_ASSOC);
                if (!$rows) { echo json_encode(['success'=>true,'updated'=>0]); break; }

                // 구코드→신코드 매핑 구성
                $map = [];
                foreach ($rows as $r) {
                    $old = trim((string)$r['mn_code']); if ($old==='') continue;
                    $len = strlen($old);
                    if ($len % 3 === 0 && $len >= 3) { $map[$old] = $old; continue; }
                    if ($len % 2 === 0) {
                        $chunks = str_split($old, 2);
                        $new = '';
                        foreach ($chunks as $c) { $new .= str_pad((string)intval($c,10), 3, '0', STR_PAD_LEFT); }
                        $map[$old] = $new;
                    } else {
                        $map[$old] = $old; // 비정형 코드는 유지
                    }
                }

                // 1차: 코드 갱신
                foreach ($rows as $r) {
                    $old = $r['mn_code']; $new = $map[$old] ?? $old;
                    if ($new !== $old) {
                        $u = $pdo->prepare("UPDATE ".CMS_TABLE_MENUS." SET mn_code=? WHERE mn_id=?");
                        $u->execute([$new, $r['mn_id']]);
                    }
                }

                // 2차: 부모/경로/레벨 갱신
                $rows2 = $pdo->query("SELECT mn_id, mn_code, mn_parent FROM ".CMS_TABLE_MENUS)->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows2 as $r) {
                    $parentOld = trim((string)($r['mn_parent'] ?? ''));
                    $parentNew = ($parentOld!=='') ? ($map[$parentOld] ?? $parentOld) : '';
                    $codeNow = $r['mn_code'];
                    $levelNow = max(1, (int)(strlen($codeNow)/3));
                    $pathNow = $codeNow;
                    $u2 = $pdo->prepare("UPDATE ".CMS_TABLE_MENUS." SET mn_parent=?, mn_path=?, mn_level=? WHERE mn_id=?");
                    $u2->execute([$parentNew, $pathNow, $levelNow, $r['mn_id']]);
                }

                $pdo->commit();
                echo json_encode(['success'=>true,'updated'=>count($rows)]);
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
            break;

        default:
            echo json_encode(['success'=>false,'error'=>'Unknown action']);
    }
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
