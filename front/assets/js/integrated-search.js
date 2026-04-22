/**
 * 🔍 통합 검색 시스템
 * Integrated Search System for Public Institution
 * Features: Real-time search, category filtering, accessibility support
 */

class IntegratedSearchSystem {
    constructor(config = {}) {
        this.config = {
            searchEndpoint: '/api/search',
            debounceDelay: 300,
            minQueryLength: 2,
            maxResults: 10,
            categories: ['전체', '공지사항', '교육프로그램', '시설정보', '법정정보'],
            ...config
        };
        
        this.searchCache = new Map();
        this.searchHistory = JSON.parse(localStorage.getItem('searchHistory') || '[]');
        this.currentQuery = '';
        this.currentCategory = '전체';
        this.isSearching = false;
        
        this.init();
    }
    
    init() {
        this.createSearchInterface();
        this.bindEvents();
        this.loadSearchHistory();
        this.initKeyboardNavigation();
        
        // 접근성 지원
        this.announceToScreenReader = this.createScreenReaderAnnouncer();
    }
    
    createSearchInterface() {
        // 검색 오버레이가 이미 존재하지 않으면 생성
        if (!document.querySelector('.search-overlay')) {
            const searchOverlay = document.createElement('div');
            searchOverlay.className = 'search-overlay';
            searchOverlay.setAttribute('data-search-overlay', '');
            searchOverlay.innerHTML = this.getSearchOverlayHTML();
            document.body.appendChild(searchOverlay);
        }
        
        // 메인 검색 박스 개선
        this.enhanceMainSearchBox();
    }
    
