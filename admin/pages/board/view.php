<?php
/**
 * Board Post View
 * URL: ?page=board/view&table={table_name}&id={post_id}
 */

include __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

$tableParam = isset($_GET['table']) ? preg_replace('/[^a-zA-Z0-9_]/','', (string)$_GET['table']) : '';
$postId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($tableParam === '' || $postId <= 0) {
  echo '<div class="bg-white shadow rounded-lg p-6 text-red-600">잘못된 접근입니다. (table, id 필요)</div>';
  include __DIR__ . '/../../includes/footer.php';
  exit;
}

try { $pdo = Database::getInstance()->getConnection(); }
catch (Exception $e) {
  echo '<div class="bg-white shadow rounded-lg p-6 text-red-600">DB 연결 실패</div>';
  include __DIR__ . '/../../includes/footer.php';
  exit;
}

$base = (defined('BOARD_PREFIX') ? BOARD_PREFIX : (defined('DB_PREFIX') ? DB_PREFIX : '')) . $tableParam . '_';
$tblBoard = $base . 'board';
$tblImages = $base . 'images';
$tblFiles = $base . 'files';

// 게시글 조회
$st = $pdo->prepare("SELECT * FROM `{$tblBoard}` WHERE id = ? LIMIT 1");
$st->execute([$postId]);
$post = $st->fetch(PDO::FETCH_ASSOC);
if (!$post) {
  echo '<div class="bg-white shadow rounded-lg p-6 text-red-600">게시글을 찾을 수 없습니다.</div>';
  include __DIR__ . '/../../includes/footer.php';
  exit;
}

// 조회수 +1
$pdo->prepare("UPDATE `{$tblBoard}` SET view_count = view_count + 1 WHERE id = ?")->execute([$postId]);

// 첨부 이미지/파일
$imgs = [];
try {
  $st2 = $pdo->prepare("SELECT * FROM `{$tblImages}` WHERE post_id = ? ORDER BY sort_order ASC, id ASC");
  $st2->execute([$postId]);
  $imgs = $st2->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) { /* ignore if no table */ }

$files = [];
try {
  $st3 = $pdo->prepare("SELECT * FROM `{$tblFiles}` WHERE post_id = ? ORDER BY id ASC");
  $st3->execute([$postId]);
  $files = $st3->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) { /* ignore if no table */ }

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
?>

