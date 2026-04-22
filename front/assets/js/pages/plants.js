// Plants page specific JavaScript

class PlantSearchFilter {
    constructor() {
        this.filterContainer = document.querySelector('.plant-filters');
        this.resultsContainer = document.querySelector('.plant-results');
        this.loadingElement = null;
        this.currentFilters = {
            category: 'all',
            season: 'all',
            care: 'all',
            search: '',
            sort: 'name'
        };
        this.plantsData = [];
        this.currentPage = 1;
        this.itemsPerPage = 12;
        
        this.init();
    }
    
    init() {
        this.createLoadingElement();
        this.setupFilters();
        this.setupSearchInput();
        this.setupSortOptions();
        this.loadPlantsData();
        this.setupAdvancedFeatures();
    }
    
    createLoadingElement() {
        this.loadingElement = document.createElement('div');
        this.loadingElement.className = 'plants-loading';
        this.loadingElement.innerHTML = `
            <div class="loading-spinner"></div>
            <p>식물 정보를 불러오는 중...</p>
        `;
        this.loadingElement.style.display = 'none';
        if (this.resultsContainer) {
            this.resultsContainer.appendChild(this.loadingElement);
        }
    }
    
    setupFilters() {
        if (!this.filterContainer) return;
        
        const filterGroups = [
            {
                key: 'category',
                label: '분류',
                options: [
                    { value: 'all', text: '전체' },
                    { value: 'flower', text: '꽃식물' },
                    { value: 'tree', text: '나무' },
                    { value: 'herb', text: '허브' },
                    { value: 'succulent', text: '다육식물' },
                    { value: 'fern', text: '양치식물' },
                    { value: 'aquatic', text: '수생식물' }
                ]
            },
            {
                key: 'season',
                label: '계절',
                options: [
                    { value: 'all', text: '전체' },
                    { value: 'spring', text: '봄' },
                    { value: 'summer', text: '여름' },
                    { value: 'autumn', text: '가을' },
                    { value: 'winter', text: '겨울' }
                ]
            },
            {
                key: 'care',
                label: '관리 난이도',
                options: [
                    { value: 'all', text: '전체' },
                    { value: 'easy', text: '쉬움' },
                    { value: 'medium', text: '보통' },
                    { value: 'hard', text: '어려움' }
                ]
            }
        ];
        
        this.filterContainer.innerHTML = filterGroups.map(group => `
            <div class="filter-group">
                <label class="filter-label">${group.label}</label>
                <select class="filter-select" data-filter="${group.key}">
                    ${group.options.map(option => 
                        `<option value="${option.value}">${option.text}</option>`
                    ).join('')}
                </select>
            </div>
        `).join('');
        
        // Add event listeners
        this.filterContainer.querySelectorAll('.filter-select').forEach(select => {
            select.addEventListener('change', (e) => {
                this.currentFilters[e.target.dataset.filter] = e.target.value;
                this.applyFilters();
            });
        });
    }
    
    setupSearchInput() {
        const searchInput = document.querySelector('.plant-search-input');
        if (searchInput) {
            const debouncedSearch = utils.debounce((value) => {
                this.currentFilters.search = value;
                this.applyFilters();
            }, 300);
            
            searchInput.addEventListener('input', (e) => {
                debouncedSearch(e.target.value);
            });
        }
    }
    
    setupSortOptions() {
        const sortSelect = document.querySelector('.plant-sort-select');
        if (sortSelect) {
            sortSelect.addEventListener('change', (e) => {
                this.currentFilters.sort = e.target.value;
                this.applyFilters();
            });
        }
    }
    
    async loadPlantsData() {
        this.showLoading(true);
        
        try {
            // Simulate API call with sample data
            await new Promise(resolve => setTimeout(resolve, 1000));
            
            this.plantsData = this.generateSamplePlants();
            this.applyFilters();
        } catch (error) {
            console.error('Failed to load plants data:', error);
            utils.showToast('식물 데이터를 불러오는데 실패했습니다.', 'error');
        } finally {
            this.showLoading(false);
        }
    }
    
    generateSamplePlants() {
        const categories = ['flower', 'tree', 'herb', 'succulent', 'fern', 'aquatic'];
        const seasons = ['spring', 'summer', 'autumn', 'winter'];
        const carelevels = ['easy', 'medium', 'hard'];
        const plantNames = [
            '장미', '튤립', '국화', '해바라기', '라벤더', '로즈마리', '바질', '민트',
            '알로에', '선인장', '고무나무', '몬스테라', '산세베리아', '스킨답서스',
            '제라늄', '페튜니아', '마리골드', '코스모스', '수국', '철쭉'
        ];
        
        return plantNames.map((name, index) => ({
            id: index + 1,
            name: name,
            scientificName: `Plantus ${name.toLowerCase()}`,
            category: categories[Math.floor(Math.random() * categories.length)],
            season: seasons[Math.floor(Math.random() * seasons.length)],
            care: carelevels[Math.floor(Math.random() * carelevels.length)],
            description: `${name}는 아름다운 식물로, 정원에서 기르기 좋습니다.`,
            image: `/assets/images/plants/plant-${index + 1}.jpg`,
            waterFrequency: Math.floor(Math.random() * 7) + 1,
            sunlight: ['전광', '반그늘', '그늘'][Math.floor(Math.random() * 3)],
            height: `${Math.floor(Math.random() * 200) + 20}cm`,
            bloomSeason: seasons[Math.floor(Math.random() * seasons.length)],
            specialCare: ['통풍 주의', '습도 관리', '온도 관리', '가지치기'][Math.floor(Math.random() * 4)]
        }));
    }
    
    applyFilters() {
        let filtered = [...this.plantsData];
        
        // Apply category filter
        if (this.currentFilters.category !== 'all') {
            filtered = filtered.filter(plant => plant.category === this.currentFilters.category);
        }
        
        // Apply season filter
        if (this.currentFilters.season !== 'all') {
            filtered = filtered.filter(plant => plant.season === this.currentFilters.season);
        }
        
        // Apply care filter
        if (this.currentFilters.care !== 'all') {
            filtered = filtered.filter(plant => plant.care === this.currentFilters.care);
        }
        
        // Apply search filter
        if (this.currentFilters.search) {
            const searchTerm = this.currentFilters.search.toLowerCase();
            filtered = filtered.filter(plant => 
                plant.name.toLowerCase().includes(searchTerm) ||
                plant.scientificName.toLowerCase().includes(searchTerm) ||
                plant.description.toLowerCase().includes(searchTerm)
            );
        }
        
        // Apply sorting
        filtered.sort((a, b) => {
            switch (this.currentFilters.sort) {
                case 'name':
                    return a.name.localeCompare(b.name);
                case 'category':
                    return a.category.localeCompare(b.category);
                case 'care':
                    const careOrder = { easy: 0, medium: 1, hard: 2 };
                    return careOrder[a.care] - careOrder[b.care];
                default:
                    return 0;
            }
        });
        
        this.renderResults(filtered);
        this.updateResultsCount(filtered.length);
    }
    
