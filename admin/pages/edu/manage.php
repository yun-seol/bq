<?php
$pageTitle = '교육프로그램 관리';
$pageSubtitle = '교육프로그램 목록/등록/수정/삭제 및 신청자 확인';
require_once __DIR__ . '/../../config/config.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="bg-white shadow rounded-lg p-6">
  <div class="flex justify-between items-center mb-4">
    <h2 class="text-lg font-semibold"><?php echo $pageSubtitle; ?></h2>
    <div class="flex gap-2">
      <input id="q" type="text" placeholder="검색(제목/요약)" class="border rounded px-3 py-2 text-sm">
      <button id="btnSearch" class="px-3 py-2 bg-gray-100 rounded text-sm">검색</button>
      <a href="?page=edu/post_write" class="px-3 py-2 bg-indigo-600 text-white rounded text-sm">새 프로그램</a>
    </div>
  </div>
  <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead>
        <tr class="border-b">
          <th class="text-left py-2 px-2">ID</th>
          <th class="text-left py-2 px-2">제목</th>
          <th class="text-left py-2 px-2">접수기간</th>
          <th class="text-left py-2 px-2">장소</th>
          <th class="text-left py-2 px-2">정원</th>
          <th class="text-left py-2 px-2">등록일</th>
          <th class="text-left py-2 px-2">관리</th>
        </tr>
      </thead>
      <tbody id="rows"></tbody>
    </table>
  </div>
  <div id="pager" class="mt-4 text-sm text-gray-600"></div>
</div>
<script>
function load(page=1){
  const q = document.getElementById('q').value.trim();
  const url = `/admin/api/edu/list.php?page=${page}&size=20` + (q?`&q=${encodeURIComponent(q)}`:'');
  fetch(url).then(r=>r.json()).then(res=>{
    if(!(res&&res.success)){ alert('목록 로드 실패'); return; }
    const tb=document.getElementById('rows'); tb.innerHTML='';
    res.items.forEach(it=>{
      const tr=document.createElement('tr'); tr.className='border-b';
      tr.innerHTML = `
        <td class="py-2 px-2">${it.id}</td>
        <td class="py-2 px-2"><a href="?page=edu/view&id=${it.id}" class="text-indigo-600 hover:underline">${it.title||''}</a></td>
        <td class="py-2 px-2">${(it.apply_start||'').replace('T',' ')} ~ ${(it.apply_end||'').replace('T',' ')}</td>
        <td class="py-2 px-2">${it.place||''}</td>
        <td class="py-2 px-2">${it.capacity??''}</td>
        <td class="py-2 px-2">${it.created_at||''}</td>
        <td class="py-2 px-2 flex gap-1">
          <a href="?page=edu/view&id=${it.id}" class="px-2 py-1 text-xs bg-white border rounded">보기</a>
          <a href="?page=edu/post_edit&id=${it.id}" class="px-2 py-1 text-xs bg-yellow-500 text-white rounded">수정</a>
          <button data-id="${it.id}" class="btnDel px-2 py-1 text-xs bg-red-600 text-white rounded">삭제</button>
          <a href="?page=edu/applications&program_id=${it.id}" class="px-2 py-1 text-xs bg-gray-100 rounded">신청자</a>
        </td>`;
      tb.appendChild(tr);
    });
    const pager=document.getElementById('pager');
    pager.textContent = `총 ${res.total}건 / 페이지 ${res.page}`;
    document.querySelectorAll('.btnDel').forEach(b=>{
      b.addEventListener('click', function(){
        const id=this.getAttribute('data-id'); if(!confirm('삭제하시겠습니까?')) return;
        const fd=new FormData(); fd.append('id', id);
        fetch('/admin/api/edu/delete.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{ if(d&&d.success){ alert('삭제되었습니다.'); load(page); } else { alert(d.error||'삭제 실패'); }});
      });
    });
  });
}
document.getElementById('btnSearch').addEventListener('click', ()=>load(1));
load();
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
