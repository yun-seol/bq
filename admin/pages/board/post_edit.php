<?php
/**
 * Board Post - Edit (update existing post)
 * URL: ?page=board/post_edit&table={table}&id={post_id}
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$__tblParam = isset($_GET['table']) ? preg_replace('/[^a-zA-Z0-9_]/','', (string)$_GET['table']) : '';
$__targetTable = ($__tblParam !== '') ? ((defined('BOARD_PREFIX')?BOARD_PREFIX:'') . $__tblParam . '_board') : '';
$__editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$__editPost = null; $__editImages = []; $__editFiles = [];

if ($__editId <= 0 || $__targetTable === '') {
  include __DIR__ . '/../../includes/header.php';
  echo '<div class="bg-white shadow rounded-lg p-6 text-red-600">잘못된 접근입니다. (table, id 필요)</div>';
  include __DIR__ . '/../../includes/footer.php';
  exit;
}

try {
  $pdo = Database::getInstance()->getConnection();
  $st = $pdo->prepare('SELECT * FROM `'.$__targetTable.'` WHERE id = ? LIMIT 1');
  $st->execute([$__editId]);
  $__editPost = $st->fetch(PDO::FETCH_ASSOC) ?: null;
  $base = (defined('BOARD_PREFIX') ? BOARD_PREFIX : '') . $__tblParam . '_';
  $imgTbl = $base . 'images';
  $fileTbl = $base . 'files';
  try { $st2 = $pdo->prepare('SELECT * FROM `'.$imgTbl.'` WHERE post_id = ? ORDER BY sort_order ASC, id ASC'); $st2->execute([$__editId]); $__editImages = $st2->fetchAll(PDO::FETCH_ASSOC) ?: []; } catch (Throwable $e) {}
  try { $st3 = $pdo->prepare('SELECT * FROM `'.$fileTbl.'` WHERE post_id = ? ORDER BY id ASC'); $st3->execute([$__editId]); $__editFiles = $st3->fetchAll(PDO::FETCH_ASSOC) ?: []; } catch (Throwable $e) {}
} catch (Throwable $e) {}

$pageTitle = '게시글 수정';
$pageSubtitle = '기존 게시글을 수정합니다.';
include __DIR__ . '/../../includes/header.php';
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" rel="stylesheet">

<div class="bg-white shadow-sm rounded-2xl p-6 max-w-5xl">
  <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between mb-6">
    <div>
      <p class="text-xs uppercase tracking-[0.2em] text-indigo-500">게시판 관리</p>
      <h2 class="text-2xl font-semibold text-gray-900 mt-1"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500 mt-2">등록된 게시글의 내용을 업데이트하고 첨부파일을 관리하세요.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="?page=board/manage<?php echo $__tblParam!==''?('&table='.urlencode($__tblParam)) : ''; ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-gray-200 text-sm text-gray-600 hover:bg-gray-50"><i class="fas fa-list"></i> 목록으로</a>
      <a href="?page=board/view&amp;table=<?php echo urlencode($__tblParam); ?>&amp;id=<?php echo (int)$__editId; ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-indigo-200 bg-indigo-50 text-sm text-indigo-600 hover:bg-indigo-100"><i class="fas fa-eye"></i> 상세보기</a>
    </div>
  </div>

  <div class="rounded-xl border border-dashed border-indigo-200 bg-indigo-50/50 p-4 mb-6">
    <div class="flex gap-3">
      <div class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-100 text-indigo-600"><i class="fas fa-info"></i></div>
      <div class="text-sm text-indigo-900 leading-relaxed">
        <p class="font-semibold">수정 후에도 썸네일 재생성이 가능합니다.</p>
        <p class="mt-1">첨부파일 영역은 이미지 업로드를 제한하며, 에디터 내 이미지 업로드 버튼을 통해 이미지를 삽입하세요.</p>
      </div>
    </div>
  </div>

  <form id="postForm" class="space-y-10">
    <section class="space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">기본 정보</h3>
        <span class="text-xs text-gray-400">필수 필드를 확인하세요</span>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">게시판명<span class="text-red-500">*</span></label>
          <input type="text" id="table" name="table" value="<?php echo htmlspecialchars($__targetTable, ENT_QUOTES); ?>" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm bg-gray-50 focus:ring-indigo-500 focus:border-indigo-500" readonly>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">제목</label>
          <input type="text" id="wr_subject" name="wr_subject" value="<?php echo $__editPost ? htmlspecialchars($__editPost['subject'] ?? '', ENT_QUOTES) : '';?>" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">작성자</label>
          <input type="text" id="wr_name" name="wr_name" value="<?php echo $__editPost ? htmlspecialchars($__editPost['name'] ?? ($__editPost['author'] ?? ''), ENT_QUOTES) : '';?>" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <label class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 hover:bg-gray-50">
          <input type="checkbox" id="secret" name="secret" class="h-4 w-4 text-indigo-600 border-gray-300 rounded" <?php echo ($__editPost && !empty($__editPost['is_secret'])) ? 'checked' : ''; ?>>
          <span class="text-sm text-gray-700">비밀글로 유지</span>
        </label>
        <label class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 hover:bg-gray-50">
          <input type="checkbox" id="notice" name="notice" class="h-4 w-4 text-indigo-600 border-gray-300 rounded" <?php echo ($__editPost && !empty($__editPost['is_notice'])) ? 'checked' : ''; ?>>
          <span class="text-sm text-gray-700">공지로 유지</span>
        </label>
      </div>
    </section>

    <section class="space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">콘텐츠</h3>
        <span class="text-xs text-gray-400">에디터 이미지는 썸네일을 재생성할 수 있습니다</span>
      </div>
      <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4">
        <label class="block text-sm font-medium text-gray-700 mb-2">내용<span class="text-red-500">*</span></label>
        <textarea id="wr_content" name="wr_content" class="block w-full rounded-md border-gray-300 shadow-sm" rows="12" required><?php echo $__editPost ? (string)($__editPost['content'] ?? '') : '';?></textarea>
        <p class="text-xs text-gray-500 mt-2">이미지 업로드는 에디터 이미지를 사용하세요. (첨부 영역은 이미지 금지)</p>
      </div>
      <div id="generatedThumbs" class="hidden rounded-xl border border-dashed border-indigo-200 bg-white p-4">
        <div class="flex items-center justify-between mb-3">
          <h4 class="text-sm font-semibold text-gray-900">생성된 썸네일</h4>
          <span class="text-xs text-gray-400">필요한 썸네일 URL을 복사해 활용하세요</span>
        </div>
        <div id="generatedThumbsGrid" class="grid grid-cols-1 md:grid-cols-3 gap-3"></div>
      </div>
    </section>

    <section class="space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">새 첨부 추가</h3>
        <span class="text-xs text-gray-400">이미지는 에디터 이미지 업로드를 이용해주세요</span>
      </div>
      <div class="rounded-xl border border-gray-100 bg-white p-4 space-y-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
          <div class="flex items-center gap-3">
            <input id="attachInput" type="file" multiple class="hidden" accept=".mp4,.webm,.ogg,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.hwp,.ppts">
            <button type="button" id="attachPickBtn" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-gray-200 bg-gray-50 text-sm text-gray-700 hover:bg-gray-100">
              <i class="fas fa-paperclip"></i> 파일 선택
            </button>
            <span class="text-xs text-gray-500">문서/동영상 등 첨부 지원</span>
          </div>
          <div class="text-xs text-gray-400" id="attachLimitsInfo"></div>
        </div>
        <div id="attachDropzone" class="p-6 border-2 border-dashed border-gray-300 rounded-xl text-center text-sm text-gray-500 hover:border-indigo-300 transition">여기에 파일을 끌어다 놓으세요</div>
        <div id="attachList" class="grid grid-cols-1 md:grid-cols-2 gap-3"></div>
      </div>
    </section>

    <section class="space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">기존 첨부</h3>
        <span class="text-xs text-gray-400">읽기 전용으로 확인 가능합니다</span>
      </div>
      <div class="rounded-xl border border-gray-100 bg-white p-4 space-y-6">
        <?php if (!empty($__editImages)): ?>
        <div>
          <div class="text-xs font-semibold text-gray-500 mb-2">이미지</div>
          <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
            <?php foreach ($__editImages as $ei): $src = $ei['thumbnail_path'] ?: ($ei['file_path'] ?: ''); if (!$src) continue; ?>
              <div class="border rounded-lg p-2">
                <img src="<?php echo htmlspecialchars($src, ENT_QUOTES); ?>" class="w-full h-auto rounded-md border" alt="img">
                <div class="mt-2 text-xs text-gray-600 truncate" title="<?php echo htmlspecialchars($ei['original_name'] ?: basename($src), ENT_QUOTES); ?>"><?php echo htmlspecialchars($ei['original_name'] ?: basename($src), ENT_QUOTES); ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <?php if (!empty($__editFiles)): ?>
        <div>
          <div class="text-xs font-semibold text-gray-500 mb-2">파일</div>
          <ul class="list-disc list-inside text-sm text-gray-700">
            <?php foreach ($__editFiles as $ef): $url=$ef['file_path']; ?>
              <li><a class="text-indigo-600 hover:text-indigo-800 underline" href="<?php echo htmlspecialchars($url, ENT_QUOTES); ?>" target="_blank"><?php echo htmlspecialchars($ef['original_name'] ?: basename($url), ENT_QUOTES); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>
        <?php if (empty($__editImages) && empty($__editFiles)): ?>
        <p class="text-sm text-gray-500">등록된 첨부파일이 없습니다.</p>
        <?php endif; ?>
      </div>
    </section>

    <div class="flex flex-col gap-3 pt-4 border-t border-gray-100 md:flex-row md:justify-end md:items-center">
      <p class="text-xs text-gray-400 md:flex-1">수정 후 저장하면 게시물 목록으로 이동합니다. 변경 사항을 다시 확인하세요.</p>
      <div class="flex gap-2 md:justify-end">
        <a href="?page=board/manage<?php echo $__tblParam!==''?('&table='.urlencode($__tblParam)) : ''; ?>" class="inline-flex items-center justify-center px-4 py-2 rounded-md border border-gray-200 bg-white text-sm font-medium text-gray-600 hover:bg-gray-50">취소</a>
        <button type="submit" class="inline-flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-indigo-600 text-sm font-medium text-white shadow hover:bg-indigo-700"><i class="fas fa-save mr-2"></i>수정 저장</button>
      </div>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-ko-KR.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
$(function(){
  $('#wr_content').summernote({ height: 400, lang: 'ko-KR', toolbar: [['style',['style']],['font',['bold','underline','clear']],['color',['color']],['para',['ul','ol','paragraph']],['insert',['picture','link','video']],['view',['fullscreen','codeview']]], callbacks:{ onImageUpload: function(files){ for(let i=0;i<files.length;i++) uploadEditorFile(files[i]); } } });

  document.getElementById('attachPickBtn').addEventListener('click', function(){ document.getElementById('attachInput').click(); });
  document.getElementById('attachInput').addEventListener('change', function(e){ const files = Array.from(e.target.files||[]); files.forEach(f=>uploadAttachmentFile(f)); e.target.value=''; });
  const drop = document.getElementById('attachDropzone');
  if (drop) {
    ['dragenter','dragover'].forEach(evt=> drop.addEventListener(evt, function(e){ e.preventDefault(); e.stopPropagation(); drop.classList.add('border-indigo-400','bg-indigo-50'); }));
    ;['dragleave','dragend','drop'].forEach(evt=> drop.addEventListener(evt, function(e){ e.preventDefault(); e.stopPropagation(); drop.classList.remove('border-indigo-400','bg-indigo-50'); }));
    drop.addEventListener('drop', function(e){ const dt=e.dataTransfer; const files=dt?Array.from(dt.files||[]):[]; files.forEach(f=>uploadAttachmentFile(f)); });
  }

  // State
  const attachments = [];
  const MAX_FILES = 20;
  const MAX_FILE_SIZE_MB = 50;
  const imageExts=['jpg','jpeg','png','gif','webp'];
  const videoExts=['mp4','webm','ogg'];
  const docExts=['pdf','doc','docx','xls','xlsx','ppt','pptx','txt','hwp','ppts'];
  const allowed = [...videoExts, ...docExts];
  (function(){ const el=document.getElementById('attachLimitsInfo'); if(el) el.textContent = `최대 ${MAX_FILES}개, 파일당 ${MAX_FILE_SIZE_MB}MB 이하, 허용 확장자: ${allowed.join(', ')}`; })();

  function uploadAttachmentFile(file){
    if (attachments.length >= MAX_FILES) { alert('최대 업로드 개수를 초과했습니다.'); return; }
    const name=file.name||''; const ext=name.includes('.')?name.split('.').pop().toLowerCase():'';
    if (imageExts.includes(ext)) { alert('이미지는 첨부가 아닌 에디터 이미지 업로드를 사용해 주세요.'); return; }
    if (!allowed.includes(ext)) { alert('허용되지 않는 확장자입니다: '+ext); return; }
    const sizeMB=(file.size||0)/(1024*1024); if(sizeMB>MAX_FILE_SIZE_MB){ alert('파일 크기가 너무 큽니다. 최대 '+MAX_FILE_SIZE_MB+'MB'); return; }
    const fd=new FormData(); fd.append('file', file);
    fetch('/admin/api/board/upload.php',{method:'POST',body:fd}).then(r=>r.json()).then(data=>{
      if(!(data&&data.success&&data.file)){ alert('첨부 업로드 실패'); return; }
      const f=data.file; const e=(f.ext||'').toLowerCase(); const type=videoExts.includes(e)?'video':'file';
      attachments.push({ type, original_name: f.original_name||file.name, file_path: f.url, file_size: f.size||file.size||0, mime_type: f.mime||'', sort_order: attachments.length });
      renderAttachments();
    }).catch(()=>alert('첨부 업로드 중 오류가 발생했습니다.'));
  }

  function renderAttachments(){
    const wrap=document.getElementById('attachList'); if(!wrap) return; wrap.innerHTML='';
    attachments.forEach((att,idx)=>{
      const card=document.createElement('div'); card.className='border rounded p-3 flex gap-3 items-start';
      const preview=`<div class="w-20 h-20 rounded border bg-gray-50 flex items-center justify-center text-xs text-gray-500">${att.type.toUpperCase()}</div>`;
      card.innerHTML = `${preview}
        <div class="flex-1 text-sm">
          <div class="font-medium text-gray-800 truncate" title="${att.original_name}">${att.original_name}</div>
          <div class="text-xs text-gray-500 break-all">${att.file_path}</div>
          <div class="text-xs text-gray-500 mt-1">${att.mime_type||''} ${att.file_size?(' · '+att.file_size+' bytes'):''}</div>
        </div>
        <div>
          <button type="button" data-idx="${idx}" class="btn-remove-att text-xs bg-red-50 hover:bg-red-100 text-red-700 px-2 py-1 rounded">삭제</button>
        </div>`;
      wrap.appendChild(card);
    });
    wrap.querySelectorAll('.btn-remove-att').forEach(btn=>{
      btn.addEventListener('click', function(){ const i=parseInt(this.getAttribute('data-idx')); if(isNaN(i)) return; attachments.splice(i,1); attachments.forEach((a,j)=>a.sort_order=j); renderAttachments(); });
    });
  }

  function uploadEditorFile(file){
    const fd=new FormData(); fd.append('file', file);
    fetch('/admin/api/board/upload.php',{method:'POST',body:fd}).then(r=>r.json()).then(data=>{
      if(data.success && data.file && data.file.url){ $('#wr_content').summernote('insertImage', data.file.url); openCropModal(data.file.url, data.file.thumb_url || null); }
      else { alert('업로드 실패: '+(data.error||'알 수 없는 오류')); }
    }).catch(()=>alert('업로드 중 오류가 발생했습니다.'));
  }

  // Cropper
  let cropper=null; let currentUploadUrl=''; let lastThumbs=null; let selectedRatio='1:1';
  function openCropModal(imageUrl, initialThumb){ currentUploadUrl=imageUrl; const modal=document.getElementById('cropModal'); const img=document.getElementById('cropImage'); modal.classList.remove('hidden'); modal.classList.add('flex'); if(cropper){cropper.destroy(); cropper=null;} img.src=imageUrl; img.onload=function(){ cropper=new Cropper(img,{aspectRatio:1,viewMode:1,autoCropArea:0.9,dragMode:'move',background:false,movable:true,zoomable:true}); } }
  function closeCropModal(){ const modal=document.getElementById('cropModal'); modal.classList.add('hidden'); modal.classList.remove('flex'); if(cropper){cropper.destroy(); cropper=null;} currentUploadUrl=''; }
  document.addEventListener('click', function(e){ if(e.target && e.target.id==='cropCloseBtn') closeCropModal(); });
  document.addEventListener('click', function(e){ if(e.target && e.target.id==='useOriginalBtn') closeCropModal(); });
  document.addEventListener('click', function(e){ if(e.target && e.target.id==='cropApplyBtn'){ if(!cropper||!currentUploadUrl) return; const d=cropper.getData(true); const payload={ image_url: currentUploadUrl, x:Math.round(d.x), y:Math.round(d.y), width:Math.round(d.width), height:Math.round(d.height), out_w:400, out_h:400, ratio:selectedRatio, all:true };
    const loading=document.getElementById('cropLoading'); loading.classList.remove('hidden'); fetch('/admin/api/board/crop_thumbnail.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(r=>r.json()).then(res=>{ loading.classList.add('hidden'); if(res && res.success && (res.thumbs||res.thumb_url)){ lastThumbs = res.thumbs || {'1:1': res.thumb_url}; closeCropModal(); alert('썸네일 생성이 완료되었습니다.'); renderGeneratedThumbs(lastThumbs); } else { alert('크롭 실패: '+(res&&res.message?res.message:'알 수 없는 오류')); } }).catch(()=>{ loading.classList.add('hidden'); alert('크롭 요청 중 오류'); }); }});
  document.querySelectorAll('.ratio-btn')?.forEach(btn=>{ btn.addEventListener('click', function(){ document.querySelectorAll('.ratio-btn').forEach(b=>{b.classList.remove('bg-indigo-600','text-white'); b.classList.add('bg-gray-100','text-gray-800');}); this.classList.remove('bg-gray-100','text-gray-800'); this.classList.add('bg-indigo-600','text-white'); selectedRatio=this.getAttribute('data-ratio'); if(cropper){ if(selectedRatio==='1:1') cropper.setAspectRatio(1); else if(selectedRatio==='4:3') cropper.setAspectRatio(4/3); else if(selectedRatio==='16:9') cropper.setAspectRatio(16/9); } }); });

  function renderGeneratedThumbs(thumbMap){ const wrap=document.getElementById('generatedThumbs'); const grid=document.getElementById('generatedThumbsGrid'); if(!wrap||!grid) return; grid.innerHTML=''; ['1:1','4:3','16:9'].forEach(r=>{ const url=thumbMap[r]; if(!url) return; const col=document.createElement('div'); col.className='border rounded p-2'; col.innerHTML = `<div class="text-xs text-gray-600 mb-1">${r}</div><img src="${url}" class="w-full h-auto border rounded"><div class="mt-2 text-xs break-all">${url}</div>`; grid.appendChild(col); }); wrap.classList.remove('hidden'); }

  // Submit (update)
  $('#postForm').on('submit', function(e){
    e.preventDefault();
    const table=$('#table').val().trim(); if(!table){ alert('테이블명이 비었습니다.'); return; }
    const payload=new FormData(); payload.append('table', table); payload.append('pk','id'); payload.append('id','<?php echo (int)$__editId; ?>');
    payload.append('data', JSON.stringify({ subject: $('#wr_subject').val(), content: $('#wr_content').summernote('code'), name: $('#wr_name').val(), author: $('#wr_name').val(), status:'published', updated_at: new Date().toISOString().slice(0,19).replace('T',' ') }));
    fetch('/admin/api/board/update.php',{method:'POST',body:payload}).then(r=>r.json()).then(res=>{
      if(!(res&&res.success)){ alert((res&&res.error)||'수정 중 오류'); return; }
      // save new attachments if any
      if(attachments.length>0){ const body={ table_name:'<?php echo $__tblParam; ?>', post_id: <?php echo (int)$__editId; ?>, attachments };
        return fetch('/admin/api/board/save_attachments.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)})
          .then(r=>r.json())
          .then(att=>{
            console.log('save_attachments response:', att);
            if(!(att&&att.success)){
              alert('첨부 저장 실패: '+ (att&&att.message ? att.message : '자세한 오류는 콘솔을 확인하세요.'));
              return; // 실패 시 이동하지 않음
            }
            alert('수정되었습니다.');
            location.href='?page=board/manage&table=<?php echo urlencode($__tblParam); ?>';
          })
          .catch(err=>{ console.error('save_attachments error:', err); alert('첨부 저장 중 오류가 발생했습니다.'); });
      }
      alert('수정되었습니다.'); location.href='?page=board/manage&table=<?php echo urlencode($__tblParam); ?>';
    }).catch(()=>alert('서버 오류'));
  });
});
</script>

<!-- Crop Modal -->
<div id="cropModal" class="fixed inset-0 hidden items-center justify-center z-50">
  <div class="absolute inset-0 bg-black bg-opacity-50"></div>
  <div class="relative bg-white rounded-lg shadow-lg max-w-3xl w-full mx-4">
    <div class="flex items-center justify-between p-4 border-b">
      <h3 class="text-lg font-semibold">썸네일 자르기</h3>
      <button type="button" id="cropCloseBtn" class="text-gray-500 hover:text-gray-700">&times;</button>
    </div>
    <div class="p-4">
      <img id="cropImage" src="" alt="Crop" style="max-height:60vh; display:block; margin:0 auto;">
      <div class="mt-3 flex items-center gap-2 text-sm">
        <span class="text-gray-600">비율 선택:</span>
        <button type="button" data-ratio="1:1" class="ratio-btn bg-indigo-600 text-white px-2 py-1 rounded text-xs">1:1</button>
        <button type="button" data-ratio="4:3" class="ratio-btn bg-gray-100 hover:bg-gray-200 text-gray-800 px-2 py-1 rounded text-xs">4:3</button>
        <button type="button" data-ratio="16:9" class="ratio-btn bg-gray-100 hover:bg-gray-200 text-gray-800 px-2 py-1 rounded text-xs">16:9</button>
      </div>
      <p class="text-xs text-gray-500 mt-2">이미지 영역을 드래그/확대 후 "자르기 적용"을 누르세요.</p>
    </div>
    <div class="flex justify-end gap-2 p-4 border-t">
      <button type="button" id="useOriginalBtn" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2 rounded">원본 사용</button>
      <button type="button" id="cropApplyBtn" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded">자르기 적용</button>
    </div>
  </div>
  <div id="cropLoading" class="hidden absolute inset-0 flex items-center justify-center">
    <div class="bg-white bg-opacity-90 p-4 rounded shadow">처리 중...</div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