    getSearchOverlayHTML() {
        return `
            <div class="search-container">
                <div class="search-header">
                    <h2>통합 검색</h2>
                    <button class="search-close" data-search-close aria-label="검색 닫기">
                        <i class="icon-close" aria-hidden="true"></i>
                    </button>
                </div>
                
                <div class="search-form">
                    <div class="search-input-wrapper">
                        <input 
                            type="text" 
                            class="search-input" 
                            placeholder="검색어를 입력하세요" 
                            aria-label="검색어 입력"
                            autocomplete="off"
                        >
                        <button class="search-submit" aria-label="검색 실행">
                            <i class="icon-search" aria-hidden="true"></i>
                        </button>
                    </div>
                    
                    <div class="search-categories">
                        ${this.config.categories.map((category, index) => `
                            <button 
                                class="category-btn ${index === 0 ? 'active' : ''}" 
                                data-category="${category}"
                                aria-pressed="${index === 0 ? 'true' : 'false'}"
                            >
                                ${category}
                            </button>
                        `).join('')}
                    </div>
                </div>
                
                <div class="search-content">
                    <div class="search-suggestions" style="display: none;">
                        <h3>추천 검색어</h3>
                        <div class="suggestions-list"></div>
                    </div>
                    
                    <div class="search-history" style="display: none;">
                        <div class="history-header">
                            <h3>최근 검색어</h3>
                            <button class="clear-history">전체 삭제</button>
                        </div>
                        <div class="history-list"></div>
                    </div>
                    
                    <div class="search-results" style="display: none;">
                        <div class="results-header">
                            <h3>검색 결과</h3>
                            <div class="results-count"></div>
                        </div>
                        <div class="results-list"></div>
                        <button class="load-more" style="display: none;">더보기</button>
                    </div>
                    
                    <div class="search-loading" style="display: none;">
                        <div class="spinner"></div>
                        <p>검색 중...</p>
                    </div>
                    
                    <div class="search-empty" style="display: none;">
                        <i class="icon-search-empty" aria-hidden="true"></i>
                        <p>검색 결과가 없습니다.</p>
                        <div class="search-tips">
                            <h4>검색 팁</h4>
                            <ul>
                                <li>검색어의 철자를 확인해보세요</li>
                                <li>더 간단한 검색어로 다시 시도해보세요</li>
                                <li>다른 카테고리에서 검색해보세요</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
    
    enhanceMainSearchBox() {
        const mainSearchInputs = document.querySelectorAll('.main-search-input, .header-search-input');
        mainSearchInputs.forEach(input => {
            // 자동완성 기능 추가
            input.setAttribute('autocomplete', 'off');
            input.addEventListener('input', (e) => {
                this.handleMainSearchInput(e);
            });
            
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.performSearch(input.value);
                }
            });
        });
    }
    
    bindEvents() {
        const searchOverlay = document.querySelector('.search-overlay');
        if (!searchOverlay) return;
        
        const searchInput = searchOverlay.querySelector('.search-input');
        const searchSubmit = searchOverlay.querySelector('.search-submit');
        const categoryBtns = searchOverlay.querySelectorAll('.category-btn');
        const clearHistoryBtn = searchOverlay.querySelector('.clear-history');
        
        // 검색 입력 이벤트
        if (searchInput) {
            searchInput.addEventListener('input', this.debounce((e) => {
                this.handleSearchInput(e.target.value);
            }, this.config.debounceDelay));
            
            searchInput.addEventListener('keydown', (e) => {
                this.handleKeyboardNavigation(e);
            });
            
            searchInput.addEventListener('focus', () => {
                this.showSearchHistory();
            });
        }
        
        // 검색 제출
        if (searchSubmit) {
            searchSubmit.addEventListener('click', () => {
                this.performSearch(searchInput.value);
            });
        }
        
        // 카테고리 선택
        categoryBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.selectCategory(e.target.dataset.category);
            });
        });
        
        // 검색 기록 삭제
        if (clearHistoryBtn) {
            clearHistoryBtn.addEventListener('click', () => {
                this.clearSearchHistory();
            });
        }
        
        // 검색 오버레이 외부 클릭 시 닫기
        searchOverlay.addEventListener('click', (e) => {
            if (e.target === searchOverlay) {
                this.closeSearchOverlay();
            }
        });
        
        // ESC 키로 검색 닫기
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && searchOverlay.classList.contains('active')) {
                this.closeSearchOverlay();
            }
        });
    }
    
    handleMainSearchInput(e) {
        const query = e.target.value.trim();
        if (query.length >= this.config.minQueryLength) {
            // 메인 검색박스에서도 자동완성 표시
            this.showQuickSuggestions(e.target, query);
        }
    }
    
    handleSearchInput(query) {
        this.currentQuery = query.trim();
        
        if (this.currentQuery.length === 0) {
            this.showSearchHistory();
            return;
        }
        
        if (this.currentQuery.length < this.config.minQueryLength) {
            this.hideAllSections();
            return;
        }
        
        // 캐시된 결과가 있으면 즉시 표시
        const cacheKey = `${this.currentQuery}_${this.currentCategory}`;
        if (this.searchCache.has(cacheKey)) {
            this.displayResults(this.searchCache.get(cacheKey));
            return;
        }
        
        this.performSearch(this.currentQuery);
    }
    
    async performSearch(query, category = this.currentCategory) {
        if (!query || query.length < this.config.minQueryLength) return;
        
        this.isSearching = true;
        this.showLoadingState();
        
        try {
            const cacheKey = `${query}_${category}`;
            
            // 캐시 확인
            if (this.searchCache.has(cacheKey)) {
                this.displayResults(this.searchCache.get(cacheKey));
                this.addToSearchHistory(query);
                return;
            }
            
            const response = await fetch(`${this.config.searchEndpoint}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    query: query,
                    category: category === '전체' ? null : category,
                    limit: this.config.maxResults
                })
            });
            
            if (!response.ok) {
                throw new Error('Search request failed');
            }
            
            const results = await response.json();
            
            // 캐시에 저장
            this.searchCache.set(cacheKey, results);
            
            // 결과 표시
            this.displayResults(results);
            
            // 검색 기록에 추가
            this.addToSearchHistory(query);
            
            // 접근성 알림
            this.announceToScreenReader(`검색 완료: ${results.total}개의 결과를 찾았습니다.`);
            
        } catch (error) {
            console.error('Search error:', error);
            this.showErrorState('검색 중 오류가 발생했습니다. 다시 시도해주세요.');
        } finally {
            this.isSearching = false;
            this.hideLoadingState();
        }
    }
    
    displayResults(results) {
        const resultsContainer = document.querySelector('.search-results');
        const resultsList = document.querySelector('.results-list');
        const resultsCount = document.querySelector('.results-count');
        
        if (!resultsContainer || !resultsList || !resultsCount) return;
        
        this.hideAllSections();
        
        if (!results.items || results.items.length === 0) {
            this.showEmptyState();
            return;
        }
        
        // 결과 수 표시
        resultsCount.textContent = `총 ${results.total}개의 결과`;
        
        // 결과 목록 생성
        resultsList.innerHTML = results.items.map(item => this.createResultItemHTML(item)).join('');
        
        // 결과 섹션 표시
        resultsContainer.style.display = 'block';
        
        // 더보기 버튼 처리
        const loadMoreBtn = document.querySelector('.load-more');
        if (loadMoreBtn && results.hasMore) {
            loadMoreBtn.style.display = 'block';
            loadMoreBtn.onclick = () => this.loadMoreResults();
        } else if (loadMoreBtn) {
            loadMoreBtn.style.display = 'none';
        }
    }
    
    createResultItemHTML(item) {
        const categoryIcon = this.getCategoryIcon(item.category);
        const snippet = this.highlightSearchTerms(item.snippet || '', this.currentQuery);
        
        return `
            <article class="result-item" role="article">
                <div class="result-header">
                    <div class="result-category">
                        <i class="${categoryIcon}" aria-hidden="true"></i>
                        <span>${item.category}</span>
                    </div>
                    <time class="result-date" datetime="${item.date}">
                        ${this.formatDate(item.date)}
                    </time>
                </div>
                <h3 class="result-title">
                    <a href="${item.url}" class="result-link">
                        ${this.highlightSearchTerms(item.title, this.currentQuery)}
                    </a>
                </h3>
                ${snippet ? `<p class="result-snippet">${snippet}</p>` : ''}
                <div class="result-meta">
                    <span class="result-type">${item.type || '일반'}</span>
                    ${item.author ? `<span class="result-author">작성자: ${item.author}</span>` : ''}
                </div>
            </article>
        `;
    }
    
    getCategoryIcon(category) {
        const iconMap = {
            '공지사항': 'icon-announcement',
            '교육프로그램': 'icon-education',
            '시설정보': 'icon-facility',
            '법정정보': 'icon-legal',
            '기타': 'icon-document'
        };
        return iconMap[category] || 'icon-document';
    }
    
    highlightSearchTerms(text, query) {
        if (!query || !text) return text;
        
        const regex = new RegExp(`(${query})`, 'gi');
        return text.replace(regex, '<mark>$1</mark>');
    }
    
    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('ko-KR', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
    
    selectCategory(category) {
        this.currentCategory = category;
        
        // 버튼 상태 업데이트
        document.querySelectorAll('.category-btn').forEach(btn => {
            const isSelected = btn.dataset.category === category;
            btn.classList.toggle('active', isSelected);
            btn.setAttribute('aria-pressed', isSelected);
        });
        
        // 현재 검색어가 있으면 재검색
        if (this.currentQuery) {
            this.performSearch(this.currentQuery, category);
        }
    }
    
    addToSearchHistory(query) {
        if (!query) return;
        
        // 중복 제거
        this.searchHistory = this.searchHistory.filter(item => item !== query);
        
        // 맨 앞에 추가
        this.searchHistory.unshift(query);
        
        // 최대 10개까지만 보관
        if (this.searchHistory.length > 10) {
            this.searchHistory = this.searchHistory.slice(0, 10);
        }
        
        // 로컬 스토리지에 저장
        localStorage.setItem('searchHistory', JSON.stringify(this.searchHistory));
        
        // UI 업데이트
        this.updateSearchHistoryUI();
    }
    
    showSearchHistory() {
        if (this.searchHistory.length === 0) return;
        
        this.hideAllSections();
        
        const historyContainer = document.querySelector('.search-history');
        if (historyContainer) {
            this.updateSearchHistoryUI();
            historyContainer.style.display = 'block';
        }
    }
    
    updateSearchHistoryUI() {
        const historyList = document.querySelector('.history-list');
        if (!historyList) return;
        
        historyList.innerHTML = this.searchHistory.map(query => `
            <button class="history-item" data-query="${query}">
                <i class="icon-history" aria-hidden="true"></i>
                <span class="history-text">${query}</span>
                <button class="remove-history" data-remove-query="${query}" aria-label="${query} 검색기록 삭제">
                    <i class="icon-close-small" aria-hidden="true"></i>
                </button>
            </button>
        `).join('');
        
        // 검색 기록 클릭 이벤트
        historyList.querySelectorAll('.history-item').forEach(item => {
            item.addEventListener('click', (e) => {
                if (e.target.classList.contains('remove-history') || e.target.closest('.remove-history')) {
                    return; // 삭제 버튼 클릭 시 검색하지 않음
                }
                const query = item.dataset.query;
                document.querySelector('.search-input').value = query;
                this.performSearch(query);
            });
        });
        
        // 개별 검색 기록 삭제
        historyList.querySelectorAll('.remove-history').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const query = btn.dataset.removeQuery;
                this.removeSearchHistory(query);
            });
        });
    }
    
    removeSearchHistory(query) {
        this.searchHistory = this.searchHistory.filter(item => item !== query);
        localStorage.setItem('searchHistory', JSON.stringify(this.searchHistory));
        this.updateSearchHistoryUI();
        
        if (this.searchHistory.length === 0) {
            this.hideAllSections();
        }
    }
    
    clearSearchHistory() {
        this.searchHistory = [];
        localStorage.removeItem('searchHistory');
        this.hideAllSections();
        
        this.announceToScreenReader('검색 기록이 모두 삭제되었습니다.');
    }
    
    showLoadingState() {
        this.hideAllSections();
        const loadingContainer = document.querySelector('.search-loading');
        if (loadingContainer) {
            loadingContainer.style.display = 'block';
        }
    }
    
    hideLoadingState() {
        const loadingContainer = document.querySelector('.search-loading');
        if (loadingContainer) {
            loadingContainer.style.display = 'none';
        }
    }
    
    showEmptyState() {
        this.hideAllSections();
        const emptyContainer = document.querySelector('.search-empty');
        if (emptyContainer) {
            emptyContainer.style.display = 'block';
        }
    }
    
    showErrorState(message) {
        this.hideAllSections();
        // 에러 상태 표시 구현
        console.error('Search error:', message);
    }
    
    hideAllSections() {
        const sections = ['.search-suggestions', '.search-history', '.search-results', '.search-loading', '.search-empty'];
        sections.forEach(selector => {
            const element = document.querySelector(selector);
            if (element) {
                element.style.display = 'none';
            }
        });
    }
    
    closeSearchOverlay() {
        const searchOverlay = document.querySelector('.search-overlay');
        if (searchOverlay) {
            searchOverlay.classList.remove('active');
            document.body.classList.remove('search-open');
        }
    }
    
    // 키보드 내비게이션 지원
    initKeyboardNavigation() {
        this.focusedResultIndex = -1;
    }
    
    handleKeyboardNavigation(e) {
        const results = document.querySelectorAll('.result-item');
        
        switch (e.key) {
            case 'ArrowDown':
                e.preventDefault();
                this.focusedResultIndex = Math.min(this.focusedResultIndex + 1, results.length - 1);
                this.updateResultFocus(results);
                break;
                
            case 'ArrowUp':
                e.preventDefault();
                this.focusedResultIndex = Math.max(this.focusedResultIndex - 1, -1);
                this.updateResultFocus(results);
                break;
                
            case 'Enter':
                e.preventDefault();
                if (this.focusedResultIndex >= 0 && results[this.focusedResultIndex]) {
                    const link = results[this.focusedResultIndex].querySelector('.result-link');
                    if (link) {
                        link.click();
                    }
                } else {
                    this.performSearch(e.target.value);
                }
                break;
        }
    }
    
    updateResultFocus(results) {
        results.forEach((result, index) => {
            result.classList.toggle('focused', index === this.focusedResultIndex);
        });
        
        if (this.focusedResultIndex >= 0 && results[this.focusedResultIndex]) {
            results[this.focusedResultIndex].scrollIntoView({ block: 'nearest' });
        }
    }
    
    // 스크린 리더 알림
    createScreenReaderAnnouncer() {
        const announcer = document.createElement('div');
        announcer.setAttribute('aria-live', 'polite');
        announcer.setAttribute('aria-atomic', 'true');
        announcer.className = 'sr-only';
        announcer.style.cssText = 'position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden;';
        document.body.appendChild(announcer);
        
        return (message) => {
            announcer.textContent = message;
        };
    }
    
    // 디바운스 유틸리티
    debounce(func, delay) {
        let timeoutId;
        return function (...args) {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => func.apply(this, args), delay);
        };
    }
}

// 전역 검색 시스템 초기화
document.addEventListener('DOMContentLoaded', function() {
    window.searchSystem = new IntegratedSearchSystem({
        searchEndpoint: '/api/search.php',
        categories: ['전체', '공지사항', '교육프로그램', '시설정보', '법정정보', '민원신청']
    });
    
    console.log('🔍 통합 검색 시스템이 초기화되었습니다.');
});