<div class="bg-white shadow-sm rounded-2xl p-6 max-w-5xl">
  <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between mb-6">
    <div>
      <a href="?page=board/manage&amp;table=<?php echo urlencode($tableParam); ?>" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-800"><i class="fas fa-arrow-left"></i> 목록으로 돌아가기</a>
      <h1 class="mt-4 text-3xl font-semibold text-gray-900"><?php echo h($post['subject'] ?? ''); ?></h1>
      <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-gray-500">
        <span class="inline-flex items-center gap-1"><i class="fas fa-user text-gray-400"></i> <?php echo h($post['name'] ?? $post['author'] ?? ''); ?></span>
        <span class="inline-flex items-center gap-1"><i class="fas fa-calendar text-gray-400"></i> <?php echo h($post['created_at'] ?? ''); ?></span>
        <span class="inline-flex items-center gap-1"><i class="fas fa-eye text-gray-400"></i> <?php echo number_format((int)($post['view_count'] ?? 0)); ?>회</span>
        <?php if (!empty($post['status'])): ?>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold <?php echo ($post['status']==='published')?'bg-green-100 text-green-700':'bg-gray-100 text-gray-700'; ?>"><?php echo h($post['status']); ?></span>
        <?php endif; ?>
      </div>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="?page=board/post_write&amp;table=<?php echo urlencode($tableParam); ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-indigo-200 bg-indigo-50 text-sm text-indigo-600 hover:bg-indigo-100"><i class="fas fa-pen"></i> 새 글 작성</a>
      <a href="?page=board/post_edit&amp;table=<?php echo urlencode($tableParam); ?>&amp;id=<?php echo (int)$postId; ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-yellow-200 bg-yellow-50 text-sm text-yellow-600 hover:bg-yellow-100"><i class="fas fa-edit"></i> 수정</a>
      <button type="button" id="btnDelete" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-red-200 bg-red-50 text-sm text-red-600 hover:bg-red-100"><i class="fas fa-trash"></i> 삭제</button>
    </div>
  </div>

  <?php if (!empty($imgs)): ?>
  <section class="mb-8 space-y-3">
    <div class="flex items-center justify-between">
      <h2 class="text-lg font-semibold text-gray-900">첨부 이미지</h2>
      <span class="text-xs text-gray-400">총 <?php echo count($imgs); ?>건</span>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
      <?php foreach ($imgs as $im):
        $thumb = $im['thumbnail_path'] ?: '';
        $src = $thumb ?: ($im['file_path'] ?: '');
        $full = $im['file_path'] ?: $src;
        if (!$src) continue;
      ?>
        <a href="<?php echo h($full); ?>" target="_blank" class="group relative overflow-hidden rounded-xl border border-gray-100 shadow-sm">
          <img src="<?php echo h($src); ?>" alt="image" class="w-full h-48 object-cover transition duration-200 group-hover:scale-105">
          <div class="absolute inset-0 flex items-center justify-center bg-black/30 opacity-0 transition group-hover:opacity-100">
            <span class="inline-flex items-center gap-2 px-3 py-1 text-xs font-medium text-white bg-black/50 rounded-full"><i class="fas fa-external-link-alt"></i> 원본 보기</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="rounded-2xl border border-gray-100 bg-gray-50/60 p-6">
    <div class="prose max-w-none prose-indigo">
      <?php echo (string)($post['content'] ?? ''); ?>
    </div>
  </section>

  <?php if (!empty($files)): ?>
  <section class="mt-8">
    <div class="flex items-center justify-between mb-3">
      <h2 class="text-lg font-semibold text-gray-900">첨부파일</h2>
      <span class="text-xs text-gray-400">총 <?php echo count($files); ?>건</span>
    </div>
    <div class="rounded-xl border border-gray-100 bg-white">
      <ul class="divide-y divide-gray-100">
        <?php foreach ($files as $f): ?>
        <li class="flex items-center justify-between gap-3 px-4 py-3">
          <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600"><i class="fas fa-paperclip"></i></div>
            <div class="text-sm">
              <a class="font-medium text-indigo-600 hover:text-indigo-800" href="<?php echo h($f['file_path']); ?>" target="_blank"><?php echo h($f['original_name'] ?: basename($f['file_path'])); ?></a>
              <p class="text-xs text-gray-400 mt-0.5"><?php echo number_format((int)$f['file_size']); ?> bytes</p>
            </div>
          </div>
          <a class="inline-flex items-center gap-2 text-xs text-gray-500 hover:text-gray-700" href="<?php echo h($f['file_path']); ?>" target="_blank"><i class="fas fa-download"></i> 다운로드</a>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
  <?php endif; ?>

  <div class="mt-10 flex flex-wrap justify-between gap-3 border-t border-gray-100 pt-4">
    <div class="text-xs text-gray-400">게시글 ID: <?php echo (int)$postId; ?></div>
    <div class="flex flex-wrap gap-2">
      <a href="?page=board/manage&amp;table=<?php echo urlencode($tableParam); ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-gray-200 bg-white text-sm text-gray-600 hover:bg-gray-50"><i class="fas fa-th-list"></i> 목록</a>
      <a href="?page=board/post_edit&amp;table=<?php echo urlencode($tableParam); ?>&amp;id=<?php echo (int)$postId; ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-yellow-200 bg-yellow-50 text-sm text-yellow-600 hover:bg-yellow-100"><i class="fas fa-edit"></i> 수정</a>
      <button type="button" id="btnDeleteFooter" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-red-200 bg-red-50 text-sm text-red-600 hover:bg-red-100"><i class="fas fa-trash"></i> 삭제</button>
    </div>
  </div>
</div>

<script>
document.getElementById('btnDelete').addEventListener('click', function(){
  if (!confirm('정말로 삭제하시겠습니까?')) return;
  const fd = new FormData();
  fd.append('table', '<?php echo htmlspecialchars($tblBoard, ENT_QUOTES); ?>');
  fd.append('pk', 'id');
  fd.append('id', '<?php echo (int)$postId; ?>');
  fetch('/admin/api/board/delete.php', { method:'POST', body: fd })
    .then(r=>r.json())
    .then(res=>{
      if (res && res.success) {
        alert('삭제되었습니다.');
        location.href='?page=board/manage&table=<?php echo urlencode($tableParam); ?>';
      } else {
        alert((res && res.error) || '삭제 중 오류');
      }
    })
    .catch(()=> alert('서버 오류'));
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
