/**
 * 현대적인 드래그앤드롭 블록 에디터 (Admin 통합 버전)
 * 원본: /manager/assets/js/block-editor.js
 * 변경: 업로드/저장 엔드포인트를 Admin API로 교체
 */
class BlockEditor {
    constructor(containerId, options = {}) {
        this.container = document.getElementById(containerId);
        this.options = {
            placeholder: '블록을 추가하여 컨텐츠를 작성하세요...',
            blocks: ['text', 'image', 'video', 'gallery', 'table', 'button', 'divider'],
            autosave: true,
            autosaveInterval: 30000,
            ...options
        };
        this.blocks = [];
        this.selectedBlock = null;
        this.draggedBlock = null;
        this.history = [];
        this.historyIndex = -1;
        this.maxHistory = 50;
        this.init();
    }
    init() {
        this.createEditor();
        this.createBlockPalette();
        this.setupEventListeners();
        this.setupAutosave();
        this.saveToHistory();
    }
    createEditor() {
        this.container.innerHTML = `
            <div class="block-editor-header">
                <h3 class="block-editor-title">페이지 에디터</h3>
                <div class="block-editor-actions">
                    <button class="block-editor-btn" onclick="blockEditor.togglePalette()" title="요소 선택창 토글"><i class="fa fa-th"></i> 요소 선택창</button>
                    <button class="block-editor-btn" onclick="blockEditor.undo()" title="실행 취소 (Ctrl+Z)"><i class="fa fa-undo"></i> 실행취소</button>
                    <button class="block-editor-btn" onclick="blockEditor.redo()" title="다시 실행 (Ctrl+Y)"><i class="fa fa-redo"></i> 다시실행</button>
                    <button class="block-editor-btn" onclick="blockEditor.preview()" title="미리보기"><i class="fa fa-eye"></i> 미리보기</button>
                    <button class="block-editor-btn primary" onclick="blockEditor.save()" title="저장 (Ctrl+S)"><i class="fa fa-save"></i> 저장</button>
                </div>
            </div>
            <div class="block-editor-canvas empty" id="editor-canvas">
                <div class="empty-state">
                    <div class="empty-state-icon">📝</div>
                    <div class="empty-state-text">${this.options.placeholder}</div>
                    <div class="empty-state-subtext">오른쪽 팔레트에서 블록을 드래그하여 추가하세요</div>
                </div>
            </div>
        `;
        this.canvas = document.getElementById('editor-canvas');
    }
    createBlockPalette() {
        const palette = document.createElement('div');
        palette.className = 'block-palette fixed';
        palette.innerHTML = `
            <div class="block-palette-header"><h4 class="block-palette-title">블록 팔레트</h4></div>
            <div class="block-categories">${this.createBlockCategories()}</div>
        `;
        document.body.appendChild(palette);
        this.palette = palette;
        this.paletteState = 'shown';
    }
    createBlockCategories() {
        const categories = {
            '기본 요소': {
                'heading': {icon:'🔠',name:'제목'},
                'text': {icon:'📝',name:'텍스트'},
                'list': {icon:'🧾',name:'리스트'},
                'quote': {icon:'❝',name:'인용'},
                'button': {icon:'🔘',name:'버튼'},
                'divider': {icon:'➖',name:'구분선'},
                'spacer': {icon:'⬛',name:'여백'}
            },
            '미디어/임베드': {
                'image': {icon:'🖼️',name:'이미지'},
                'video': {icon:'🎥',name:'비디오'},
                'gallery': {icon:'🖼️',name:'갤러리'},
                'iframe': {icon:'🌐',name:'임베드(Iframe)'},
                'map': {icon:'🗺️',name:'지도(Embed)'}
            },
            '레이아웃': {
                'table': {icon:'📊',name:'테이블'},
                'columns': {icon:'📐',name:'2단 컬럼'},
                'accordion': {icon:'📁',name:'아코디언'},
                'tabs': {icon:'📑',name:'탭'}
            }
        };
        return Object.entries(categories).map(([cn, blocks]) => `
            <div class="block-category">
                <div class="block-category-header" onclick="this.parentNode.classList.toggle('collapsed')">${cn}<i class="fa fa-chevron-down"></i></div>
                <div class="block-category-content">
                    ${Object.entries(blocks).map(([type, b]) => `
                        <div class="block-item" draggable="true" data-block-type="${type}"><span class="block-item-icon">${b.icon}</span><span class="block-item-name">${b.name}</span></div>
                    `).join('')}
                </div>
            </div>
        `).join('');
    }
    setupEventListeners() {
        this.setupDragAndDrop();
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey || e.metaKey) {
                switch (e.key) {
                    case 'z': e.preventDefault(); this.undo(); break;
                    case 'y': e.preventDefault(); this.redo(); break;
                    case 's': e.preventDefault(); this.save(); break;
                }
            }
            if (e.key === 'Delete' && this.selectedBlock) { this.deleteBlock(this.selectedBlock); }
        });
        this.canvas.addEventListener('click', (e) => { if (e.target === this.canvas) this.deselectAllBlocks(); });
    }
    togglePalette(){
        if(!this.palette) return;
        // three-state: shown -> viewer -> hidden -> shown
        if(this.paletteState === 'shown'){
            this.palette.classList.add('viewer');
            this.palette.classList.remove('hidden');
            this.paletteState = 'viewer';
        } else if (this.paletteState === 'viewer'){
            this.palette.classList.add('hidden');
            this.palette.classList.remove('viewer');
            this.paletteState = 'hidden';
        } else {
            this.palette.classList.remove('hidden');
            this.palette.classList.remove('viewer');
            this.paletteState = 'shown';
        }
    }
    setupDragAndDrop() {
        this.palette.addEventListener('dragstart', (e) => { if (e.target.classList.contains('block-item')) { const t=e.target.dataset.blockType; e.dataTransfer.setData('text/plain', t); e.dataTransfer.effectAllowed='copy'; }});
        this.canvas.addEventListener('dragover', (e) => { e.preventDefault(); e.dataTransfer.dropEffect='copy'; this.container.classList.add('drag-over'); this.showDropZones(e); });
        this.canvas.addEventListener('dragleave', (e) => { if (!this.canvas.contains(e.relatedTarget)) { this.container.classList.remove('drag-over'); this.hideDropZones(); }});
        this.canvas.addEventListener('drop', (e) => { e.preventDefault(); this.container.classList.remove('drag-over'); const type=e.dataTransfer.getData('text/plain'); if (type){ const dz=e.target.closest('.drop-zone'); const idx=dz?parseInt(dz.dataset.index):this.blocks.length; this.addBlock(type, idx);} this.hideDropZones(); });
    }
    showDropZones(){ this.hideDropZones(); const blocks=this.canvas.querySelectorAll('.editor-block'); if (blocks.length>0){ const dz=this.createDropZone(0); blocks[0].parentNode.insertBefore(dz, blocks[0]); } blocks.forEach((b,i)=>{ const dz=this.createDropZone(i+1); b.parentNode.insertBefore(dz, b.nextSibling); }); if (blocks.length===0){ this.canvas.appendChild(this.createDropZone(0)); } }
    createDropZone(index){ const dz=document.createElement('div'); dz.className='drop-zone'; dz.dataset.index=index; dz.innerHTML='여기에 블록을 놓으세요'; dz.addEventListener('dragover',(e)=>{e.preventDefault(); dz.classList.add('active');}); dz.addEventListener('dragleave',()=>dz.classList.remove('active')); return dz; }
    hideDropZones(){ this.canvas.querySelectorAll('.drop-zone').forEach(z=>z.remove()); }
    addBlock(type, index=null){ const id='block_'+Date.now()+'_'+Math.random().toString(36).substr(2,9); const block={id, type, content:this.getDefaultContent(type), settings:{}}; if(index!==null&&index>=0&&index<=this.blocks.length){this.blocks.splice(index,0,block);}else{this.blocks.push(block);} this.renderBlocks(); this.saveToHistory(); setTimeout(()=>{ const el=document.getElementById(id); if(el) this.selectBlock(el); },100); }
    getDefaultContent(type){
        const d={
            heading:{level:2,text:'제목을 입력하세요'},
            text:'<p>여기에 텍스트를 입력하세요...</p>',
            list:{items:['항목 1','항목 2','항목 3']},
            quote:{text:'인용문',cite:''},
            image:{src:'',alt:'',caption:''},
            video:{src:'',poster:''},
            gallery:{images:[]},
            iframe:{src:'https://example.com',height:360},
            map:{embed:'<iframe src="https://maps.google.com" width="100%" height="360" style="border:0" loading="lazy"></iframe>'},
            table:{rows:3, cols:3, data:Array(3).fill().map(()=>Array(3).fill(''))},
            columns:{left:'<p>왼쪽 컬럼</p>', right:'<p>오른쪽 컬럼</p>'},
            accordion:{items:[{title:'항목 1',content:'내용 1'},{title:'항목 2',content:'내용 2'}]},
            tabs:{tabs:[{title:'탭 1',content:'내용 1'},{title:'탭 2',content:'내용 2'}]},
            button:{text:'버튼',link:'#',style:'primary'},
            divider:{style:'solid'},
            spacer:{height:24}
        };
        return d[type]||'';
    }
    renderBlocks(){ if(this.blocks.length===0){ this.canvas.innerHTML=`<div class="empty-state"><div class="empty-state-icon">📝</div><div class="empty-state-text">${this.options.placeholder}</div><div class="empty-state-subtext">오른쪽 팔레트에서 블록을 드래그하여 추가하세요</div></div>`; this.canvas.classList.add('empty'); return;} this.canvas.classList.remove('empty'); this.canvas.innerHTML=this.blocks.map(b=>this.renderBlock(b)).join(''); this.setupBlockEventListeners(); }
    renderBlock(block){ const html=this.getBlockHtml(block); return `<div class="editor-block" id="${block.id}" data-block-type="${block.type}"><div class="block-controls"><button class="block-control-btn" onclick="blockEditor.moveBlockUp('${block.id}')" title="위로 이동"><i class=\"fa fa-arrow-up\"></i></button><button class="block-control-btn" onclick="blockEditor.moveBlockDown('${block.id}')" title="아래로 이동"><i class=\"fa fa-arrow-down\"></i></button><button class="block-control-btn" onclick="blockEditor.duplicateBlock('${block.id}')" title="복제"><i class=\"fa fa-copy\"></i></button><button class="block-control-btn danger" onclick="blockEditor.deleteBlock('${block.id}')" title="삭제"><i class=\"fa fa-trash\"></i></button></div>${html}</div>`; }
    getBlockHtml(block){ switch(block.type){
        case 'heading': return `<div class="heading-block"><h${block.content.level||2} contenteditable="true" onblur="blockEditor.updateHeading('${block.id}', this.textContent)">${block.content.text||''}</h${block.content.level||2}></div>`;
        case 'text': return `<div class="text-block"><div class="text-block-content" contenteditable="true" onblur="blockEditor.updateBlockContent('${block.id}', this.innerHTML)" onkeyup="blockEditor.updateBlockContent('${block.id}', this.innerHTML)">${block.content}</div></div>`;
        case 'list': return `<div class="list-block"><ul>${(block.content.items||[]).map((it,i)=>`<li contenteditable="true" onblur="blockEditor.updateListItem('${block.id}', ${i}, this.textContent)">${it}</li>`).join('')}</ul></div>`;
        case 'quote': return `<div class="quote-block"><blockquote contenteditable="true" onblur="blockEditor.updateQuote('${block.id}', this.textContent)">${block.content.text||''}</blockquote><cite contenteditable="true" onblur="blockEditor.updateQuoteCite('${block.id}', this.textContent)">${block.content.cite||''}</cite></div>`;
        case 'image': return `<div class="image-block">${block.content.loading?`<div class=\"block-loading\"><div class=\"loading-spinner\"></div><p>이미지 업로드 중...</p></div>`:(block.content.src?`<img class=\"image-block-content\" src=\"${block.content.src}\" alt=\"${block.content.alt}\"><div class=\"image-caption\" contenteditable=\"true\" onblur=\"blockEditor.updateImageCaption('${block.id}', this.textContent)\">${block.content.caption||''}</div>`:`<div class=\"image-upload-area\" onclick=\"blockEditor.uploadImage('${block.id}')\"><div class=\"image-upload-icon\">📷</div><div class=\"image-upload-text\">클릭하여 이미지 업로드</div><input type=\"file\" accept=\"image/*\" style=\"display:none\" onchange=\"blockEditor.handleImageUpload('${block.id}', this)\"></div>`)}</div>`;
        case 'video': return `<div class="video-block">${block.content.loading?`<div class=\"block-loading\"><div class=\"loading-spinner\"></div><p>비디오 업로드 중...</p></div>`:(block.content.src?`<video class=\"video-block-content\" controls ${block.content.poster?`poster=\"${block.content.poster}\"`:''}><source src=\"${block.content.src}\" type=\"video/mp4\"></video>`:`<div class=\"video-upload-area\" onclick=\"blockEditor.uploadVideo('${block.id}')\"><div class=\"video-upload-icon\">🎥</div><div class=\"video-upload-text\">클릭하여 비디오 업로드</div><input type=\"file\" accept=\"video/*\" style=\"display:none\" onchange=\"blockEditor.handleVideoUpload('${block.id}', this)\"></div>`)}</div>`;
        case 'gallery': return `<div class="gallery-block"><div class="gallery-controls"><button class="table-control-btn" onclick="blockEditor.addGalleryImage('${block.id}')">이미지 추가</button></div><div class="gallery-grid">${(block.content.images||[]).map((img,i)=>`<div class=\"gallery-item\"><img src=\"${img.src}\" alt=\"${img.alt||''}\"><button class=\"gallery-item-remove\" onclick=\"blockEditor.removeGalleryImage('${block.id}', ${i})\"><i class=\"fa fa-times\"></i></button></div>`).join('')}</div></div>`;
        case 'iframe': return `<div class="iframe-block"><iframe src="${block.content.src||''}" width="100%" height="${block.content.height||360}" frameborder="0" loading="lazy"></iframe></div>`;
        case 'map': return `<div class="map-block">${block.content.embed||''}</div>`;
        case 'table': return `<div class="table-block"><div class="table-controls"><button class="table-control-btn" onclick="blockEditor.addTableRow('${block.id}')">행 추가</button><button class="table-control-btn" onclick="blockEditor.addTableCol('${block.id}')">열 추가</button><button class="table-control-btn" onclick="blockEditor.removeTableRow('${block.id}')">행 삭제</button><button class="table-control-btn" onclick="blockEditor.removeTableCol('${block.id}')">열 삭제</button></div><table>${block.content.data.map((row,ri)=>`<tr>${row.map((cell,ci)=>`<${ri===0?'th':'td'} contenteditable=\"true\" onblur=\"blockEditor.updateTableCell('${block.id}', ${ri}, ${ci}, this.textContent)\">${cell}</${ri===0?'th':'td'}>`).join('')}</tr>`).join('')}</table></div>`;
        case 'columns': return `<div class="columns-block"><div class="col col-left" contenteditable="true" onblur="blockEditor.updateColumns('${block.id}','left', this.innerHTML)">${block.content.left||''}</div><div class="col col-right" contenteditable="true" onblur="blockEditor.updateColumns('${block.id}','right', this.innerHTML)">${block.content.right||''}</div></div>`;
        case 'accordion': return `<div class="accordion-block">${(block.content.items||[]).map((it,i)=>`<div class=\"acc-item\"><div class=\"acc-header\" onclick=\"this.nextElementSibling.classList.toggle('open')\" contenteditable=\"true\" onblur=\"blockEditor.updateAccordion('${block.id}', ${i}, 'title', this.textContent)\">${it.title}</div><div class=\"acc-content\" contenteditable=\"true\" onblur=\"blockEditor.updateAccordion('${block.id}', ${i}, 'content', this.innerHTML)\">${it.content}</div></div>`).join('')}</div>`;
        case 'tabs': return `<div class="tabs-block"><div class="tabs-headers">${(block.content.tabs||[]).map((t,i)=>`<button class=\"tab-h\" onclick=\"this.parentNode.parentNode.querySelectorAll('.tab-c').forEach((c,ci)=>c.style.display=(ci===${i}?'block':'none'))\" contenteditable=\"true\" onblur=\"blockEditor.updateTab('${block.id}', ${i}, 'title', this.textContent)\">${t.title}</button>`).join('')}</div><div class="tabs-contents">${(block.content.tabs||[]).map((t,i)=>`<div class=\"tab-c\" style=\"display:${i===0?'block':'none'}\" contenteditable=\"true\" onblur=\"blockEditor.updateTab('${block.id}', ${i}, 'content', this.innerHTML)\">${t.content}</div>`).join('')}</div></div>`;
        case 'button': return `<div class="button-block"><a class="button-block-content ${block.content.style}" href="${block.content.link}" contenteditable="true" onblur="blockEditor.updateButtonText('${block.id}', this.textContent)">${block.content.text}</a></div>`;
        case 'divider': return `<div class="divider-block"><hr class="divider-block-content ${block.content.style}"></div>`;
        case 'spacer': return `<div class="spacer-block" style="height:${parseInt(block.content.height||24,10)}px"></div>`;
        default: return `<div class="text-block"><div class="text-block-content">알 수 없는 블록 타입: ${block.type}</div></div>`; }
    }
    setupBlockEventListeners(){ const blocks=this.canvas.querySelectorAll('.editor-block'); blocks.forEach(el=>{ el.addEventListener('click',(e)=>{e.stopPropagation(); this.selectBlock(el);}); el.draggable=true; el.addEventListener('dragstart',(e)=>{ this.draggedBlock=el; el.classList.add('dragging'); e.dataTransfer.effectAllowed='move'; }); el.addEventListener('dragend',()=>{ el.classList.remove('dragging'); this.draggedBlock=null; }); }); }
    selectBlock(el){ this.deselectAllBlocks(); el.classList.add('selected'); this.selectedBlock=el; }
    deselectAllBlocks(){ this.canvas.querySelectorAll('.editor-block.selected').forEach(b=>b.classList.remove('selected')); this.selectedBlock=null; }
    updateBlockContent(id, content){ const b=this.blocks.find(x=>x.id===id); if(b){ b.content=content; this.saveToHistory(); } }
    updateHeading(id, text){ const b=this.blocks.find(x=>x.id===id); if(b&&b.type==='heading'){ b.content.text=text; this.saveToHistory(); } }
    updateListItem(id, idx, text){ const b=this.blocks.find(x=>x.id===id); if(b&&b.type==='list'){ b.content.items[idx]=text; this.saveToHistory(); } }
    updateQuote(id, text){ const b=this.blocks.find(x=>x.id===id); if(b&&b.type==='quote'){ b.content.text=text; this.saveToHistory(); } }
    updateQuoteCite(id, text){ const b=this.blocks.find(x=>x.id===id); if(b&&b.type==='quote'){ b.content.cite=text; this.saveToHistory(); } }
    updateImageCaption(id, caption){ const b=this.blocks.find(x=>x.id===id); if(b&&b.type==='image'){ b.content.caption=caption; this.saveToHistory(); } }
    updateButtonText(id, text){ const b=this.blocks.find(x=>x.id===id); if(b&&b.type==='button'){ b.content.text=text; this.saveToHistory(); } }
    updateTableCell(id, ri, ci, val){ const b=this.blocks.find(x=>x.id===id); if(b&&b.type==='table'){ b.content.data[ri][ci]=val; this.saveToHistory(); } }
    updateColumns(id, side, html){ const b=this.blocks.find(x=>x.id===id); if(b&&b.type==='columns'){ b.content[side]=html; this.saveToHistory(); } }
    updateAccordion(id, idx, key, val){ const b=this.blocks.find(x=>x.id===id); if(b&&b.type==='accordion'){ b.content.items[idx][key]=val; this.saveToHistory(); } }
    updateTab(id, idx, key, val){ const b=this.blocks.find(x=>x.id===id); if(b&&b.type==='tabs'){ b.content.tabs[idx][key]=val; this.saveToHistory(); } }
    moveBlockUp(id){ const i=this.blocks.findIndex(b=>b.id===id); if(i>0){ [this.blocks[i-1],this.blocks[i]]=[this.blocks[i],this.blocks[i-1]]; this.renderBlocks(); this.saveToHistory(); } }
    moveBlockDown(id){ const i=this.blocks.findIndex(b=>b.id===id); if(i<this.blocks.length-1){ [this.blocks[i],this.blocks[i+1]]=[this.blocks[i+1],this.blocks[i]]; this.renderBlocks(); this.saveToHistory(); } }
    duplicateBlock(id){ const b=this.blocks.find(x=>x.id===id); if(b){ const nb={...JSON.parse(JSON.stringify(b)), id:'block_'+Date.now()+'_'+Math.random().toString(36).substr(2,9)}; const i=this.blocks.findIndex(x=>x.id===id); this.blocks.splice(i+1,0,nb); this.renderBlocks(); this.saveToHistory(); } }
    deleteBlock(id){ if(typeof id==='object'){ id=id.id; } const i=this.blocks.findIndex(x=>x.id===id); if(i!==-1){ this.blocks.splice(i,1); this.renderBlocks(); this.saveToHistory(); } }
    // 업로드
    uploadImage(id){ const el=document.getElementById(id); const input=el.querySelector('input[type="file"]'); input.click(); }
    handleImageUpload(id,input){ const file=input.files[0]; if(file){ if(file.size>10*1024*1024){ this.showNotification('파일 크기가 10MB를 초과합니다.','error'); return;} const allowed=['image/jpeg','image/png','image/gif','image/webp']; if(!allowed.includes(file.type)){ this.showNotification('지원되지 않는 이미지 형식입니다.','error'); return;} const b=this.blocks.find(x=>x.id===id); if(b){ b.content={src:'',alt:file.name,caption:'',loading:true}; this.renderBlocks(); } const fd=new FormData(); fd.append('file',file); fetch('/admin/api/cms/upload_handler.php',{method:'POST',body:fd}).then(r=>r.json()).then(data=>{ if(data.success){ const blk=this.blocks.find(x=>x.id===id); if(blk){ blk.content={src:data.file.url,alt:data.file.original_name,caption:'',fileId:data.file.id,width:data.file.width,height:data.file.height,loading:false}; this.renderBlocks(); this.saveToHistory(); this.showNotification('이미지 업로드 완료','success'); } } else { this.showNotification('업로드 실패: '+data.error,'error'); const blk=this.blocks.find(x=>x.id===id); if(blk){ blk.content={src:'',alt:'',caption:''}; this.renderBlocks(); } } }).catch(err=>{ console.error(err); this.showNotification('업로드 중 오류가 발생했습니다.','error'); const blk=this.blocks.find(x=>x.id===id); if(blk){ blk.content={src:'',alt:'',caption:''}; this.renderBlocks(); } }); } }
    uploadVideo(id){ const el=document.getElementById(id); const input=el.querySelector('input[type="file"]'); input.click(); }
    handleVideoUpload(id,input){ const file=input.files[0]; if(file){ if(file.size>50*1024*1024){ this.showNotification('비디오 파일 크기가 50MB를 초과합니다.','error'); return;} const allowed=['video/mp4','video/webm','video/ogg']; if(!allowed.includes(file.type)){ this.showNotification('지원되지 않는 비디오 형식입니다.','error'); return;} const b=this.blocks.find(x=>x.id===id); if(b){ b.content={src:'',poster:'',loading:true}; this.renderBlocks(); } const fd=new FormData(); fd.append('file',file); fetch('/admin/api/cms/upload_handler.php',{method:'POST',body:fd}).then(r=>r.json()).then(data=>{ if(data.success){ const blk=this.blocks.find(x=>x.id===id); if(blk){ blk.content={src:data.file.url, poster:'', fileId:data.file.id, width:data.file.width, height:data.file.height, duration:data.file.duration, loading:false}; this.renderBlocks(); this.saveToHistory(); this.showNotification('비디오 업로드 완료','success'); } } else { this.showNotification('업로드 실패: '+data.error,'error'); const blk=this.blocks.find(x=>x.id===id); if(blk){ blk.content={src:'',poster:''}; this.renderBlocks(); } } }).catch(err=>{ console.error(err); this.showNotification('업로드 중 오류가 발생했습니다.','error'); const blk=this.blocks.find(x=>x.id===id); if(blk){ blk.content={src:'',poster:''}; this.renderBlocks(); } }); } }
    addGalleryImage(id){ const input=document.createElement('input'); input.type='file'; input.accept='image/*'; input.multiple=true; input.onchange=(e)=>{ const files=Array.from(e.target.files); const blk=this.blocks.find(b=>b.id===id); if(blk&&blk.type==='gallery'){ const allowed=['image/jpeg','image/png','image/gif','image/webp']; const max=10*1024*1024; const valid=files.filter(f=>{ if(f.size>max){ this.showNotification(`${f.name}: 파일 크기가 10MB를 초과합니다.`,'error'); return false;} if(!allowed.includes(f.type)){ this.showNotification(`${f.name}: 지원되지 않는 이미지 형식입니다.`,'error'); return false;} return true;}); if(valid.length===0) return; this.showNotification(`${valid.length}개 이미지 업로드 중...`,'info'); let uploaded=0; const total=valid.length; valid.forEach(file=>{ const fd=new FormData(); fd.append('file',file); fetch('/admin/api/cms/upload_handler.php',{method:'POST',body:fd}).then(r=>r.json()).then(data=>{ if(data.success){ blk.content.images.push({src:data.file.url,alt:data.file.original_name,fileId:data.file.id,width:data.file.width,height:data.file.height}); } else { this.showNotification(`${file.name} 업로드 실패: ${data.error}`,'error'); } uploaded++; if(uploaded===total){ this.renderBlocks(); this.saveToHistory(); this.showNotification(`${uploaded}개 이미지 업로드 완료`,'success'); } }).catch(err=>{ console.error(err); this.showNotification(`${file.name} 업로드 중 오류가 발생했습니다.`,'error'); uploaded++; if(uploaded===total){ this.renderBlocks(); this.saveToHistory(); } }); }); } }; input.click(); }
    // 히스토리
    saveToHistory(){ this.history=this.history.slice(0,this.historyIndex+1); this.history.push(JSON.parse(JSON.stringify(this.blocks))); if(this.history.length>this.maxHistory){ this.history.shift(); } else { this.historyIndex++; } }
    undo(){ if(this.historyIndex>0){ this.historyIndex--; this.blocks=JSON.parse(JSON.stringify(this.history[this.historyIndex])); this.renderBlocks(); } }
    redo(){ if(this.historyIndex<this.history.length-1){ this.historyIndex++; this.blocks=JSON.parse(JSON.stringify(this.history[this.historyIndex])); this.renderBlocks(); } }
    // 미리보기
    preview(){ this.container.classList.toggle('preview-mode'); const btn=document.querySelector('.block-editor-btn[onclick="blockEditor.preview()"]'); if(this.container.classList.contains('preview-mode')){ btn.innerHTML = '<i class="fa fa-edit"></i> 편집모드'; } else { btn.innerHTML = '<i class="fa fa-eye"></i> 미리보기'; } }
    // 저장
    collectCodeMeta(){
        const meta = {};
        const getVal = (id)=>{ const el=document.getElementById(id); return el?el.value:''; };
        meta.html = getVal('code_html');
        meta.js = getVal('code_js');
        meta.css = getVal('code_css');
        meta.shared_js = getVal('code_shared_js');
        meta.shared_css = getVal('code_shared_css');
        return meta;
    }
    save(){
        const payload={ blocks:this.blocks, html:this.generateHTML(), meta:this.collectCodeMeta() };
        const fd=new FormData();
        fd.append('content', JSON.stringify({blocks:payload.blocks, meta:payload.meta}));
        fd.append('html', payload.html);
        const pageCode=document.querySelector('input[name="page_code"]');
        const pageSite=document.querySelector('input[name="page_site"]');
        if(pageCode) fd.append('page_code', pageCode.value);
        if(pageSite) fd.append('page_site', pageSite.value);
        fetch('/admin/api/cms/save_content.php', { method:'POST', body: fd })
            .then(r=>r.json()).then(data=>{
                if(data.success){ this.showNotification('컨텐츠가 성공적으로 저장되었습니다.','success'); }
                else { this.showNotification('저장 중 오류: '+(data.error||'알 수 없는 오류'),'error'); }
            }).catch(err=>{ console.error('Save error:', err); this.showNotification('저장 중 오류가 발생했습니다.','error'); });
    }
    // HTML 생성
    generateHTML(){ return this.blocks.map(b=>{ const inner=this.getBlockHtml(b); return `<div class="block-${b.type}" data-block-id="${b.id}">${inner}</div>`; }).join('\n'); }
    loadContent(content){
        if(typeof content==='string'){ try { content=JSON.parse(content); } catch(e){ console.error('Failed to parse content:', e); return; } }
        // Backward compatibility: array means blocks only
        if(Array.isArray(content)){
            this.blocks=content;
        } else if (content && typeof content==='object'){
            this.blocks = Array.isArray(content.blocks) ? content.blocks : [];
            // populate code meta if present
            if (content.meta) {
                const setVal=(id,val)=>{ const el=document.getElementById(id); if(el) el.value = val||''; };
                setVal('code_html', content.meta.html||'');
                setVal('code_js', content.meta.js||'');
                setVal('code_css', content.meta.css||'');
                setVal('code_shared_js', content.meta.shared_js||'');
                setVal('code_shared_css', content.meta.shared_css||'');
            }
        }
        this.renderBlocks(); this.saveToHistory();
    }
    setupAutosave(){ if(this.options.autosave){ setInterval(()=>{ this.save(); }, this.options.autosaveInterval); } }
    showNotification(message, type='info'){ const n=document.createElement('div'); n.className=`notification notification-${type}`; n.style.cssText = `position:fixed; top:20px; right:20px; padding:15px 20px; background:${type==='success'?'#28a745':type==='error'?'#dc3545':'#007bff'}; color:white; border-radius:6px; box-shadow:0 4px 12px rgba(0,0,0,0.15); z-index:10000; animation:slideInRight 0.3s ease;`; n.textContent=message; document.body.appendChild(n); setTimeout(()=>{ n.style.animation='slideOutRight 0.3s ease'; setTimeout(()=>{ if(n.parentNode) n.parentNode.removeChild(n); },300); },3000); }
    destroy(){ if(this.palette&&this.palette.parentNode){ this.palette.parentNode.removeChild(this.palette); } document.removeEventListener('keydown', this.keyboardHandler); }
}

if (typeof window.blockEditor !== 'undefined' && window.blockEditor && typeof window.blockEditor.destroy === 'function') {
    window.blockEditor.destroy();
}

const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    @keyframes slideOutRight { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
`;
document.head.appendChild(style);
