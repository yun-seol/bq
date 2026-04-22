// Notice page JavaScript

class NoticeManager {
    constructor() {
        this.notices = [];
        this.filteredNotices = [];
        this.currentPage = 1;
        this.itemsPerPage = 10;
        this.currentFilter = 'all';
        this.searchQuery = '';
        this.sortBy = 'date';
        this.sortOrder = 'desc';
        
        this.init();
    }
    
    init() {
        this.loadNotices();
        this.setupEventListeners();
        this.setupAdvancedSearch();
        this.addNoticeStyles();
    }
    
    // Simulate loading notices from API
    loadNotices() {
        // In real application, this would be an API call
        this.notices = this.generateSampleNotices();
        this.filteredNotices = [...this.notices];
        this.renderNotices();
        this.renderPagination();
    }
    
    generateSampleNotices() {
        const types = ['공지', '이벤트', '보도자료', '채용'];
        const priorities = ['일반', '중요', '긴급'];
        const notices = [];
        
        for (let i = 1; i <= 47; i++) {
            const date = new Date();
            date.setDate(date.getDate() - Math.floor(Math.random() * 365));
            
            notices.push({
                id: i,
                type: types[Math.floor(Math.random() * types.length)],
                priority: priorities[Math.floor(Math.random() * priorities.length)],
                title: `공지사항 제목 ${i} - ${this.getRandomTitle()}`,
                content: `공지사항 내용 ${i}`,
                author: '관리자',
                date: date,
                views: Math.floor(Math.random() * 1000) + 10,
                hasAttachment: Math.random() > 0.7,
                isNew: Math.random() > 0.8,
                isPinned: i <= 3 && Math.random() > 0.5
            });
        }
        
        return notices.sort((a, b) => {
            if (a.isPinned && !b.isPinned) return -1;
            if (!a.isPinned && b.isPinned) return 1;
            return b.date - a.date;
        });
    }
    
    getRandomTitle() {
        const titles = [
            '식물원 운영시간 변경 안내',
            '봄맞이 특별 전시회 개최',
            '온실 보수공사 일정 안내',
            '신규 프로그램 참가자 모집',
            '주차장 이용 안내',
            '코로나19 방역수칙 안내',
            '가을 단풍축제 개최',
            '시설 이용 요금 변경',
            '야간 개방 일정',
            '체험 프로그램 추가 개설'
        ];
        return titles[Math.floor(Math.random() * titles.length)];
    }
    