    renderResults(plants) {
        if (!this.resultsContainer) return;
        
        const startIndex = (this.currentPage - 1) * this.itemsPerPage;
        const endIndex = startIndex + this.itemsPerPage;
        const paginatedPlants = plants.slice(startIndex, endIndex);
        
        const resultsHTML = paginatedPlants.map(plant => `
            <div class="plant-card" data-plant-id="${plant.id}">
                <div class="plant-image">
                    <img src="${plant.image}" alt="${plant.name}" 
                         data-src="${plant.image}" 
                         data-lightbox
                         onerror="this.src='/assets/images/placeholder-plant.jpg'">
                    <div class="plant-overlay">
                        <button class="btn-plant-details" data-plant-id="${plant.id}">
                            상세보기
                        </button>
                    </div>
                </div>
                <div class="plant-info">
                    <h3 class="plant-name">${plant.name}</h3>
                    <p class="plant-scientific">${plant.scientificName}</p>
                    <div class="plant-meta">
                        <span class="plant-category">${this.getCategoryText(plant.category)}</span>
                        <span class="plant-care ${plant.care}">${this.getCareText(plant.care)}</span>
                    </div>
                    <p class="plant-description">${plant.description}</p>
                    <div class="plant-features">
                        <div class="feature">
                            <span class="feature-label">물주기</span>
                            <span class="feature-value">${plant.waterFrequency}일마다</span>
                        </div>
                        <div class="feature">
                            <span class="feature-label">광량</span>
                            <span class="feature-value">${plant.sunlight}</span>
                        </div>
                    </div>
                    <div class="plant-actions">
                        <button class="btn btn-outline plant-favorite" data-plant-id="${plant.id}">
                            ♡ 찜하기
                        </button>
                        <button class="btn btn-primary plant-care-calc" data-plant-id="${plant.id}">
                            관리법 계산
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
        
        // Find or create results content container
        let resultsContent = this.resultsContainer.querySelector('.plant-results-content');
        if (!resultsContent) {
            resultsContent = document.createElement('div');
            resultsContent.className = 'plant-results-content';
            this.resultsContainer.appendChild(resultsContent);
        }
        
        resultsContent.innerHTML = resultsHTML;
        
        // Setup event listeners for plant cards
        this.setupPlantCardEvents();
        
        // Setup pagination
        this.setupPagination(plants.length);
        
        // Animate cards
        this.animateCards();
    }
    
    setupPlantCardEvents() {
        // Plant details buttons
        document.querySelectorAll('.btn-plant-details').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const plantId = parseInt(e.target.dataset.plantId);
                this.showPlantDetails(plantId);
            });
        });
        
        // Favorite buttons
        document.querySelectorAll('.plant-favorite').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const plantId = parseInt(e.target.dataset.plantId);
                this.toggleFavorite(plantId, e.target);
            });
        });
        
        // Care calculator buttons
        document.querySelectorAll('.plant-care-calc').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const plantId = parseInt(e.target.dataset.plantId);
                this.showCareCalculator(plantId);
            });
        });
    }
    
    setupPagination(totalItems) {
        const totalPages = Math.ceil(totalItems / this.itemsPerPage);
        if (totalPages <= 1) return;
        
        let paginationContainer = this.resultsContainer.querySelector('.pagination');
        if (!paginationContainer) {
            paginationContainer = document.createElement('div');
            paginationContainer.className = 'pagination';
            this.resultsContainer.appendChild(paginationContainer);
        }
        
        let paginationHTML = '';
        
        // Previous button
        if (this.currentPage > 1) {
            paginationHTML += `<button class="pagination-btn" data-page="${this.currentPage - 1}">이전</button>`;
        }
        
        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            if (i === this.currentPage) {
                paginationHTML += `<button class="pagination-btn active">${i}</button>`;
            } else if (i === 1 || i === totalPages || Math.abs(i - this.currentPage) <= 2) {
                paginationHTML += `<button class="pagination-btn" data-page="${i}">${i}</button>`;
            } else if (i === this.currentPage - 3 || i === this.currentPage + 3) {
                paginationHTML += `<span class="pagination-dots">...</span>`;
            }
        }
        
        // Next button
        if (this.currentPage < totalPages) {
            paginationHTML += `<button class="pagination-btn" data-page="${this.currentPage + 1}">다음</button>`;
        }
        
        paginationContainer.innerHTML = paginationHTML;
        
        // Add click events
        paginationContainer.querySelectorAll('.pagination-btn[data-page]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.currentPage = parseInt(e.target.dataset.page);
                this.applyFilters();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    }
    
    animateCards() {
        const cards = document.querySelectorAll('.plant-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'all 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
    }
    
    showPlantDetails(plantId) {
        const plant = this.plantsData.find(p => p.id === plantId);
        if (!plant) return;
        
        const modal = document.createElement('div');
        modal.className = 'plant-details-modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h2>${plant.name}</h2>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="plant-details-content">
                        <div class="plant-details-image">
                            <img src="${plant.image}" alt="${plant.name}"
                                 onerror="this.src='/assets/images/placeholder-plant.jpg'">
                        </div>
                        <div class="plant-details-info">
                            <table class="plant-details-table">
                                <tr>
                                    <td>학명</td>
                                    <td>${plant.scientificName}</td>
                                </tr>
                                <tr>
                                    <td>분류</td>
                                    <td>${this.getCategoryText(plant.category)}</td>
                                </tr>
                                <tr>
                                    <td>개화시기</td>
                                    <td>${this.getSeasonText(plant.bloomSeason)}</td>
                                </tr>
                                <tr>
                                    <td>물주기</td>
                                    <td>${plant.waterFrequency}일마다</td>
                                </tr>
                                <tr>
                                    <td>광량</td>
                                    <td>${plant.sunlight}</td>
                                </tr>
                                <tr>
                                    <td>크기</td>
                                    <td>${plant.height}</td>
                                </tr>
                                <tr>
                                    <td>관리 난이도</td>
                                    <td>${this.getCareText(plant.care)}</td>
                                </tr>
                                <tr>
                                    <td>특별 관리</td>
                                    <td>${plant.specialCare}</td>
                                </tr>
                            </table>
                            <div class="plant-description-full">
                                <h4>상세 설명</h4>
                                <p>${plant.description}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        this.showModal(modal);
    }
    
    toggleFavorite(plantId, button) {
        const favorites = utils.storage.get('plantFavorites', []);
        const isFavorite = favorites.includes(plantId);
        
        if (isFavorite) {
            const index = favorites.indexOf(plantId);
            favorites.splice(index, 1);
            button.innerHTML = '♡ 찜하기';
            button.classList.remove('favorited');
            utils.showToast('찜 목록에서 제거되었습니다.', 'info');
        } else {
            favorites.push(plantId);
            button.innerHTML = '♥ 찜됨';
            button.classList.add('favorited');
            utils.showToast('찜 목록에 추가되었습니다.', 'success');
        }
        
        utils.storage.set('plantFavorites', favorites);
    }
    
    showCareCalculator(plantId) {
        const plant = this.plantsData.find(p => p.id === plantId);
        if (!plant) return;
        
        const modal = document.createElement('div');
        modal.className = 'care-calculator-modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h2>${plant.name} 관리법 계산기</h2>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <form class="care-calculator-form">
                        <div class="form-group">
                            <label>현재 환경</label>
                            <select name="environment" required>
                                <option value="">선택하세요</option>
                                <option value="indoor">실내</option>
                                <option value="outdoor">실외</option>
                                <option value="greenhouse">온실</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>햇빛 조건</label>
                            <select name="sunlight" required>
                                <option value="">선택하세요</option>
                                <option value="full">전광</option>
                                <option value="partial">반그늘</option>
                                <option value="shade">그늘</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>온도 (°C)</label>
                            <input type="number" name="temperature" min="0" max="50" required>
                        </div>
                        <div class="form-group">
                            <label>습도 (%)</label>
                            <input type="number" name="humidity" min="0" max="100" required>
                        </div>
                        <button type="submit" class="btn btn-primary">계산하기</button>
                    </form>
                    <div class="care-results" style="display: none;">
                        <h4>맞춤 관리법</h4>
                        <div class="care-recommendations"></div>
                    </div>
                </div>
            </div>
        `;
        
        this.showModal(modal);
        
        // Setup calculator form
        const form = modal.querySelector('.care-calculator-form');
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.calculateCareRecommendations(plant, new FormData(form), modal);
        });
    }
    
    calculateCareRecommendations(plant, formData, modal) {
        const environment = formData.get('environment');
        const sunlight = formData.get('sunlight');
        const temperature = parseInt(formData.get('temperature'));
        const humidity = parseInt(formData.get('humidity'));
        
        const recommendations = [];
        
        // Water frequency adjustment
        let waterAdjustment = plant.waterFrequency;
        if (temperature > 25) waterAdjustment -= 1;
        if (temperature < 15) waterAdjustment += 1;
        if (humidity < 40) waterAdjustment -= 1;
        if (humidity > 70) waterAdjustment += 1;
        waterAdjustment = Math.max(1, Math.min(14, waterAdjustment));
        
        recommendations.push({
            title: '물주기 조절',
            advice: `현재 환경에서는 ${waterAdjustment}일마다 물을 주세요.`
        });
        
        // Sunlight recommendations
        if (sunlight !== plant.sunlight.toLowerCase()) {
            recommendations.push({
                title: '햇빛 조건',
                advice: `이 식물은 ${plant.sunlight} 환경을 선호합니다. 현재 조건을 조정해보세요.`
            });
        }
        
        // Temperature recommendations
        if (temperature < 15) {
            recommendations.push({
                title: '온도 관리',
                advice: '온도가 낮습니다. 따뜻한 곳으로 이동하거나 보온 조치를 취해주세요.'
            });
        } else if (temperature > 30) {
            recommendations.push({
                title: '온도 관리',
                advice: '온도가 높습니다. 통풍을 좋게 하고 직사광선을 피해주세요.'
            });
        }
        
        // Humidity recommendations
        if (humidity < 40) {
            recommendations.push({
                title: '습도 관리',
                advice: '습도가 낮습니다. 가습기를 사용하거나 물을 담은 그릇을 근처에 두세요.'
            });
        } else if (humidity > 80) {
            recommendations.push({
                title: '습도 관리',
                advice: '습도가 높습니다. 통풍을 좋게 하여 곰팡이 발생을 예방하세요.'
            });
        }
        
        // Environment specific advice
        if (environment === 'indoor') {
            recommendations.push({
                title: '실내 관리',
                advice: '정기적으로 잎을 닦아주고, 통풍이 잘 되는 곳에 두세요.'
            });
        }
        
        // Render recommendations
        const resultsContainer = modal.querySelector('.care-results');
        const recommendationsContainer = modal.querySelector('.care-recommendations');
        
        recommendationsContainer.innerHTML = recommendations.map(rec => `
            <div class="care-recommendation">
                <h5>${rec.title}</h5>
                <p>${rec.advice}</p>
            </div>
        `).join('');
        
        resultsContainer.style.display = 'block';
        modal.querySelector('.care-calculator-form').style.display = 'none';
    }
    
    showModal(modal) {
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            opacity: 0;
            transition: opacity 0.3s ease;
        `;
        
        document.body.appendChild(modal);
        
        setTimeout(() => {
            modal.style.opacity = '1';
        }, 10);
        
        const closeModal = () => {
            modal.style.opacity = '0';
            setTimeout(() => {
                if (modal.parentNode) {
                    modal.parentNode.removeChild(modal);
                }
            }, 300);
        };
        
        modal.querySelector('.modal-close').addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });
    }
    
    showLoading(show) {
        if (this.loadingElement) {
            this.loadingElement.style.display = show ? 'flex' : 'none';
        }
    }
    
    updateResultsCount(count) {
        const countElement = document.querySelector('.results-count');
        if (countElement) {
            countElement.textContent = `총 ${count}개의 식물이 검색되었습니다.`;
        }
    }
    
    getCategoryText(category) {
        const categories = {
            flower: '꽃식물',
            tree: '나무',
            herb: '허브',
            succulent: '다육식물',
            fern: '양치식물',
            aquatic: '수생식물'
        };
        return categories[category] || category;
    }
    
    getCareText(care) {
        const careTexts = {
            easy: '쉬움',
            medium: '보통',
            hard: '어려움'
        };
        return careTexts[care] || care;
    }
    
    getSeasonText(season) {
        const seasons = {
            spring: '봄',
            summer: '여름',
            autumn: '가을',
            winter: '겨울'
        };
        return seasons[season] || season;
    }
    
    setupAdvancedFeatures() {
        this.setupViewModeToggle();
        this.setupAdvancedSearch();
        this.setupExportFeature();
        this.loadFavorites();
    }
    
    setupViewModeToggle() {
        const viewToggle = document.querySelector('.view-mode-toggle');
        if (viewToggle) {
            viewToggle.addEventListener('click', () => {
                const resultsContainer = document.querySelector('.plant-results-content');
                if (resultsContainer) {
                    resultsContainer.classList.toggle('grid-view');
                    resultsContainer.classList.toggle('list-view');
                    
                    const isListView = resultsContainer.classList.contains('list-view');
                    viewToggle.textContent = isListView ? '그리드 보기' : '리스트 보기';
                }
            });
        }
    }
    
    setupAdvancedSearch() {
        const advancedToggle = document.querySelector('.advanced-search-toggle');
        const advancedPanel = document.querySelector('.advanced-search-panel');
        
        if (advancedToggle && advancedPanel) {
            advancedToggle.addEventListener('click', () => {
                advancedPanel.classList.toggle('active');
                advancedToggle.textContent = advancedPanel.classList.contains('active') 
                    ? '간단 검색' : '고급 검색';
            });
        }
    }
    
    setupExportFeature() {
        const exportBtn = document.querySelector('.export-results-btn');
        if (exportBtn) {
            exportBtn.addEventListener('click', () => {
                this.exportResults();
            });
        }
    }
    
    exportResults() {
        const filteredPlants = this.getFilteredPlants();
        const csvData = this.convertToCSV(filteredPlants);
        this.downloadCSV(csvData, 'plant-search-results.csv');
    }
    
    getFilteredPlants() {
        // Apply current filters to get the filtered plant list
        let filtered = [...this.plantsData];
        
        if (this.currentFilters.category !== 'all') {
            filtered = filtered.filter(plant => plant.category === this.currentFilters.category);
        }
        
        if (this.currentFilters.season !== 'all') {
            filtered = filtered.filter(plant => plant.season === this.currentFilters.season);
        }
        
        if (this.currentFilters.care !== 'all') {
            filtered = filtered.filter(plant => plant.care === this.currentFilters.care);
        }
        
        if (this.currentFilters.search) {
            const searchTerm = this.currentFilters.search.toLowerCase();
            filtered = filtered.filter(plant => 
                plant.name.toLowerCase().includes(searchTerm) ||
                plant.scientificName.toLowerCase().includes(searchTerm) ||
                plant.description.toLowerCase().includes(searchTerm)
            );
        }
        
        return filtered;
    }
    
    convertToCSV(plants) {
        const headers = ['이름', '학명', '분류', '계절', '관리난이도', '물주기', '광량', '크기'];
        const rows = plants.map(plant => [
            plant.name,
            plant.scientificName,
            this.getCategoryText(plant.category),
            this.getSeasonText(plant.season),
            this.getCareText(plant.care),
            `${plant.waterFrequency}일마다`,
            plant.sunlight,
            plant.height
        ]);
        
        const csvContent = [headers, ...rows]
            .map(row => row.map(field => `"${field}"`).join(','))
            .join('\n');
            
        return csvContent;
    }
    
    downloadCSV(csvData, filename) {
        const blob = new Blob([csvData], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        
        if (link.download !== undefined) {
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }
    
    loadFavorites() {
        const favorites = utils.storage.get('plantFavorites', []);
        
        // Update favorite buttons state
        document.querySelectorAll('.plant-favorite').forEach(btn => {
            const plantId = parseInt(btn.dataset.plantId);
            if (favorites.includes(plantId)) {
                btn.innerHTML = '♥ 찜됨';
                btn.classList.add('favorited');
            }
        });
    }
}

// Plant Gallery with enhanced lightbox
class PlantGallery {
    constructor() {
        this.galleries = [];
        this.init();
    }
    
    init() {
        const galleryContainers = document.querySelectorAll('.plant-gallery');
        galleryContainers.forEach(container => {
            this.setupGallery(container);
        });
    }
    
    setupGallery(container) {
        const images = container.querySelectorAll('.gallery-image');
        const mainImage = container.querySelector('.main-image');
        const thumbnails = container.querySelector('.thumbnails');
        
        if (images.length > 1) {
            this.createThumbnails(container, images, mainImage);
            this.setupImageNavigation(container, images);
        }
        
        // Add lightbox functionality
        images.forEach((img, index) => {
            img.addEventListener('click', () => {
                this.showLightbox(images, index);
            });
        });
    }
    
    createThumbnails(container, images, mainImage) {
        const thumbnailContainer = document.createElement('div');
        thumbnailContainer.className = 'gallery-thumbnails';
        
        images.forEach((img, index) => {
            const thumb = document.createElement('img');
            thumb.src = img.src;
            thumb.className = 'gallery-thumbnail';
            if (index === 0) thumb.classList.add('active');
            
            thumb.addEventListener('click', () => {
                this.switchMainImage(images, mainImage, index);
                this.setActiveThumbnail(thumbnailContainer, index);
            });
            
            thumbnailContainer.appendChild(thumb);
        });
        
        container.appendChild(thumbnailContainer);
    }
    
    switchMainImage(images, mainImage, index) {
        mainImage.src = images[index].src;
        mainImage.alt = images[index].alt;
    }
    
    setActiveThumbnail(container, index) {
        container.querySelectorAll('.gallery-thumbnail').forEach((thumb, i) => {
            thumb.classList.toggle('active', i === index);
        });
    }
    
    setupImageNavigation(container, images) {
        const prevBtn = document.createElement('button');
        prevBtn.className = 'gallery-nav gallery-prev';
        prevBtn.innerHTML = '‹';
        
        const nextBtn = document.createElement('button');
        nextBtn.className = 'gallery-nav gallery-next';
        nextBtn.innerHTML = '›';
        
        container.appendChild(prevBtn);
        container.appendChild(nextBtn);
        
        let currentIndex = 0;
        
        prevBtn.addEventListener('click', () => {
            currentIndex = (currentIndex - 1 + images.length) % images.length;
            this.switchMainImage(images, container.querySelector('.main-image'), currentIndex);
            this.setActiveThumbnail(container.querySelector('.gallery-thumbnails'), currentIndex);
        });
        
        nextBtn.addEventListener('click', () => {
            currentIndex = (currentIndex + 1) % images.length;
            this.switchMainImage(images, container.querySelector('.main-image'), currentIndex);
            this.setActiveThumbnail(container.querySelector('.gallery-thumbnails'), currentIndex);
        });
    }
    
    showLightbox(images, startIndex) {
        const lightbox = document.createElement('div');
        lightbox.className = 'gallery-lightbox';
        let currentIndex = startIndex;
        
        const updateLightbox = () => {
            lightbox.innerHTML = `
                <div class="lightbox-content">
                    <button class="lightbox-close">&times;</button>
                    <button class="lightbox-prev">‹</button>
                    <img src="${images[currentIndex].src}" alt="${images[currentIndex].alt}" class="lightbox-image">
                    <button class="lightbox-next">›</button>
                    <div class="lightbox-counter">${currentIndex + 1} / ${images.length}</div>
                </div>
            `;
        };
        
        updateLightbox();
        document.body.appendChild(lightbox);
        
        // Event listeners
        lightbox.querySelector('.lightbox-close').addEventListener('click', () => {
            document.body.removeChild(lightbox);
        });
        
        lightbox.querySelector('.lightbox-prev').addEventListener('click', () => {
            currentIndex = (currentIndex - 1 + images.length) % images.length;
            updateLightbox();
        });
        
        lightbox.querySelector('.lightbox-next').addEventListener('click', () => {
            currentIndex = (currentIndex + 1) % images.length;
            updateLightbox();
        });
        
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox) {
                document.body.removeChild(lightbox);
            }
        });
        
        // Keyboard navigation
        const keyHandler = (e) => {
            switch(e.key) {
                case 'Escape':
                    document.body.removeChild(lightbox);
                    document.removeEventListener('keydown', keyHandler);
                    break;
                case 'ArrowLeft':
                    currentIndex = (currentIndex - 1 + images.length) % images.length;
                    updateLightbox();
                    break;
                case 'ArrowRight':
                    currentIndex = (currentIndex + 1) % images.length;
                    updateLightbox();
                    break;
            }
        };
        
        document.addEventListener('keydown', keyHandler);
    }
}

class PlantCareCalculator {
    constructor() {
        this.calculators = new Map();
        this.init();
    }
    
    init() {
        const calculatorContainers = document.querySelectorAll('.care-calculator');
        calculatorContainers.forEach(container => {
            this.setupCalculator(container);
        });
        
        this.addCalculatorStyles();
    }
    
    setupCalculator(container) {
        const calculatorType = container.dataset.calculator;
        
        switch(calculatorType) {
            case 'watering':
                this.setupWateringCalculator(container);
                break;
            case 'fertilizer':
                this.setupFertilizerCalculator(container);
                break;
            case 'sunlight':
                this.setupSunlightCalculator(container);
                break;
            default:
                this.setupGeneralCalculator(container);
        }
    }
    
    setupWateringCalculator(container) {
        container.innerHTML = `
            <h4>물주기 계산기</h4>
            <div class="calculator-form">
                <div class="form-group">
                    <label>화분 크기:</label>
                    <select id="pot-size">
                        <option value="small">소형 (10cm 이하)</option>
                        <option value="medium">중형 (10-20cm)</option>
                        <option value="large">대형 (20cm 이상)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>실내 습도:</label>
                    <input type="range" id="humidity" min="30" max="80" value="50">
                    <span class="range-value">50%</span>
                </div>
                <div class="form-group">
                    <label>계절:</label>
                    <select id="season">
                        <option value="spring">봄</option>
                        <option value="summer">여름</option>
                        <option value="autumn">가을</option>
                        <option value="winter">겨울</option>
                    </select>
                </div>
                <button class="calculate-btn">계산하기</button>
                <div class="result"></div>
            </div>
        `;
        
        this.attachWateringEvents(container);
    }
    
    attachWateringEvents(container) {
        const humiditySlider = container.querySelector('#humidity');
        const rangeValue = container.querySelector('.range-value');
        const calculateBtn = container.querySelector('.calculate-btn');
        const result = container.querySelector('.result');
        
        humiditySlider.addEventListener('input', (e) => {
            rangeValue.textContent = e.target.value + '%';
        });
        
        calculateBtn.addEventListener('click', () => {
            const potSize = container.querySelector('#pot-size').value;
            const humidity = parseInt(container.querySelector('#humidity').value);
            const season = container.querySelector('#season').value;
            
            const wateringFrequency = this.calculateWateringFrequency(potSize, humidity, season);
            
            result.innerHTML = `
                <div class="calculation-result">
                    <h5>권장 물주기 주기</h5>
                    <div class="result-value">${wateringFrequency.days}일에 한 번</div>
                    <div class="result-details">
                        <p>${wateringFrequency.description}</p>
                        <ul>
                            ${wateringFrequency.tips.map(tip => `<li>${tip}</li>`).join('')}
                        </ul>
                    </div>
                </div>
            `;
        });
    }
    
    calculateWateringFrequency(potSize, humidity, season) {
        let baseDays = 7;
        
        // Adjust for pot size
        if (potSize === 'small') baseDays -= 1;
        if (potSize === 'large') baseDays += 2;
        
        // Adjust for humidity
        if (humidity < 40) baseDays -= 1;
        if (humidity > 60) baseDays += 1;
        
        // Adjust for season
        const seasonMultiplier = {
            spring: 1,
            summer: 0.8,
            autumn: 1.2,
            winter: 1.5
        };
        
        baseDays = Math.round(baseDays * seasonMultiplier[season]);
        baseDays = Math.max(2, Math.min(14, baseDays)); // Keep between 2-14 days
        
        return {
            days: baseDays,
            description: this.getWateringDescription(baseDays, season),
            tips: this.getWateringTips(potSize, humidity, season)
        };
    }
    
    getWateringDescription(days, season) {
        const descriptions = {
            2: '매우 자주 물을 주세요. 토양이 빨리 마름니다.',
            3: '자주 물을 주세요. 토양 상태를 매일 확인하세요.',
            5: '적당한 주기입니다. 토양 표면이 마르면 물을 주세요.',
            7: '일주일에 한 번 정도가 적당합니다.',
            10: '10일 정도 간격을 두고 물을 주세요.',
            14: '2주에 한 번 정도면 충분합니다.'
        };
        
        return descriptions[days] || `${days}일마다 물을 주시면 됩니다.`;
    }
    
    getWateringTips(potSize, humidity, season) {
        const tips = [];
        
        if (humidity < 40) {
            tips.push('실내가 건조하니 물을 조금 더 자주 주세요.');
        }
        
        if (season === 'winter') {
            tips.push('겨울철에는 성장이 느리므로 과습에 주의하세요.');
        }
        
        if (potSize === 'small') {
            tips.push('작은 화분은 물이 빨리 마르니 토양 상태를 자주 확인하세요.');
        }
        
        tips.push('물을 줄 때는 화분 밑으로 물이 나올 때까지 충분히 주세요.');
        tips.push('토양 표면 2-3cm가 마르면 물주기 신호입니다.');
        
        return tips;
    }
    
    setupFertilizerCalculator(container) {
        container.innerHTML = `
            <h4>비료 계산기</h4>
            <div class="calculator-form">
                <div class="form-group">
                    <label>식물 종류:</label>
                    <select id="plant-type">
                        <option value="flowering">꽃식물</option>
                        <option value="foliage">관엽식물</option>
                        <option value="succulent">다육식물</option>
                        <option value="herb">허브</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>성장 단계:</label>
                    <select id="growth-stage">
                        <option value="seedling">새싹/어린 식물</option>
                        <option value="growing">성장기</option>
                        <option value="mature">성숙기</option>
                        <option value="dormant">휴면기</option>
                    </select>
                </div>
                <button class="calculate-btn">계산하기</button>
                <div class="result"></div>
            </div>
        `;
        
        this.attachFertilizerEvents(container);
    }
    
    attachFertilizerEvents(container) {
        const calculateBtn = container.querySelector('.calculate-btn');
        const result = container.querySelector('.result');
        
        calculateBtn.addEventListener('click', () => {
            const plantType = container.querySelector('#plant-type').value;
            const growthStage = container.querySelector('#growth-stage').value;
            
            const fertilizerSchedule = this.calculateFertilizerSchedule(plantType, growthStage);
            
            result.innerHTML = `
                <div class="calculation-result">
                    <h5>권장 시비 계획</h5>
                    <div class="result-value">한 달에 ${fertilizerSchedule.frequency}번</div>
                    <div class="result-details">
                        <p><strong>비료 종류:</strong> ${fertilizerSchedule.type}</p>
                        <p><strong>농도:</strong> ${fertilizerSchedule.concentration}</p>
                        <div class="fertilizer-tips">
                            <h6>시비 팁:</h6>
                            <ul>
                                ${fertilizerSchedule.tips.map(tip => `<li>${tip}</li>`).join('')}
                            </ul>
                        </div>
                    </div>
                </div>
            `;
        });
    }
    
    calculateFertilizerSchedule(plantType, growthStage) {
        const schedules = {
            flowering: {
                seedling: { frequency: 1, type: '질소 중심 액비', concentration: '1/4 농도' },
                growing: { frequency: 2, type: '균형잡힌 NPK 비료', concentration: '1/2 농도' },
                mature: { frequency: 2, type: '인산 중심 비료', concentration: '표준 농도' },
                dormant: { frequency: 0, type: '시비 중단', concentration: '-' }
            },
            foliage: {
                seedling: { frequency: 1, type: '질소 중심 액비', concentration: '1/4 농도' },
                growing: { frequency: 2, type: '질소 중심 비료', concentration: '1/2 농도' },
                mature: { frequency: 1, type: '질소 중심 비료', concentration: '표준 농도' },
                dormant: { frequency: 0, type: '시비 중단', concentration: '-' }
            },
            succulent: {
                seedling: { frequency: 1, type: '다육식물 전용 비료', concentration: '1/4 농도' },
                growing: { frequency: 1, type: '다육식물 전용 비료', concentration: '1/2 농도' },
                mature: { frequency: 1, type: '다육식물 전용 비료', concentration: '1/2 농도' },
                dormant: { frequency: 0, type: '시비 중단', concentration: '-' }
            },
            herb: {
                seedling: { frequency: 1, type: '유기질 액비', concentration: '1/4 농도' },
                growing: { frequency: 2, type: '유기질 비료', concentration: '1/2 농도' },
                mature: { frequency: 1, type: '유기질 비료', concentration: '표준 농도' },
                dormant: { frequency: 0, type: '시비 중단', concentration: '-' }
            }
        };
        
        const schedule = schedules[plantType][growthStage];
        
        return {
            ...schedule,
            tips: this.getFertilizerTips(plantType, growthStage)
        };
    }
    
    getFertilizerTips(plantType, growthStage) {
        const tips = [];
        
        if (growthStage === 'seedling') {
            tips.push('어린 식물은 약한 농도로 시작하세요.');
            tips.push('과도한 비료는 뿌리를 손상시킬 수 있습니다.');
        }
        
        if (growthStage === 'dormant') {
            tips.push('휴면기에는 비료를 중단하고 물도 적게 주세요.');
            tips.push('봄이 되면 새로운 성장이 시작됩니다.');
        }
        
        if (plantType === 'succulent') {
            tips.push('다육식물은 과비를 싫어하므로 적게 주세요.');
            tips.push('성장기인 봄-가을에만 시비하세요.');
        }
        
        tips.push('비료는 물을 준 다음날 주는 것이 좋습니다.');
        tips.push('액체 비료는 물에 희석해서 사용하세요.');
        
        return tips;
    }
    
    addCalculatorStyles() {
        const style = document.createElement('style');
        style.textContent = `
            .care-calculator {
                background: var(--bg-light);
                padding: 24px;
                border-radius: 12px;
                margin: 16px 0;
            }
            
            .care-calculator h4 {
                color: var(--primary-color);
                margin-bottom: 20px;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .care-calculator h4::before {
                content: '🧮';
                font-size: 20px;
            }
            
            .calculator-form {
                display: flex;
                flex-direction: column;
                gap: 16px;
            }
            
            .form-group {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }
            
            .form-group label {
                font-weight: 500;
                color: var(--text-color);
            }
            
            .form-group select,
            .form-group input {
                padding: 8px 12px;
                border: 1px solid var(--border-color);
                border-radius: 6px;
                font-size: 14px;
            }
            
            .form-group input[type="range"] {
                padding: 0;
            }
            
            .range-value {
                color: var(--primary-color);
                font-weight: 500;
                font-size: 16px;
            }
            
            .calculate-btn {
                background: var(--primary-color);
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 6px;
                cursor: pointer;
                font-weight: 500;
                transition: background 0.3s ease;
            }
            
            .calculate-btn:hover {
                background: var(--primary-dark);
            }
            
            .calculation-result {
                background: white;
                padding: 20px;
                border-radius: 8px;
                border: 1px solid var(--border-color);
                margin-top: 16px;
            }
            
            .calculation-result h5 {
                color: var(--primary-color);
                margin-bottom: 12px;
            }
            
            .result-value {
                font-size: 24px;
                font-weight: bold;
                color: var(--success-color);
                margin-bottom: 16px;
            }
            
            .result-details p {
                margin: 8px 0;
            }
            
            .result-details ul {
                padding-left: 20px;
                margin: 8px 0;
            }
            
            .result-details li {
                margin: 4px 0;
                color: var(--text-light);
            }
            
            .fertilizer-tips h6 {
                color: var(--primary-color);
                margin: 12px 0 8px 0;
            }
        `;
        document.head.appendChild(style);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize plant search filter (new comprehensive system)
    const plantsPage = document.querySelector('.plants-page');
    if (plantsPage) {
        new PlantSearchFilter();
        
        // Initialize gallery if present
        const galleryContainer = document.querySelector('.plant-gallery');
        if (galleryContainer) {
            new PlantGallery(galleryContainer);
        }
        
        // Add plants page specific styles
        const plantsStyles = document.createElement('style');
        plantsStyles.textContent = `
            /* Plants page styles */
            .plant-filters {
                display: flex;
                gap: 16px;
                margin-bottom: 24px;
                flex-wrap: wrap;
                align-items: end;
            }
            
            .filter-group {
                display: flex;
                flex-direction: column;
                gap: 4px;
            }
            
            .filter-label {
                font-size: 14px;
                font-weight: 500;
                color: var(--text-color);
            }
            
            .filter-select {
                padding: 8px 12px;
                border: 1px solid var(--border-color);
                border-radius: 4px;
                font-size: 14px;
                min-width: 120px;
            }
            
            .plant-search-input {
                padding: 12px 16px;
                border: 1px solid var(--border-color);
                border-radius: 8px;
                font-size: 16px;
                width: 100%;
                max-width: 400px;
                margin-bottom: 16px;
            }
            
            .plants-loading {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 60px 20px;
                color: var(--text-light);
            }
            
            .loading-spinner {
                width: 40px;
                height: 40px;
                border: 4px solid var(--border-color);
                border-top: 4px solid var(--primary-color);
                border-radius: 50%;
                animation: spin 1s linear infinite;
                margin-bottom: 16px;
            }
            
            .plant-results-content {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 24px;
                margin-bottom: 32px;
            }
            
            .plant-results-content.list-view {
                grid-template-columns: 1fr;
            }
            
            .plant-card {
                background: white;
                border-radius: 12px;
                overflow: hidden;
                box-shadow: var(--shadow);
                transition: all 0.3s ease;
                border: 1px solid var(--border-color);
            }
            
            .plant-card:hover {
                transform: translateY(-4px);
                box-shadow: 0 8px 24px rgba(0,0,0,0.15);
            }
            
            .plant-image {
                position: relative;
                height: 200px;
                overflow: hidden;
            }
            
            .plant-image img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                transition: transform 0.3s ease;
            }
            
            .plant-card:hover .plant-image img {
                transform: scale(1.05);
            }
            
            .plant-overlay {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0,0,0,0.5);
                display: flex;
                align-items: center;
                justify-content: center;
                opacity: 0;
                transition: opacity 0.3s ease;
            }
            
            .plant-card:hover .plant-overlay {
                opacity: 1;
            }
            
            .btn-plant-details {
                padding: 8px 16px;
                background: white;
                color: var(--primary-color);
                border: none;
                border-radius: 20px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            
            .btn-plant-details:hover {
                background: var(--primary-color);
                color: white;
            }
            
            .plant-info {
                padding: 20px;
            }
            
            .plant-name {
                font-size: 18px;
                font-weight: 600;
                margin-bottom: 4px;
                color: var(--text-color);
            }
            
            .plant-scientific {
                font-size: 14px;
                color: var(--text-light);
                font-style: italic;
                margin-bottom: 12px;
            }
            
            .plant-meta {
                display: flex;
                gap: 8px;
                margin-bottom: 12px;
            }
            
            .plant-category, .plant-care {
                padding: 4px 8px;
                border-radius: 12px;
                font-size: 12px;
                font-weight: 500;
            }
            
            .plant-category {
                background: var(--bg-light);
                color: var(--text-color);
            }
            
            .plant-care.easy {
                background: #d4edda;
                color: #155724;
            }
            
            .plant-care.medium {
                background: #fff3cd;
                color: #856404;
            }
            
            .plant-care.hard {
                background: #f8d7da;
                color: #721c24;
            }
            
            .plant-description {
                font-size: 14px;
                color: var(--text-light);
                margin-bottom: 16px;
                line-height: 1.4;
            }
            
            .plant-features {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 12px;
                margin-bottom: 16px;
            }
            
            .feature {
                display: flex;
                flex-direction: column;
                gap: 2px;
            }
            
            .feature-label {
                font-size: 12px;
                color: var(--text-light);
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            .feature-value {
                font-size: 14px;
                font-weight: 500;
                color: var(--text-color);
            }
            
            .plant-actions {
                display: flex;
                gap: 8px;
            }
            
            .plant-favorite {
                flex: 1;
            }
            
            .plant-favorite.favorited {
                background: var(--danger-color);
                border-color: var(--danger-color);
                color: white;
            }
            
            .plant-care-calc {
                flex: 1;
            }
            
            /* Pagination */
            .pagination {
                display: flex;
                justify-content: center;
                align-items: center;
                gap: 8px;
                margin-top: 32px;
            }
            
            .pagination-btn {
                padding: 8px 12px;
                border: 1px solid var(--border-color);
                background: white;
                color: var(--text-color);
                border-radius: 4px;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            
            .pagination-btn:hover {
                background: var(--bg-light);
            }
            
            .pagination-btn.active {
                background: var(--primary-color);
                color: white;
                border-color: var(--primary-color);
            }
            
            .pagination-dots {
                padding: 8px 4px;
                color: var(--text-light);
            }
            
            /* Modal styles */
            .plant-details-modal .modal-content,
            .care-calculator-modal .modal-content {
                background: white;
                border-radius: 12px;
                max-width: 800px;
                width: 90%;
                max-height: 90vh;
                overflow: hidden;
                box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            }
            
            .modal-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 20px 24px;
                border-bottom: 1px solid var(--border-color);
            }
            
            .modal-close {
                background: none;
                border: none;
                font-size: 24px;
                cursor: pointer;
                padding: 4px;
                border-radius: 4px;
            }
            
            .modal-close:hover {
                background: var(--bg-light);
            }
            
            .modal-body {
                padding: 24px;
                max-height: calc(90vh - 100px);
                overflow-y: auto;
            }
            
            .plant-details-content {
                display: grid;
                grid-template-columns: 300px 1fr;
                gap: 24px;
            }
            
            .plant-details-image img {
                width: 100%;
                height: 300px;
                object-fit: cover;
                border-radius: 8px;
            }
            
            .plant-details-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            
            .plant-details-table td {
                padding: 8px 0;
                border-bottom: 1px solid var(--border-color);
            }
            
            .plant-details-table td:first-child {
                font-weight: 500;
                color: var(--text-color);
                width: 120px;
            }
            
            .plant-details-table td:last-child {
                color: var(--text-light);
            }
            
            .care-calculator-form {
                display: flex;
                flex-direction: column;
                gap: 16px;
            }
            
            .care-results {
                margin-top: 24px;
                padding-top: 24px;
                border-top: 1px solid var(--border-color);
            }
            
            .care-recommendation {
                margin-bottom: 16px;
                padding: 16px;
                background: var(--bg-light);
                border-radius: 8px;
            }
            
            .care-recommendation h5 {
                margin-bottom: 8px;
                color: var(--primary-color);
            }
            
            .care-recommendation p {
                margin: 0;
                color: var(--text-color);
                line-height: 1.4;
            }
            
            /* Responsive adjustments */
            @media (max-width: 768px) {
                .plant-filters {
                    flex-direction: column;
                    gap: 12px;
                }
                
                .filter-select {
                    min-width: 100%;
                }
                
                .plant-results-content {
                    grid-template-columns: 1fr;
                    gap: 16px;
                }
                
                .plant-details-content {
                    grid-template-columns: 1fr;
                    gap: 16px;
                }
                
                .plant-details-image img {
                    height: 200px;
                }
                
                .plant-actions {
                    flex-direction: column;
                }
            }
        `;
        document.head.appendChild(plantsStyles);
    }
    
    // Legacy support: Initialize plant gallery and calculator
    new PlantGallery();
    new PlantCareCalculator();
    
    // Enhanced filter functionality
    const filterCheckboxes = document.querySelectorAll('.filter-option input[type="checkbox"]');
    const plantCards = document.querySelectorAll('.plant-card');
    const searchInput = document.querySelector('.search-input');
    const categorySelect = document.querySelector('.search-select');

    // Advanced filter and search system
    const plantFilterSystem = {
        activeFilters: {
            type: [],
            bloom: [],
            difficulty: [],
            size: [],
            light: [],
            water: []
        },
        
        init() {
            this.setupAdvancedFilters();
            this.setupSortingOptions();
            this.setupViewToggle();
            this.addFilterStyles();
        },
        
        setupAdvancedFilters() {
            // Create filter panel if it doesn't exist
            let filterPanel = document.querySelector('.advanced-filters');
            if (!filterPanel) {
                filterPanel = document.createElement('div');
                filterPanel.className = 'advanced-filters';
                filterPanel.innerHTML = this.createFilterPanelHTML();
                
                const searchContainer = document.querySelector('.search-container') || document.querySelector('.plants-header');
                if (searchContainer) {
                    searchContainer.appendChild(filterPanel);
                }
            }
            
            this.attachFilterEvents();
        },
        
        createFilterPanelHTML() {
            return `
                <div class="filter-toggle">
                    <button class="btn-filter-toggle">🔍 고급 검색</button>
                </div>
                <div class="filter-panel" style="display: none;">
                    <div class="filter-groups">
                        <div class="filter-group">
                            <h5>식물 종류</h5>
                            <label><input type="checkbox" name="type" value="flowering"> 꽃식물</label>
                            <label><input type="checkbox" name="type" value="foliage"> 관엽식물</label>
                            <label><input type="checkbox" name="type" value="succulent"> 다육식물</label>
                            <label><input type="checkbox" name="type" value="herb"> 허브</label>
                            <label><input type="checkbox" name="type" value="tree"> 나무</label>
                        </div>
                        <div class="filter-group">
                            <h5>개화시기</h5>
                            <label><input type="checkbox" name="bloom" value="spring"> 봄</label>
                            <label><input type="checkbox" name="bloom" value="summer"> 여름</label>
                            <label><input type="checkbox" name="bloom" value="autumn"> 가을</label>
                            <label><input type="checkbox" name="bloom" value="winter"> 겨울</label>
                            <label><input type="checkbox" name="bloom" value="year-round"> 연중</label>
                        </div>
                        <div class="filter-group">
                            <h5>키우기 난이도</h5>
                            <label><input type="checkbox" name="difficulty" value="easy"> 쉬움</label>
                            <label><input type="checkbox" name="difficulty" value="medium"> 보통</label>
                            <label><input type="checkbox" name="difficulty" value="hard"> 어려움</label>
                        </div>
                        <div class="filter-group">
                            <h5>크기</h5>
                            <label><input type="checkbox" name="size" value="small"> 소형 (30cm 이하)</label>
                            <label><input type="checkbox" name="size" value="medium"> 중형 (30-100cm)</label>
                            <label><input type="checkbox" name="size" value="large"> 대형 (100cm 이상)</label>
                        </div>
                        <div class="filter-group">
                            <h5>광조건</h5>
                            <label><input type="checkbox" name="light" value="full-sun"> 직사광선</label>
                            <label><input type="checkbox" name="light" value="partial-sun"> 반음지</label>
                            <label><input type="checkbox" name="light" value="shade"> 음지</label>
                        </div>
                        <div class="filter-group">
                            <h5>물주기</h5>
                            <label><input type="checkbox" name="water" value="frequent"> 자주 (2-3일)</label>
                            <label><input type="checkbox" name="water" value="moderate"> 보통 (5-7일)</label>
                            <label><input type="checkbox" name="water" value="minimal"> 적게 (10일 이상)</label>
                        </div>
                    </div>
                    <div class="filter-actions">
                        <button class="btn-clear-filters">필터 초기화</button>
                        <button class="btn-apply-filters">적용</button>
                    </div>
                </div>
            `;
        },
        
        attachFilterEvents() {
            const toggleBtn = document.querySelector('.btn-filter-toggle');
            const filterPanel = document.querySelector('.filter-panel');
            const clearBtn = document.querySelector('.btn-clear-filters');
            const applyBtn = document.querySelector('.btn-apply-filters');
            const filterInputs = document.querySelectorAll('.filter-panel input[type="checkbox"]');
            
            toggleBtn?.addEventListener('click', () => {
                const isVisible = filterPanel.style.display !== 'none';
                filterPanel.style.display = isVisible ? 'none' : 'block';
                toggleBtn.textContent = isVisible ? '🔍 고급 검색' : '✕ 검색 닫기';
            });
            
            clearBtn?.addEventListener('click', () => {
                filterInputs.forEach(input => input.checked = false);
                this.clearAllFilters();
                this.applyFilters();
            });
            
            applyBtn?.addEventListener('click', () => {
                this.collectFilters();
                this.applyFilters();
            });
            
            // Real-time filtering
            filterInputs.forEach(input => {
                input.addEventListener('change', utils.debounce(() => {
                    this.collectFilters();
                    this.applyFilters();
                }, 300));
            });
        },
        
        collectFilters() {
            Object.keys(this.activeFilters).forEach(key => {
                this.activeFilters[key] = [];
            });
            
            const checkedInputs = document.querySelectorAll('.filter-panel input[type="checkbox"]:checked');
            checkedInputs.forEach(input => {
                const filterType = input.name;
                if (this.activeFilters[filterType]) {
                    this.activeFilters[filterType].push(input.value);
                }
            });
        },
        
        clearAllFilters() {
            Object.keys(this.activeFilters).forEach(key => {
                this.activeFilters[key] = [];
            });
        },
        
        applyFilters() {
            const searchTerm = searchInput?.value.toLowerCase() || '';
            const selectedCategory = categorySelect?.value || '';
            let visibleCount = 0;
            
            plantCards.forEach(card => {
                let shouldShow = this.cardMatchesFilters(card, searchTerm, selectedCategory);
                
                if (shouldShow) {
                    card.style.display = 'block';
                    visibleCount++;
                    card.classList.add('fade-in');
                } else {
                    card.style.display = 'none';
                    card.classList.remove('fade-in');
                }
            });
            
            this.updateResultsCount(visibleCount);
        },
        
        cardMatchesFilters(card, searchTerm, selectedCategory) {
            // Text search
            const plantName = card.querySelector('.plant-name')?.textContent.toLowerCase() || '';
            const plantDescription = card.querySelector('.plant-description')?.textContent.toLowerCase() || '';
            const matchesSearch = !searchTerm || plantName.includes(searchTerm) || plantDescription.includes(searchTerm);
            
            // Category filter
            const plantCategory = card.dataset.category?.toLowerCase() || '';
            const matchesCategory = !selectedCategory || plantCategory === selectedCategory;
            
            // Advanced filters (check data attributes)
            const matchesAdvancedFilters = this.checkAdvancedFilters(card);
            
            return matchesSearch && matchesCategory && matchesAdvancedFilters;
        },
        
        checkAdvancedFilters(card) {
            // If no filters are active, show all cards
            const hasActiveFilters = Object.values(this.activeFilters).some(arr => arr.length > 0);
            if (!hasActiveFilters) return true;
            
            // Check each filter category
            for (const [filterType, values] of Object.entries(this.activeFilters)) {
                if (values.length === 0) continue;
                
                const cardValue = card.dataset[filterType] || '';
                const cardValues = cardValue.split(',').map(v => v.trim());
                
                // Check if card matches any of the selected values for this filter type
                const matches = values.some(value => cardValues.includes(value));
                if (!matches) return false;
            }
            
            return true;
        },
        
        updateResultsCount(count) {
            let resultsInfo = document.querySelector('.results-info');
            if (!resultsInfo) {
                resultsInfo = document.createElement('div');
                resultsInfo.className = 'results-info';
                const plantsContainer = document.querySelector('.plants-grid') || document.querySelector('.plants-container');
                if (plantsContainer) {
                    plantsContainer.parentNode.insertBefore(resultsInfo, plantsContainer);
                }
            }
            
            resultsInfo.textContent = `${count}개의 식물을 찾았습니다.`;
        },
        
        setupSortingOptions() {
            const sortContainer = document.createElement('div');
            sortContainer.className = 'sort-options';
            sortContainer.innerHTML = `
                <label for="sort-select">정렬:</label>
                <select id="sort-select">
                    <option value="name">이름순</option>
                    <option value="difficulty-easy">키우기 쉬운 순</option>
                    <option value="difficulty-hard">키우기 어려운 순</option>
                    <option value="size-small">크기 작은 순</option>
                    <option value="size-large">크기 큰 순</option>
                    <option value="popular">인기순</option>
                </select>
            `;
            
            const advancedFilters = document.querySelector('.advanced-filters');
            if (advancedFilters) {
                advancedFilters.appendChild(sortContainer);
            }
            
            const sortSelect = sortContainer.querySelector('#sort-select');
            sortSelect.addEventListener('change', (e) => {
                this.sortPlants(e.target.value);
            });
        },
        
        sortPlants(sortType) {
            const plantsGrid = document.querySelector('.plants-grid');
            if (!plantsGrid) return;
            
            const cardsArray = Array.from(plantCards);
            
            cardsArray.sort((a, b) => {
                switch (sortType) {
                    case 'name':
                        const nameA = a.querySelector('.plant-name')?.textContent || '';
                        const nameB = b.querySelector('.plant-name')?.textContent || '';
                        return nameA.localeCompare(nameB, 'ko');
                        
                    case 'difficulty-easy':
                        return this.getDifficultyScore(a) - this.getDifficultyScore(b);
                        
                    case 'difficulty-hard':
                        return this.getDifficultyScore(b) - this.getDifficultyScore(a);
                        
                    case 'size-small':
                        return this.getSizeScore(a) - this.getSizeScore(b);
                        
                    case 'size-large':
                        return this.getSizeScore(b) - this.getSizeScore(a);
                        
                    case 'popular':
                        return Math.random() - 0.5; // Random for demo
                        
                    default:
                        return 0;
                }
            });
            
            // Reappend sorted cards
            cardsArray.forEach(card => {
                plantsGrid.appendChild(card);
            });
        },
        
        getDifficultyScore(card) {
            const difficulty = card.dataset.difficulty || 'medium';
            const scores = { easy: 1, medium: 2, hard: 3 };
            return scores[difficulty] || 2;
        },
        
        getSizeScore(card) {
            const size = card.dataset.size || 'medium';
            const scores = { small: 1, medium: 2, large: 3 };
            return scores[size] || 2;
        },
        
        setupViewToggle() {
            const viewToggle = document.createElement('div');
            viewToggle.className = 'view-toggle';
            viewToggle.innerHTML = `
                <button class="view-btn active" data-view="grid">⊞ 그리드</button>
                <button class="view-btn" data-view="list">☰ 리스트</button>
            `;
            
            const sortOptions = document.querySelector('.sort-options');
            if (sortOptions) {
                sortOptions.appendChild(viewToggle);
            }
            
            viewToggle.addEventListener('click', (e) => {
                if (e.target.classList.contains('view-btn')) {
                    const viewType = e.target.dataset.view;
                    
                    // Update active button
                    viewToggle.querySelectorAll('.view-btn').forEach(btn => {
                        btn.classList.toggle('active', btn === e.target);
                    });
                    
                    // Update grid class
                    const plantsGrid = document.querySelector('.plants-grid');
                    if (plantsGrid) {
                        plantsGrid.className = viewType === 'list' ? 'plants-list' : 'plants-grid';
                    }
                }
            });
        },
        
        addFilterStyles() {
            const style = document.createElement('style');
            style.textContent = `
                .advanced-filters {
                    margin: 20px 0;
                    border: 1px solid var(--border-color);
                    border-radius: 8px;
                    overflow: hidden;
                }
                
                .filter-toggle {
                    background: var(--bg-light);
                    padding: 12px 16px;
                    border-bottom: 1px solid var(--border-color);
                }
                
                .btn-filter-toggle {
                    background: none;
                    border: none;
                    color: var(--primary-color);
                    cursor: pointer;
                    font-weight: 500;
                    font-size: 14px;
                }
                
                .filter-panel {
                    padding: 20px;
                    background: white;
                }
                
                .filter-groups {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 20px;
                    margin-bottom: 20px;
                }
                
                .filter-group h5 {
                    color: var(--primary-color);
                    margin-bottom: 12px;
                    font-size: 14px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                
                .filter-group label {
                    display: block;
                    margin-bottom: 8px;
                    font-size: 14px;
                    cursor: pointer;
                    padding: 4px 0;
                }
                
                .filter-group input[type="checkbox"] {
                    margin-right: 8px;
                    accent-color: var(--primary-color);
                }
                
                .filter-actions {
                    display: flex;
                    gap: 12px;
                    justify-content: flex-end;
                }
                
                .btn-clear-filters,
                .btn-apply-filters {
                    padding: 8px 16px;
                    border: 1px solid var(--primary-color);
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 14px;
                    transition: all 0.3s ease;
                }
                
                .btn-clear-filters {
                    background: white;
                    color: var(--primary-color);
                }
                
                .btn-clear-filters:hover {
                    background: var(--bg-light);
                }
                
                .btn-apply-filters {
                    background: var(--primary-color);
                    color: white;
                }
                
                .btn-apply-filters:hover {
                    background: var(--primary-dark);
                }
                
                .results-info {
                    color: var(--text-light);
                    font-size: 14px;
                    margin: 16px 0;
                    text-align: right;
                }
                
                .sort-options {
                    display: flex;
                    align-items: center;
                    gap: 16px;
                    padding: 16px 20px;
                    background: var(--bg-light);
                    border-top: 1px solid var(--border-color);
                    font-size: 14px;
                }
                
                .sort-options select {
                    padding: 4px 8px;
                    border: 1px solid var(--border-color);
                    border-radius: 4px;
                    font-size: 14px;
                }
                
                .view-toggle {
                    display: flex;
                    gap: 4px;
                    margin-left: auto;
                }
                
                .view-btn {
                    padding: 6px 12px;
                    border: 1px solid var(--border-color);
                    background: white;
                    cursor: pointer;
                    font-size: 12px;
                    transition: all 0.3s ease;
                }
                
                .view-btn:first-child {
                    border-radius: 4px 0 0 4px;
                }
                
                .view-btn:last-child {
                    border-radius: 0 4px 4px 0;
                    border-left: none;
                }
                
                .view-btn.active {
                    background: var(--primary-color);
                    color: white;
                    border-color: var(--primary-color);
                }
                
                .view-btn:hover:not(.active) {
                    background: var(--bg-light);
                }
                
                .plants-list .plant-card {
                    display: flex;
                    margin-bottom: 16px;
                    padding: 16px;
                    border: 1px solid var(--border-color);
                    border-radius: 8px;
                }
                
                .plants-list .plant-image {
                    width: 120px;
                    height: 120px;
                    flex-shrink: 0;
                    margin-right: 16px;
                }
                
                .plants-list .plant-info {
                    flex: 1;
                }
                
                .fade-in {
                    animation: fadeInScale 0.3s ease;
                }
                
                @keyframes fadeInScale {
                    from {
                        opacity: 0;
                        transform: scale(0.95);
                    }
                    to {
                        opacity: 1;
                        transform: scale(1);
                    }
                }
                
                /* Gallery styles */
                .plant-gallery {
                    position: relative;
                    margin: 20px 0;
                }
                
                .gallery-thumbnails {
                    display: flex;
                    gap: 8px;
                    margin-top: 12px;
                    overflow-x: auto;
                    padding: 4px 0;
                }
                
                .gallery-thumbnail {
                    width: 60px;
                    height: 60px;
                    object-fit: cover;
                    border-radius: 4px;
                    cursor: pointer;
                    border: 2px solid transparent;
                    transition: all 0.3s ease;
                    opacity: 0.7;
                }
                
                .gallery-thumbnail.active {
                    border-color: var(--primary-color);
                    opacity: 1;
                }
                
                .gallery-thumbnail:hover {
                    opacity: 1;
                    transform: scale(1.05);
                }
                
                .gallery-nav {
                    position: absolute;
                    top: 50%;
                    transform: translateY(-50%);
                    background: rgba(0, 0, 0, 0.5);
                    color: white;
                    border: none;
                    width: 40px;
                    height: 40px;
                    border-radius: 50%;
                    cursor: pointer;
                    font-size: 18px;
                    transition: all 0.3s ease;
                    z-index: 10;
                }
                
                .gallery-nav:hover {
                    background: rgba(0, 0, 0, 0.7);
                    transform: translateY(-50%) scale(1.1);
                }
                
                .gallery-prev {
                    left: 10px;
                }
                
                .gallery-next {
                    right: 10px;
                }
                
                .gallery-lightbox {
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0, 0, 0, 0.9);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 10000;
                }
                
                .gallery-lightbox .lightbox-content {
                    position: relative;
                    max-width: 90vw;
                    max-height: 90vh;
                }
                
                .gallery-lightbox .lightbox-image {
                    max-width: 100%;
                    max-height: 100%;
                    border-radius: 8px;
                }
                
                .gallery-lightbox .lightbox-close,
                .gallery-lightbox .lightbox-prev,
                .gallery-lightbox .lightbox-next {
                    position: absolute;
                    background: rgba(255, 255, 255, 0.9);
                    color: black;
                    border: none;
                    width: 40px;
                    height: 40px;
                    border-radius: 50%;
                    cursor: pointer;
                    font-size: 20px;
                    transition: all 0.3s ease;
                }
                
                .gallery-lightbox .lightbox-close {
                    top: -15px;
                    right: -15px;
                }
                
                .gallery-lightbox .lightbox-prev {
                    left: -60px;
                    top: 50%;
                    transform: translateY(-50%);
                }
                
                .gallery-lightbox .lightbox-next {
                    right: -60px;
                    top: 50%;
                    transform: translateY(-50%);
                }
                
                .gallery-lightbox .lightbox-counter {
                    position: absolute;
                    bottom: -40px;
                    left: 50%;
                    transform: translateX(-50%);
                    color: white;
                    font-size: 14px;
                }
                
                @media (max-width: 768px) {
                    .filter-groups {
                        grid-template-columns: 1fr;
                        gap: 16px;
                    }
                    
                    .sort-options {
                        flex-direction: column;
                        align-items: stretch;
                        gap: 12px;
                    }
                    
                    .view-toggle {
                        margin-left: 0;
                    }
                    
                    .gallery-lightbox .lightbox-prev,
                    .gallery-lightbox .lightbox-next {
                        position: fixed;
                        bottom: 20px;
                    }
                    
                    .gallery-lightbox .lightbox-prev {
                        left: 20px;
                    }
                    
                    .gallery-lightbox .lightbox-next {
                        right: 20px;
                    }
                }
            `;
            document.head.appendChild(style);
        }
    };
    
    // Initialize the filter system
    plantFilterSystem.init();
    
    // Legacy search functionality for backward compatibility
    function filterPlants() {
        plantFilterSystem.applyFilters();
    }

    function searchPlants() {
        plantFilterSystem.applyFilters();
    }

    // Event listeners
    filterCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', filterPlants);
    });

    if (searchInput) {
        searchInput.addEventListener('input', debounce(searchPlants, 300));
    }

    if (categorySelect) {
        categorySelect.addEventListener('change', searchPlants);
    }

    // Plant card hover effects
    plantCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.querySelector('.plant-image img')?.style?.setProperty('transform', 'scale(1.1)');
        });
        
        card.addEventListener('mouseleave', function() {
            this.querySelector('.plant-image img')?.style?.setProperty('transform', 'scale(1)');
        });

        // Click to view details
        card.addEventListener('click', function() {
            const plantName = this.querySelector('.plant-name')?.textContent;
            console.log('Plant selected:', plantName);
            // Here you could navigate to plant detail page
        });
    });

    // Pagination functionality
    const paginationLinks = document.querySelectorAll('.pagination a');
    paginationLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const page = this.textContent;
            
            // Update current page styling
            document.querySelector('.pagination .current')?.classList.remove('current');
            this.classList.add('current');
            
            // Load new page content (simplified)
            loadPage(page);
        });
    });

    // Load page function (placeholder)
    function loadPage(page) {
        console.log('Loading page:', page);
        showLoading();
        
        // Simulate API call
        setTimeout(() => {
            hideLoading();
            utils.showToast(`페이지 ${page}를 불러왔습니다.`, 'success');
        }, 1000);
    }

    // Debounce function for search
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Initialize page
    console.log('Plants page initialized with', plantCards.length, 'plants');
});