    setupEventListeners() {
        // Tab functionality
        const tabItems = document.querySelectorAll('.tab-item');
        tabItems.forEach(tab => {
            tab.addEventListener('click', (e) => {
                e.preventDefault();
                this.handleTabClick(tab);
            });
        });
        
        // Search form
        const searchForm = document.querySelector('.search-form');
        if (searchForm) {
            searchForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleSearch();
            });
        }
        
        // Sort options
        this.setupSortOptions();
        
        // Items per page selector
        this.setupItemsPerPageSelector();
    }
    
    setupAdvancedSearch() {
        // Create advanced search toggle
        const searchContainer = document.querySelector('.search-container') || 
                               document.querySelector('.notice-header');
        
        if (searchContainer) {
            const advancedToggle = document.createElement('button');
            advancedToggle.className = 'btn-advanced-search';
            advancedToggle.innerHTML = '🔍 고급 검색';
            advancedToggle.type = 'button';
            
            const advancedPanel = this.createAdvancedSearchPanel();
            searchContainer.appendChild(advancedToggle);
            searchContainer.appendChild(advancedPanel);
            
            advancedToggle.addEventListener('click', () => {
                const isVisible = advancedPanel.style.display !== 'none';
                advancedPanel.style.display = isVisible ? 'none' : 'block';
                advancedToggle.textContent = isVisible ? '🔍 고급 검색' : '✕ 검색 닫기';
            });
        }
    }
    
    createAdvancedSearchPanel() {
        const panel = document.createElement('div');
        panel.className = 'advanced-search-panel';
        panel.style.display = 'none';
        panel.innerHTML = `
            <div class="advanced-search-content">
                <div class="search-filters">
                    <div class="filter-group">
                        <label>기간 검색</label>
                        <div class="date-range">
                            <input type="date" id="date-from" name="date_from">
                            <span>~</span>
                            <input type="date" id="date-to" name="date_to">
                        </div>
                    </div>
                    <div class="filter-group">
                        <label>공지 유형</label>
                        <div class="checkbox-group">
                            <label><input type="checkbox" value="공지" checked> 공지</label>
                            <label><input type="checkbox" value="이벤트" checked> 이벤트</label>
                            <label><input type="checkbox" value="보도자료" checked> 보도자료</label>
                            <label><input type="checkbox" value="채용" checked> 채용</label>
                        </div>
                    </div>
                    <div class="filter-group">
                        <label>우선순위</label>
                        <div class="checkbox-group">
                            <label><input type="checkbox" value="긴급" checked> 긴급</label>
                            <label><input type="checkbox" value="중요" checked> 중요</label>
                            <label><input type="checkbox" value="일반" checked> 일반</label>
                        </div>
                    </div>
                    <div class="filter-group">
                        <label>기타 옵션</label>
                        <div class="checkbox-group">
                            <label><input type="checkbox" id="has-attachment"> 첨부파일 있음</label>
                            <label><input type="checkbox" id="is-new"> 새 글만</label>
                            <label><input type="checkbox" id="is-pinned"> 고정글만</label>
                        </div>
                    </div>
                </div>
                <div class="search-actions">
                    <button type="button" class="btn btn-secondary btn-reset-filters">초기화</button>
                    <button type="button" class="btn btn-primary btn-apply-filters">적용</button>
                </div>
            </div>
        `;
        
        // Attach events
        panel.querySelector('.btn-apply-filters').addEventListener('click', () => {
            this.applyAdvancedFilters();
        });
        
        panel.querySelector('.btn-reset-filters').addEventListener('click', () => {
            this.resetAdvancedFilters();
        });
        
        return panel;
    }
    
    setupSortOptions() {
        const sortContainer = document.createElement('div');
        sortContainer.className = 'sort-options';
        sortContainer.innerHTML = `
            <label for="sort-select">정렬:</label>
            <select id="sort-select">
                <option value="date-desc">최신순</option>
                <option value="date-asc">오래된순</option>
                <option value="title-asc">제목순 (가-하)</option>
                <option value="title-desc">제목순 (하-가)</option>
                <option value="views-desc">조회순</option>
                <option value="views-asc">조회 적은순</option>
            </select>
        `;
        
        const noticeHeader = document.querySelector('.notice-header') || 
                            document.querySelector('.search-container');
        if (noticeHeader) {
            noticeHeader.appendChild(sortContainer);
            
            sortContainer.querySelector('#sort-select').addEventListener('change', (e) => {
                const [sortBy, sortOrder] = e.target.value.split('-');
                this.sortBy = sortBy;
                this.sortOrder = sortOrder;
                this.sortAndRender();
            });
        }
    }
    
    setupItemsPerPageSelector() {
        const itemsSelector = document.createElement('div');
        itemsSelector.className = 'items-per-page';
        itemsSelector.innerHTML = `
            <label for="items-select">페이지당 항목:</label>
            <select id="items-select">
                <option value="5">5개</option>
                <option value="10" selected>10개</option>
                <option value="20">20개</option>
                <option value="50">50개</option>
            </select>
        `;
        
        const sortOptions = document.querySelector('.sort-options');
        if (sortOptions) {
            sortOptions.appendChild(itemsSelector);
            
            itemsSelector.querySelector('#items-select').addEventListener('change', (e) => {
                this.itemsPerPage = parseInt(e.target.value);
                this.currentPage = 1;
                this.renderNotices();
                this.renderPagination();
            });
        }
    }
    
    handleTabClick(tab) {
        // Update active tab
        document.querySelectorAll('.tab-item').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        
        // Update filter
        this.currentFilter = tab.dataset.tab || 'all';
        this.currentPage = 1;
        this.filterAndRender();
        
        // Update URL
        this.updateURL();
    }
    
    handleSearch() {
        const searchType = document.querySelector('select[name="search_type"]')?.value || 'title';
        const keyword = document.querySelector('input[name="keyword"]')?.value.trim() || '';
        
        if (!keyword) {
            utils.showToast('검색어를 입력해주세요.', 'error');
            return;
        }
        
        this.searchQuery = keyword;
        this.currentPage = 1;
        this.filterAndRender();
        this.showSearchResults();
    }
    
    applyAdvancedFilters() {
        const panel = document.querySelector('.advanced-search-panel');
        const dateFrom = panel.querySelector('#date-from').value;
        const dateTo = panel.querySelector('#date-to').value;
        
        const types = Array.from(panel.querySelectorAll('.checkbox-group input[value]:checked'))
                          .filter(cb => ['공지', '이벤트', '보도자료', '채용'].includes(cb.value))
                          .map(cb => cb.value);
        
        const priorities = Array.from(panel.querySelectorAll('.checkbox-group input[value]:checked'))
                              .filter(cb => ['긴급', '중요', '일반'].includes(cb.value))
                              .map(cb => cb.value);
        
        const hasAttachment = panel.querySelector('#has-attachment').checked;
        const isNew = panel.querySelector('#is-new').checked;
        const isPinned = panel.querySelector('#is-pinned').checked;
        
        // Apply filters
        this.filteredNotices = this.notices.filter(notice => {
            // Date filter
            if (dateFrom && notice.date < new Date(dateFrom)) return false;
            if (dateTo && notice.date > new Date(dateTo)) return false;
            
            // Type filter
            if (types.length > 0 && !types.includes(notice.type)) return false;
            
            // Priority filter
            if (priorities.length > 0 && !priorities.includes(notice.priority)) return false;
            
            // Other filters
            if (hasAttachment && !notice.hasAttachment) return false;
            if (isNew && !notice.isNew) return false;
            if (isPinned && !notice.isPinned) return false;
            
            return true;
        });
        
        this.currentPage = 1;
        this.renderNotices();
        this.renderPagination();
        
        // Hide advanced panel
        panel.style.display = 'none';
        document.querySelector('.btn-advanced-search').textContent = '🔍 고급 검색';
        
        utils.showToast(`${this.filteredNotices.length}건의 결과를 찾았습니다.`, 'success');
    }
    
    resetAdvancedFilters() {
        const panel = document.querySelector('.advanced-search-panel');
        panel.querySelector('#date-from').value = '';
        panel.querySelector('#date-to').value = '';
        panel.querySelectorAll('input[type="checkbox"]').forEach(cb => {
            cb.checked = ['공지', '이벤트', '보도자료', '채용', '긴급', '중요', '일반'].includes(cb.value);
        });
        
        this.filteredNotices = [...this.notices];
        this.currentPage = 1;
        this.renderNotices();
        this.renderPagination();
    }
    
    filterAndRender() {
        let filtered = [...this.notices];
        
        // Tab filter
        if (this.currentFilter !== 'all') {
            filtered = filtered.filter(notice => notice.type === this.currentFilter);
        }
        
        // Search filter
        if (this.searchQuery) {
            const query = this.searchQuery.toLowerCase();
            filtered = filtered.filter(notice => 
                notice.title.toLowerCase().includes(query) ||
                notice.content.toLowerCase().includes(query) ||
                notice.author.toLowerCase().includes(query)
            );
        }
        
        this.filteredNotices = filtered;
        this.renderNotices();
        this.renderPagination();
    }
    
    sortAndRender() {
        this.filteredNotices.sort((a, b) => {
            let comparison = 0;
            
            switch (this.sortBy) {
                case 'date':
                    comparison = a.date - b.date;
                    break;
                case 'title':
                    comparison = a.title.localeCompare(b.title, 'ko');
                    break;
                case 'views':
                    comparison = a.views - b.views;
                    break;
            }
            
            return this.sortOrder === 'desc' ? -comparison : comparison;
        });
        
        this.renderNotices();
        this.renderPagination();
    }
    
    renderNotices() {
        const startIndex = (this.currentPage - 1) * this.itemsPerPage;
        const endIndex = startIndex + this.itemsPerPage;
        const pageNotices = this.filteredNotices.slice(startIndex, endIndex);
        
        const noticeList = document.querySelector('.notice-list');
        if (!noticeList) return;
        
        noticeList.innerHTML = pageNotices.map(notice => this.createNoticeHTML(notice)).join('');
        
        // Add event listeners
        noticeList.querySelectorAll('.notice-item').forEach((item, index) => {
            item.addEventListener('click', (e) => {
                if (!e.target.classList.contains('notice-badge')) {
                    this.handleNoticeClick(pageNotices[index]);
                }
            });
            
            // Hover effects
            item.addEventListener('mouseenter', () => {
                item.style.backgroundColor = 'var(--bg-light)';
            });
            
            item.addEventListener('mouseleave', () => {
                item.style.backgroundColor = 'white';
            });
        });
        
        // Update results info
        this.updateResultsInfo();
    }
    
    createNoticeHTML(notice) {
        const priorityClass = notice.priority === '긴급' ? 'urgent' : 
                            notice.priority === '중요' ? 'important' : 'normal';
        
        return `
            <div class="notice-item" data-id="${notice.id}">
                <div class="notice-badges">
                    ${notice.isPinned ? '<span class="notice-badge pinned">고정</span>' : ''}
                    ${notice.isNew ? '<span class="notice-badge new">NEW</span>' : ''}
                    <span class="notice-badge priority ${priorityClass}">${notice.priority}</span>
                    <span class="notice-badge type">${notice.type}</span>
                </div>
                <div class="notice-title">
                    ${notice.title}
                    ${notice.hasAttachment ? '<span class="attachment-icon">📎</span>' : ''}
                </div>
                <div class="notice-meta">
                    <span class="notice-author">${notice.author}</span>
                    <span class="notice-date">${this.formatDate(notice.date)}</span>
                    <span class="notice-views">조회 ${notice.views.toLocaleString()}</span>
                </div>
            </div>
        `;
    }
    
    renderPagination() {
        const totalPages = Math.ceil(this.filteredNotices.length / this.itemsPerPage);
        let paginationContainer = document.querySelector('.pagination-container');
        
        if (!paginationContainer) {
            paginationContainer = document.createElement('div');
            paginationContainer.className = 'pagination-container';
            
            const noticeSection = document.querySelector('.notice-section') || 
                                 document.querySelector('.notice-list').parentNode;
            noticeSection.appendChild(paginationContainer);
        }
        
        if (totalPages <= 1) {
            paginationContainer.innerHTML = '';
            return;
        }
        
        const pagination = this.generatePaginationHTML(totalPages);
        paginationContainer.innerHTML = pagination;
        
        // Add event listeners
        paginationContainer.querySelectorAll('.page-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = parseInt(link.dataset.page);
                if (page && page !== this.currentPage) {
                    this.currentPage = page;
                    this.renderNotices();
                    this.renderPagination();
                    this.scrollToTop();
                }
            });
        });
    }
    
    generatePaginationHTML(totalPages) {
        const maxVisible = 5;
        let startPage = Math.max(1, this.currentPage - Math.floor(maxVisible / 2));
        let endPage = Math.min(totalPages, startPage + maxVisible - 1);
        
        if (endPage - startPage + 1 < maxVisible) {
            startPage = Math.max(1, endPage - maxVisible + 1);
        }
        
        let html = '<div class="pagination">';
        
        // Previous button
        if (this.currentPage > 1) {
            html += `<a href="#" class="page-link" data-page="${this.currentPage - 1}">‹</a>`;
        }
        
        // First page
        if (startPage > 1) {
            html += `<a href="#" class="page-link" data-page="1">1</a>`;
            if (startPage > 2) {
                html += '<span class="pagination-dots">...</span>';
            }
        }
        
        // Page numbers
        for (let i = startPage; i <= endPage; i++) {
            const activeClass = i === this.currentPage ? 'active' : '';
            html += `<a href="#" class="page-link ${activeClass}" data-page="${i}">${i}</a>`;
        }
        
        // Last page
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                html += '<span class="pagination-dots">...</span>';
            }
            html += `<a href="#" class="page-link" data-page="${totalPages}">${totalPages}</a>`;
        }
        
        // Next button
        if (this.currentPage < totalPages) {
            html += `<a href="#" class="page-link" data-page="${this.currentPage + 1}">›</a>`;
        }
        
        html += '</div>';
        return html;
    }
    
    handleNoticeClick(notice) {
        // Increment view count
        notice.views++;
        
        // In a real application, this would navigate to detail page
        console.log('Notice clicked:', notice);
        utils.showToast(`"${notice.title}" 상세 페이지로 이동합니다.`, 'info');
        
        // Update the display
        this.renderNotices();
    }
    
    showSearchResults() {
        const existingResult = document.querySelector('.search-results');
        if (existingResult) {
            existingResult.remove();
        }
        
        const resultsDiv = document.createElement('div');
        resultsDiv.className = 'search-results';
        resultsDiv.innerHTML = `
            <div class="search-result-info">
                <p><strong>'${this.searchQuery}'</strong> 검색 결과: 총 <strong>${this.filteredNotices.length}건</strong>을 찾았습니다.</p>
                <button class="btn btn-secondary btn-clear-search">검색 결과 지우기</button>
            </div>
        `;
        
        const noticeList = document.querySelector('.notice-list');
        noticeList.parentNode.insertBefore(resultsDiv, noticeList);
        
        // Add clear search event
        resultsDiv.querySelector('.btn-clear-search').addEventListener('click', () => {
            this.clearSearch();
        });
    }
    
    clearSearch() {
        this.searchQuery = '';
        document.querySelector('input[name="keyword"]').value = '';
        document.querySelector('.search-results')?.remove();
        this.filterAndRender();
    }
    
    updateResultsInfo() {
        let resultsInfo = document.querySelector('.results-info');
        if (!resultsInfo) {
            resultsInfo = document.createElement('div');
            resultsInfo.className = 'results-info';
            
            const noticeList = document.querySelector('.notice-list');
            noticeList.parentNode.insertBefore(resultsInfo, noticeList);
        }
        
        const startIndex = (this.currentPage - 1) * this.itemsPerPage + 1;
        const endIndex = Math.min(this.currentPage * this.itemsPerPage, this.filteredNotices.length);
        
        resultsInfo.textContent = `전체 ${this.filteredNotices.length}건 중 ${startIndex}-${endIndex}건 표시`;
    }
    
    updateURL() {
        if (history.pushState) {
            const params = new URLSearchParams();
            if (this.currentFilter !== 'all') {
                params.set('tab', this.currentFilter);
            }
            if (this.currentPage > 1) {
                params.set('page', this.currentPage);
            }
            if (this.searchQuery) {
                params.set('q', this.searchQuery);
            }
            
            const newUrl = params.toString() ? 
                `${window.location.pathname}?${params.toString()}` : 
                window.location.pathname;
            history.pushState(null, null, newUrl);
        }
    }
    
    formatDate(date) {
        return date.toLocaleDateString('ko-KR', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
    
    scrollToTop() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    
    addNoticeStyles() {
        const existingStyle = document.getElementById('notice-styles');
        if (existingStyle) return;
        
        const style = document.createElement('style');
        style.id = 'notice-styles';
        style.textContent = `
            /* Advanced search styles */
            .btn-advanced-search {
                background: none;
                border: 1px solid var(--primary-color);
                color: var(--primary-color);
                padding: 8px 16px;
                border-radius: 4px;
                cursor: pointer;
                font-size: 14px;
                margin: 10px 0;
                transition: all 0.3s ease;
            }
            
            .btn-advanced-search:hover {
                background: var(--primary-color);
                color: white;
            }
            
            .advanced-search-panel {
                border: 1px solid var(--border-color);
                border-radius: 8px;
                margin: 10px 0;
                background: white;
            }
            
            .advanced-search-content {
                padding: 20px;
            }
            
            .search-filters {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
                margin-bottom: 20px;
            }
            
            .filter-group label {
                display: block;
                font-weight: 500;
                margin-bottom: 8px;
                color: var(--text-color);
            }
            
            .date-range {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .date-range input {
                flex: 1;
                padding: 6px 8px;
                border: 1px solid var(--border-color);
                border-radius: 4px;
            }
            
            .checkbox-group {
                display: flex;
                flex-direction: column;
                gap: 6px;
            }
            
            .checkbox-group label {
                font-weight: normal;
                margin-bottom: 0;
                display: flex;
                align-items: center;
                gap: 6px;
                cursor: pointer;
            }
            
            .checkbox-group input[type="checkbox"] {
                margin: 0;
                accent-color: var(--primary-color);
            }
            
            .search-actions {
                display: flex;
                gap: 12px;
                justify-content: flex-end;
                padding-top: 20px;
                border-top: 1px solid var(--border-color);
            }
            
            /* Sort and pagination styles */
            .sort-options {
                display: flex;
                align-items: center;
                gap: 16px;
                margin: 16px 0;
                font-size: 14px;
                flex-wrap: wrap;
            }
            
            .sort-options select {
                padding: 4px 8px;
                border: 1px solid var(--border-color);
                border-radius: 4px;
            }
            
            .items-per-page {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-left: auto;
            }
            
            .items-per-page select {
                padding: 4px 8px;
                border: 1px solid var(--border-color);
                border-radius: 4px;
            }
            
            /* Notice item styles */
            .notice-item {
                display: grid;
                grid-template-columns: auto 1fr auto;
                gap: 16px;
                padding: 16px;
                border: 1px solid var(--border-color);
                border-radius: 6px;
                margin-bottom: 8px;
                cursor: pointer;
                transition: all 0.3s ease;
                background: white;
            }
            
            .notice-item:hover {
                transform: translateY(-1px);
                box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            }
            
            .notice-badges {
                display: flex;
                flex-direction: column;
                gap: 4px;
                align-items: flex-start;
            }
            
            .notice-badge {
                padding: 2px 8px;
                border-radius: 12px;
                font-size: 12px;
                font-weight: 500;
                white-space: nowrap;
            }
            
            .notice-badge.pinned {
                background: var(--primary-color);
                color: white;
            }
            
            .notice-badge.new {
                background: #ff4757;
                color: white;
            }
            
            .notice-badge.priority.urgent {
                background: #ff3742;
                color: white;
            }
            
            .notice-badge.priority.important {
                background: #ff6b35;
                color: white;
            }
            
            .notice-badge.priority.normal {
                background: var(--bg-light);
                color: var(--text-color);
            }
            
            .notice-badge.type {
                background: var(--success-color);
                color: white;
            }
            
            .notice-title {
                font-size: 16px;
                font-weight: 500;
                color: var(--text-color);
                line-height: 1.4;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .attachment-icon {
                color: var(--primary-color);
                font-size: 14px;
            }
            
            .notice-meta {
                display: flex;
                flex-direction: column;
                gap: 4px;
                font-size: 14px;
                color: var(--text-light);
                text-align: right;
            }
            
            .notice-author {
                font-weight: 500;
            }
            
            /* Search results styles */
            .search-results {
                background: var(--bg-light);
                padding: 16px;
                border-radius: 6px;
                margin-bottom: 20px;
                border-left: 4px solid var(--primary-color);
            }
            
            .search-result-info {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 16px;
            }
            
            .search-result-info p {
                margin: 0;
            }
            
            .results-info {
                color: var(--text-light);
                font-size: 14px;
                margin-bottom: 12px;
                text-align: right;
            }
            
            /* Pagination styles */
            .pagination-container {
                display: flex;
                justify-content: center;
                margin: 40px 0;
            }
            
            .pagination {
                display: flex;
                gap: 4px;
                align-items: center;
            }
            
            .page-link {
                display: flex;
                align-items: center;
                justify-content: center;
                min-width: 40px;
                height: 40px;
                padding: 8px 12px;
                border: 1px solid var(--border-color);
                background: white;
                color: var(--text-color);
                text-decoration: none;
                border-radius: 4px;
                transition: all 0.3s ease;
            }
            
            .page-link:hover {
                background: var(--bg-light);
                border-color: var(--primary-color);
            }
            
            .page-link.active {
                background: var(--primary-color);
                color: white;
                border-color: var(--primary-color);
            }
            
            .pagination-dots {
                padding: 8px 4px;
                color: var(--text-light);
            }
            
            /* Responsive styles */
            @media (max-width: 768px) {
                .search-filters {
                    grid-template-columns: 1fr;
                    gap: 16px;
                }
                
                .search-actions {
                    flex-direction: column;
                }
                
                .sort-options {
                    flex-direction: column;
                    align-items: stretch;
                    gap: 12px;
                }
                
                .items-per-page {
                    margin-left: 0;
                }
                
                .search-result-info {
                    flex-direction: column;
                    align-items: stretch;
                    gap: 12px;
                }
                
                .notice-item {
                    grid-template-columns: 1fr;
                    gap: 12px;
                }
                
                .notice-badges {
                    flex-direction: row;
                    flex-wrap: wrap;
                }
                
                .notice-meta {
                    text-align: left;
                    flex-direction: row;
                    justify-content: space-between;
                }
            }
        `;
        document.head.appendChild(style);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize the notice manager
    const noticeManager = new NoticeManager();
    
    // Handle URL parameters on page load
    const urlParams = new URLSearchParams(window.location.search);
    const activeTab = urlParams.get('tab');
    const page = urlParams.get('page');
    const searchQuery = urlParams.get('q');
    
    if (activeTab) {
        const tabToActivate = document.querySelector(`[data-tab="${activeTab}"]`);
        if (tabToActivate) {
            tabToActivate.click();
        }
    }
    
    if (page) {
        noticeManager.currentPage = parseInt(page);
    }
    
    if (searchQuery) {
        document.querySelector('input[name="keyword"]').value = searchQuery;
        noticeManager.searchQuery = searchQuery;
        noticeManager.filterAndRender();
        noticeManager.showSearchResults();
    }
    
    // Legacy compatibility for existing elements
    const tabItems = document.querySelectorAll('.tab-item');
    const noticeItems = document.querySelectorAll('.notice-item');
    
    tabItems.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active class from all tabs
            tabItems.forEach(t => t.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            const tabType = this.dataset.tab;
            filterNotices(tabType);
        });
    });
    
    // Filter notices based on tab
    function filterNotices(type) {
        noticeItems.forEach(item => {
            if (type === 'all') {
                item.style.display = 'grid';
            } else {
                // In a real implementation, you'd have data attributes
                // For demo, randomly hide some items
                const shouldShow = Math.random() > 0.3;
                item.style.display = shouldShow ? 'grid' : 'none';
            }
        });
        
        // Update URL (optional)
        if (history.pushState) {
            const newUrl = type === 'all' ? 
                window.location.pathname : 
                `${window.location.pathname}?tab=${type}`;
            history.pushState(null, null, newUrl);
        }
    }
    
    // Search functionality
    const searchForm = document.querySelector('.search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const searchType = this.querySelector('select[name="search_type"]').value;
            const keyword = this.querySelector('input[name="keyword"]').value.trim();
            
            if (!keyword) {
                utils.showToast('검색어를 입력해주세요.', 'error');
                return;
            }
            
            performSearch(searchType, keyword);
        });
    }
    
    // Perform search
    function performSearch(searchType, keyword) {
        showLoading();
        
        // Simulate search API call
        setTimeout(() => {
            hideLoading();
            
            // Filter notices based on search
            let foundCount = 0;
            noticeItems.forEach(item => {
                const title = item.querySelector('.notice-title').textContent.toLowerCase();
                const matches = title.includes(keyword.toLowerCase());
                
                if (matches) {
                    item.style.display = 'grid';
                    foundCount++;
                    
                    // Highlight search terms
                    highlightSearchTerms(item, keyword);
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Show search results message
            showSearchResults(keyword, foundCount);
        }, 800);
    }
    
    // Highlight search terms
    function highlightSearchTerms(item, keyword) {
        const titleElement = item.querySelector('.notice-title');
        const originalText = titleElement.textContent;
        const highlightedText = originalText.replace(
            new RegExp(keyword, 'gi'),
            `<mark style="background: yellow; padding: 2px; border-radius: 2px;">$&</mark>`
        );
        titleElement.innerHTML = highlightedText;
    }
    
    // Show search results
    function showSearchResults(keyword, count) {
        const existingResult = document.querySelector('.search-results');
        if (existingResult) {
            existingResult.remove();
        }
        
        const resultsDiv = document.createElement('div');
        resultsDiv.className = 'search-results';
        resultsDiv.style.cssText = `
            background: var(--bg-light);
            padding: 16px 24px;
            border-radius: 8px;
            margin-bottom: 24px;
            border-left: 4px solid var(--primary-color);
        `;
        
        resultsDiv.innerHTML = `
            <p><strong>'${keyword}'</strong> 검색 결과: 총 <strong>${count}건</strong>을 찾았습니다.</p>
            <button class="btn btn-secondary" onclick="clearSearch()" style="margin-top: 8px;">검색 결과 지우기</button>
        `;
        
        const noticeList = document.querySelector('.notice-list');
        noticeList.parentNode.insertBefore(resultsDiv, noticeList);
    }
    
    // Clear search results
    window.clearSearch = function() {
        document.querySelector('.search-results')?.remove();
        noticeItems.forEach(item => {
            item.style.display = 'grid';
            // Remove highlights
            const titleElement = item.querySelector('.notice-title');
            titleElement.innerHTML = titleElement.textContent;
        });
        
        // Clear search input
        const searchInput = document.querySelector('input[name="keyword"]');
        if (searchInput) searchInput.value = '';
    };
    
    // Notice item click handling
    noticeItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // Don't navigate if clicking on badge or other elements
            if (e.target.classList.contains('notice-badge')) return;
            
            const noticeTitle = this.querySelector('.notice-title').textContent.trim();
            console.log('Notice clicked:', noticeTitle);
            
            // Navigate to detail page (simplified)
            // window.location.href = `/notice/view.php?id=${noticeId}`;
            
            // For demo, show toast
            utils.showToast('공지사항 상세 페이지로 이동합니다.', 'info');
        });
        
        // Add hover effect
        item.addEventListener('mouseenter', function() {
            this.style.backgroundColor = 'var(--bg-light)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.backgroundColor = 'white';
        });
    });
    
    // Pagination
    const paginationLinks = document.querySelectorAll('.pagination a');
    paginationLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const page = this.textContent.trim();
            if (page === '‹' || page === '›') return; // Skip arrow buttons
            
            // Update pagination
            document.querySelector('.pagination .current')?.classList.remove('current');
            this.classList.add('current');
            
            // Load page content
            loadNoticePage(page);
        });
    });
    
    // Load notice page
    function loadNoticePage(page) {
        showLoading();
        
        // Simulate API call
        setTimeout(() => {
            hideLoading();
            
            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
            
            utils.showToast(`${page}페이지를 불러왔습니다.`, 'success');
        }, 1000);
    }
    
    // Check for URL parameters on page load
    const urlParams = new URLSearchParams(window.location.search);
    const activeTab = urlParams.get('tab');
    if (activeTab) {
        const tabToActivate = document.querySelector(`[data-tab="${activeTab}"]`);
        if (tabToActivate) {
            tabToActivate.click();
        }
    }
    
    // Initialize view counters (demo)
    function incrementViewCount(item) {
        const viewElement = item.querySelector('.notice-views');
        if (viewElement) {
            const currentViews = parseInt(viewElement.textContent.replace(/,/g, ''));
            viewElement.textContent = (currentViews + 1).toLocaleString();
        }
    }
    
    console.log('Notice page initialized with', noticeItems.length, 'notices');
});