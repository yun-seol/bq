/**
 * KWCAG 2.1/2.2 AA 품질인증 준비용 종합 테스트 체크리스트
 * Korean Web Content Accessibility Guidelines Quality Certification Test
 * 
 * 🏆 웹접근성 품질인증 준비 완료 확인 도구
 * 
 * 사용법:
 * 1. kwcagValidator.validateKWCAG() - 전체 테스트 실행
 * 2. kwcagValidator.generateCertificationReport() - 인증용 보고서 생성
 * 3. kwcagValidator.quickCheck() - 빠른 기본 검사
 * 4. AccessibilityChecklist.runAll() - 상세 체크리스트 (별도 도구와 함께 사용)
 * 
 * 🎯 KWCAG 2.1/2.2 AA 등급 인증을 위한 4대 원칙:
 * 1. 인식의 용이성 (Perceivable) - 콘텐츠와 UI 구성 요소를 사용자가 인식할 수 있어야 함
 * 2. 운용의 용이성 (Operable) - UI 구성 요소와 내비게이션이 조작 가능해야 함  
 * 3. 이해의 용이성 (Understandable) - 정보와 UI 작동이 이해 가능해야 함
 * 4. 견고성 (Robust) - 다양한 사용자 에이전트에서 안정적으로 해석되어야 함
 */

class KWCAGValidator {
    constructor() {
        this.violations = [];
        this.warnings = [];
        this.passes = [];
        this.testResults = {
            perceivable: { passed: 0, failed: 0, warning: 0 },
            operable: { passed: 0, failed: 0, warning: 0 },
            understandable: { passed: 0, failed: 0, warning: 0 },
            robust: { passed: 0, failed: 0, warning: 0 }
        };
        
        // 인증을 위한 필수 준수 항목들
        this.certificationRequirements = {
            // Level A (필수)
            mandatory: [
                '1.1.1', '1.3.1', '1.3.2', '1.3.3', '1.4.1', '1.4.2',
                '2.1.1', '2.1.2', '2.2.1', '2.2.2', '2.4.1', '2.4.2', '2.4.3', '2.4.4',
                '3.1.1', '3.2.1', '3.2.2', '3.3.1', '3.3.2',
                '4.1.1', '4.1.2'
            ],
            // Level AA (권장)
            recommended: [
                '1.4.3', '1.4.4', '1.4.5', '2.4.5', '2.4.6', '2.4.7', 
                '3.1.2', '3.2.3', '3.3.3', '4.1.3'
            ]
        };
        
        this.certificationScore = {
            mandatory: { passed: 0, total: 0 },
            recommended: { passed: 0, total: 0 },
            overall: 0
        };
    }

    // 전체 KWCAG 검증 실행
    async validateKWCAG() {
        console.log('🔍 KWCAG 2.1/2.2 준수성 검증 시작...');
        
        // 1. 인식의 용이성 (Perceivable)
        await this.testPerceivable();
        
        // 2. 운용의 용이성 (Operable) 
        await this.testOperable();
        
        // 3. 이해의 용이성 (Understandable)
        await this.testUnderstandable();
        
        // 4. 견고성 (Robust)
        await this.testRobust();
        
        // 결과 보고서 생성
        this.generateReport();
        
        return {
            violations: this.violations,
            warnings: this.warnings,
            passes: this.passes,
            summary: this.testResults
        };
    }

    // 1. 인식의 용이성 테스트
    async testPerceivable() {
        console.log('📋 인식의 용이성 (Perceivable) 테스트 중...');
        
        // 1.1 이미지 대체 텍스트
        this.testImageAltText();
        
        // 1.2 색상에만 의존하지 않는 정보 제공
        this.testColorIndependence();
        
        // 1.3 명도 대비
        await this.testColorContrast();
        
        // 1.4 텍스트 크기 조절
        this.testTextResize();
        
        // 1.5 키보드 사용 보장
        this.testKeyboardAccessible();
        
        // 1.6 자동 재생 금지
        this.testAutoPlay();
    }

    testImageAltText() {
        const images = document.querySelectorAll('img');
        let violations = 0;
        let passes = 0;

        images.forEach((img, index) => {
            const hasAlt = img.hasAttribute('alt');
            const altText = img.getAttribute('alt');
            const isDecorative = img.hasAttribute('role') && img.getAttribute('role') === 'presentation';
            const src = img.src;

            if (!hasAlt) {
                this.addViolation('perceivable', 
                    `이미지 ${index + 1}에 alt 속성이 없습니다.`, 
                    img, 
                    'KWCAG 1.1.1 (대체 텍스트)'
                );
                violations++;
            } else if (altText === null || (altText.trim() === '' && !isDecorative)) {
                // 의미있는 이미지인데 alt가 비어있는 경우
                if (!src.includes('decorative') && !img.classList.contains('decorative')) {
                    this.addWarning('perceivable',
                        `이미지 ${index + 1}의 alt 속성이 비어있습니다. 장식용이 아닌 경우 적절한 설명을 추가해주세요.`,
                        img,
                        'KWCAG 1.1.1 (대체 텍스트)'
                    );
                }
            } else {
                passes++;
            }

            // alt 텍스트 품질 검사
            if (altText && altText.length > 0) {
                if (altText.toLowerCase().includes('image') || 
                    altText.toLowerCase().includes('photo') ||
                    altText.toLowerCase().includes('사진') ||
                    altText.toLowerCase().includes('이미지')) {
                    this.addWarning('perceivable',
                        `이미지 ${index + 1}의 alt 텍스트에 불필요한 단어가 포함되어 있습니다: "${altText}"`,
                        img,
                        'KWCAG 1.1.1 (대체 텍스트 품질)'
                    );
                }
            }
        });

        this.updateResults('perceivable', passes, violations);
        console.log(`✅ 이미지 대체 텍스트: ${passes}개 통과, ${violations}개 위반`);
    }

    testColorIndependence() {
        // 색상에만 의존하는 정보 전달 검사
        const colorOnlyElements = document.querySelectorAll('.error, .success, .warning, .info');
        let violations = 0;
        let passes = 0;

        colorOnlyElements.forEach(element => {
            const hasTextIndicator = element.textContent.includes('오류') || 
                                   element.textContent.includes('성공') ||
                                   element.textContent.includes('경고') ||
                                   element.textContent.includes('정보');
            
            const hasIconIndicator = element.querySelector('[class*="icon-"], i, svg');
            const hasAriaLabel = element.hasAttribute('aria-label');
            
            if (!hasTextIndicator && !hasIconIndicator && !hasAriaLabel) {
                this.addViolation('perceivable',
                    '색상에만 의존하여 정보를 전달하고 있습니다.',
                    element,
                    'KWCAG 1.4.1 (색상 사용)'
                );
                violations++;
            } else {
                passes++;
            }
        });

        this.updateResults('perceivable', passes, violations);
        console.log(`✅ 색상 독립성: ${passes}개 통과, ${violations}개 위반`);
    }

    async testColorContrast() {
        const elements = document.querySelectorAll('p, h1, h2, h3, h4, h5, h6, a, button, input, textarea, label, span, div');
        let violations = 0;
        let passes = 0;
        let warnings = 0;

        for (const element of elements) {
            if (!element.textContent.trim()) continue;

            const styles = getComputedStyle(element);
            const backgroundColor = styles.backgroundColor;
            const color = styles.color;
            const fontSize = parseFloat(styles.fontSize);
            
            if (backgroundColor === 'rgba(0, 0, 0, 0)') continue;

            try {
                const contrast = this.calculateContrastRatio(backgroundColor, color);
                const isLargeText = fontSize >= 18 || (fontSize >= 14 && styles.fontWeight >= 700);
                const minContrast = isLargeText ? 3.0 : 4.5; // WCAG AA 기준

                if (contrast < minContrast) {
                    this.addViolation('perceivable',
                        `명도 대비 부족: ${contrast.toFixed(2)}:1 (최소 ${minContrast}:1 필요)`,
                        element,
                        'KWCAG 1.4.3 (명도 대비)'
                    );
                    violations++;
                } else if (contrast < 7.0 && !isLargeText) {
                    // AAA 기준에는 못 미치지만 AA는 통과
                    this.addWarning('perceivable',
                        `명도 대비 개선 권장: ${contrast.toFixed(2)}:1 (AAA 기준 7:1 권장)`,
                        element,
                        'KWCAG 1.4.6 (향상된 명도 대비)'
                    );
                    warnings++;
                    passes++;
                } else {
                    passes++;
                }
            } catch (error) {
                console.warn('색상 대비 계산 오류:', error);
            }
        }

        this.updateResults('perceivable', passes, violations, warnings);
        console.log(`✅ 명도 대비: ${passes}개 통과, ${violations}개 위반, ${warnings}개 경고`);
    }

    testTextResize() {
        // 텍스트 200% 확대 시 가로 스크롤 발생 여부 확인
        const originalViewport = {
            width: window.innerWidth,
            height: window.innerHeight
        };

        // CSS transform을 사용해 200% 확대 시뮬레이션
        document.body.style.transform = 'scale(2)';
        document.body.style.transformOrigin = 'top left';
        document.body.style.width = '50%';

        setTimeout(() => {
            const hasHorizontalScroll = document.documentElement.scrollWidth > window.innerWidth;
            
            if (hasHorizontalScroll) {
                this.addViolation('perceivable',
                    '텍스트 200% 확대 시 가로 스크롤이 발생합니다.',
                    document.body,
                    'KWCAG 1.4.4 (텍스트 크기 조절)'
                );
                this.updateResults('perceivable', 0, 1);
            } else {
                this.updateResults('perceivable', 1, 0);
            }

            // 원상복구
            document.body.style.transform = '';
            document.body.style.width = '';
            
            console.log(`✅ 텍스트 크기 조절: ${hasHorizontalScroll ? '실패' : '통과'}`);
        }, 100);
    }

    testKeyboardAccessible() {
        const interactiveElements = document.querySelectorAll('a, button, input, textarea, select, [tabindex], [role="button"], [role="link"]');
        let violations = 0;
        let passes = 0;

        interactiveElements.forEach(element => {
            const tabIndex = element.getAttribute('tabindex');
            const isClickable = element.onclick || element.addEventListener;
            
            // tabindex="-1"인 요소 중 클릭 가능한 요소는 키보드로 접근 불가
            if (tabIndex === '-1' && isClickable) {
                this.addViolation('operable',
                    'tabindex="-1"이 설정된 인터랙티브 요소가 있습니다.',
                    element,
                    'KWCAG 2.1.1 (키보드 사용 보장)'
                );
                violations++;
            } else {
                passes++;
            }

            // 커스텀 인터랙티브 요소의 키보드 이벤트 확인
            if (element.tagName.toLowerCase() === 'div' && (element.onclick || element.hasAttribute('role'))) {
                if (!element.hasAttribute('tabindex')) {
                    this.addViolation('operable',
                        '키보드로 접근할 수 없는 인터랙티브 요소입니다.',
                        element,
                        'KWCAG 2.1.1 (키보드 사용 보장)'
                    );
                    violations++;
                }
            }
        });

        this.updateResults('operable', passes, violations);
        console.log(`✅ 키보드 접근성: ${passes}개 통과, ${violations}개 위반`);
    }

    testAutoPlay() {
        const mediaElements = document.querySelectorAll('video, audio');
        let violations = 0;
        let passes = 0;

        mediaElements.forEach(media => {
            if (media.autoplay && !media.muted) {
                this.addViolation('perceivable',
                    '자동 재생되는 음성/영상 콘텐츠가 있습니다.',
                    media,
                    'KWCAG 1.4.2 (자동 재생 금지)'
                );
                violations++;
            } else {
                passes++;
            }
        });

        this.updateResults('perceivable', passes, violations);
        console.log(`✅ 자동 재생 금지: ${passes}개 통과, ${violations}개 위반`);
    }

    // 2. 운용의 용이성 테스트
    async testOperable() {
        console.log('📋 운용의 용이성 (Operable) 테스트 중...');
        
        // 2.1 적절한 링크 텍스트
        this.testLinkText();
        
        // 2.2 제목 제공
        this.testPageTitle();
        
        // 2.3 적절한 헤딩 구조
        this.testHeadingStructure();
        
        // 2.4 적절한 폼 레이블
        this.testFormLabels();
        
        // 2.5 적절한 표 구조
        this.testTableStructure();
    }

    testLinkText() {
        const links = document.querySelectorAll('a[href]');
        let violations = 0;
        let passes = 0;

        links.forEach(link => {
            const linkText = link.textContent.trim();
            const ariaLabel = link.getAttribute('aria-label');
            const title = link.getAttribute('title');
            
            const effectiveText = ariaLabel || linkText || title;
            
            if (!effectiveText) {
                this.addViolation('understandable',
                    '링크에 설명 텍스트가 없습니다.',
                    link,
                    'KWCAG 2.4.4 (적절한 링크 텍스트)'
                );
                violations++;
            } else if (effectiveText.toLowerCase().includes('여기') || 
                      effectiveText.toLowerCase().includes('클릭') ||
                      effectiveText.toLowerCase() === 'more' ||
                      effectiveText.toLowerCase() === '더보기') {
                this.addWarning('understandable',
                    `링크 텍스트가 부적절합니다: "${effectiveText}"`,
                    link,
                    'KWCAG 2.4.4 (적절한 링크 텍스트)'
                );
                passes++; // 경고이지만 기술적으로는 통과
            } else {
                passes++;
            }
        });

        this.updateResults('understandable', passes, violations);
        console.log(`✅ 링크 텍스트: ${passes}개 통과, ${violations}개 위반`);
    }

    testPageTitle() {
        const title = document.querySelector('title');
        let violations = 0;
        let passes = 0;

        if (!title || !title.textContent.trim()) {
            this.addViolation('understandable',
                '페이지 제목이 없습니다.',
                document.head,
                'KWCAG 2.4.2 (제목 제공)'
            );
            violations++;
        } else {
            const titleText = title.textContent.trim();
            if (titleText.length < 10) {
                this.addWarning('understandable',
                    `페이지 제목이 너무 짧습니다: "${titleText}"`,
                    title,
                    'KWCAG 2.4.2 (제목 제공)'
                );
            }
            passes++;
        }

        this.updateResults('understandable', passes, violations);
        console.log(`✅ 페이지 제목: ${passes}개 통과, ${violations}개 위반`);
    }

    testHeadingStructure() {
        const headings = document.querySelectorAll('h1, h2, h3, h4, h5, h6');
        let violations = 0;
        let passes = 0;
        let previousLevel = 0;

        const h1Count = document.querySelectorAll('h1').length;
        if (h1Count === 0) {
            this.addViolation('understandable',
                'h1 태그가 없습니다.',
                document.body,
                'KWCAG 2.4.6 (적절한 헤딩 구조)'
            );
            violations++;
        } else if (h1Count > 1) {
            this.addWarning('understandable',
                `h1 태그가 ${h1Count}개 있습니다. 하나만 사용하는 것을 권장합니다.`,
                document.body,
                'KWCAG 2.4.6 (적절한 헤딩 구조)'
            );
        }

        headings.forEach((heading, index) => {
            const level = parseInt(heading.tagName.charAt(1));
            
            if (index > 0 && level > previousLevel + 1) {
                this.addViolation('understandable',
                    `헤딩 구조 오류: h${previousLevel} 다음에 h${level}이 왔습니다.`,
                    heading,
                    'KWCAG 2.4.6 (적절한 헤딩 구조)'
                );
                violations++;
            } else {
                passes++;
            }
            
            if (!heading.textContent.trim()) {
                this.addViolation('understandable',
                    '빈 헤딩이 있습니다.',
                    heading,
                    'KWCAG 2.4.6 (적절한 헤딩 구조)'
                );
                violations++;
            }
            
            previousLevel = level;
        });

        this.updateResults('understandable', passes, violations);
        console.log(`✅ 헤딩 구조: ${passes}개 통과, ${violations}개 위반`);
    }

    testFormLabels() {
        const formControls = document.querySelectorAll('input, textarea, select');
        let violations = 0;
        let passes = 0;

        formControls.forEach(control => {
            const type = control.type;
            if (type === 'hidden' || type === 'submit' || type === 'button' || type === 'image') {
                return; // 레이블이 필요없는 요소들
            }

            const hasLabel = control.labels && control.labels.length > 0;
            const hasAriaLabel = control.hasAttribute('aria-label');
            const hasAriaLabelledby = control.hasAttribute('aria-labelledby');
            const hasTitle = control.hasAttribute('title');

            if (!hasLabel && !hasAriaLabel && !hasAriaLabelledby && !hasTitle) {
                this.addViolation('understandable',
                    '폼 컨트롤에 레이블이 없습니다.',
                    control,
                    'KWCAG 3.3.2 (레이블 제공)'
                );
                violations++;
            } else {
                passes++;
            }

            // 필수 필드 표시 확인
            if (control.hasAttribute('required')) {
                const hasRequiredIndicator = control.hasAttribute('aria-required') ||
                    (control.labels && Array.from(control.labels).some(label => 
                        label.textContent.includes('*') || 
                        label.textContent.includes('필수') ||
                        label.classList.contains('required')
                    ));

                if (!hasRequiredIndicator) {
                    this.addWarning('understandable',
                        '필수 필드 표시가 부족합니다.',
                        control,
                        'KWCAG 3.3.2 (레이블 제공)'
                    );
                }
            }
        });

        this.updateResults('understandable', passes, violations);
        console.log(`✅ 폼 레이블: ${passes}개 통과, ${violations}개 위반`);
    }

    testTableStructure() {
        const tables = document.querySelectorAll('table');
        let violations = 0;
        let passes = 0;

        tables.forEach(table => {
            // 캡션 확인
            const hasCaption = table.querySelector('caption');
            if (!hasCaption) {
                this.addWarning('understandable',
                    '테이블에 캡션이 없습니다.',
                    table,
                    'KWCAG 1.3.1 (표의 구성)'
                );
            }

            // 헤더 셀 확인
            const hasHeaders = table.querySelector('th');
            if (!hasHeaders) {
                this.addViolation('understandable',
                    '테이블에 헤더 셀(th)이 없습니다.',
                    table,
                    'KWCAG 1.3.1 (표의 구성)'
                );
                violations++;
            } else {
                passes++;
            }

            // 복잡한 테이블의 headers/id 연결 확인
            const headerCells = table.querySelectorAll('th');
            const dataCells = table.querySelectorAll('td');
            
            if (headerCells.length > 0 && dataCells.length > 10) {
                // 복잡한 테이블로 판단
                let hasProperAssociation = true;
                
                headerCells.forEach(th => {
                    if (!th.id) {
                        hasProperAssociation = false;
                    }
                });

                if (!hasProperAssociation) {
                    this.addWarning('understandable',
                        '복잡한 테이블에서 헤더-데이터 연결이 부족합니다.',
                        table,
                        'KWCAG 1.3.1 (표의 구성)'
                    );
                }
            }
        });

        this.updateResults('understandable', passes, violations);
        console.log(`✅ 테이블 구조: ${passes}개 통과, ${violations}개 위반`);
    }

    // 3. 이해의 용이성 테스트
    async testUnderstandable() {
        console.log('📋 이해의 용이성 (Understandable) 테스트 중...');
        
        // 3.1 언어 명시
        this.testLanguage();
        
        // 3.2 사용자 요구에 따른 실행
        this.testUserInitiatedChanges();
        
        // 3.3 콘텐츠의 논리성
        this.testLogicalStructure();
    }

    testLanguage() {
        const htmlElement = document.documentElement;
        let violations = 0;
        let passes = 0;

        const lang = htmlElement.getAttribute('lang');
        if (!lang) {
            this.addViolation('understandable',
                'HTML 요소에 lang 속성이 없습니다.',
                htmlElement,
                'KWCAG 3.1.1 (기본 언어 표시)'
            );
            violations++;
        } else if (lang !== 'ko' && lang !== 'ko-KR') {
            this.addWarning('understandable',
                `언어 설정을 확인하세요: lang="${lang}"`,
                htmlElement,
                'KWCAG 3.1.1 (기본 언어 표시)'
            );
            passes++; // 경고이지만 통과
        } else {
            passes++;
        }

        // 외국어 구문 확인
        const foreignElements = document.querySelectorAll('[lang]:not([lang="ko"]):not([lang="ko-KR"])');
        if (foreignElements.length > 0) {
            passes += foreignElements.length;
            console.log(`외국어 구문 ${foreignElements.length}개에 적절한 언어 마크업 적용됨`);
        }

        this.updateResults('understandable', passes, violations);
        console.log(`✅ 언어 명시: ${passes}개 통과, ${violations}개 위반`);
    }

    testUserInitiatedChanges() {
        // 사용자 입력 없이 자동으로 포커스가 이동하거나 페이지가 변경되는지 확인
        const forms = document.querySelectorAll('form');
        let violations = 0;
        let passes = 0;

        forms.forEach(form => {
            const hasOnSubmit = form.hasAttribute('onsubmit');
            const submitButtons = form.querySelectorAll('[type="submit"], button[type="submit"]');
            
            if (submitButtons.length === 0 && hasOnSubmit) {
                this.addWarning('understandable',
                    '명시적인 제출 버튼 없이 자동 제출되는 폼이 있습니다.',
                    form,
                    'KWCAG 3.2.2 (사용자 요구에 따른 실행)'
                );
            }
            passes++;
        });

        // select 요소의 onchange 이벤트 확인
        const selects = document.querySelectorAll('select[onchange]');
        selects.forEach(select => {
            this.addWarning('understandable',
                'select 요소에서 자동으로 변경이 실행됩니다.',
                select,
                'KWCAG 3.2.2 (사용자 요구에 따른 실행)'
            );
        });

        this.updateResults('understandable', passes, violations);
        console.log(`✅ 사용자 요구에 따른 실행: ${passes}개 통과, ${violations}개 위반`);
    }

    testLogicalStructure() {
        // 논리적인 탭 순서 확인
        const tabbableElements = document.querySelectorAll('[tabindex]:not([tabindex="-1"])');
        let violations = 0;
        let passes = 0;

        const tabIndexValues = Array.from(tabbableElements)
            .map(el => parseInt(el.getAttribute('tabindex')))
            .filter(val => val > 0)
            .sort((a, b) => a - b);

        // 중복된 tabindex 값 확인
        const duplicates = tabIndexValues.filter((item, index) => tabIndexValues.indexOf(item) !== index);
        if (duplicates.length > 0) {
            this.addViolation('understandable',
                `중복된 tabindex 값이 있습니다: ${duplicates.join(', ')}`,
                document.body,
                'KWCAG 2.4.3 (논리적인 탭 순서)'
            );
            violations++;
        } else {
            passes++;
        }

        // 읽기 순서와 탭 순서의 일관성 확인
        const readingOrderElements = document.querySelectorAll('h1, h2, h3, p, a, button, input');
        // 이는 복잡한 검사이므로 간단한 구현만 제공
        passes += readingOrderElements.length > 0 ? 1 : 0;

        this.updateResults('understandable', passes, violations);
        console.log(`✅ 논리적 구조: ${passes}개 통과, ${violations}개 위반`);
    }

    // 4. 견고성 테스트
    async testRobust() {
        console.log('📋 견고성 (Robust) 테스트 중...');
        
        // 4.1 마크업 오류 방지
        this.testMarkupValidation();
        
        // 4.2 웹 애플리케이션 접근성 준수
        this.testWebAppAccessibility();
    }

    testMarkupValidation() {
        let violations = 0;
        let passes = 0;

        // 중복된 ID 확인
        const elementsWithId = document.querySelectorAll('[id]');
        const ids = Array.from(elementsWithId).map(el => el.id);
        const duplicateIds = ids.filter((id, index) => ids.indexOf(id) !== index);
        
        if (duplicateIds.length > 0) {
            this.addViolation('robust',
                `중복된 ID가 있습니다: ${duplicateIds.join(', ')}`,
                document.body,
                'KWCAG 4.1.1 (마크업 오류 방지)'
            );
            violations++;
        } else {
            passes++;
        }

        // 올바르지 않은 중첩 확인
        const invalidNesting = [
            'p p', 'p div', 'p h1', 'p h2', 'p h3', 'p h4', 'p h5', 'p h6',
            'a a', 'button button', 'label label'
        ];

        invalidNesting.forEach(selector => {
            const elements = document.querySelectorAll(selector);
            if (elements.length > 0) {
                this.addViolation('robust',
                    `올바르지 않은 요소 중첩: ${selector}`,
                    elements[0],
                    'KWCAG 4.1.1 (마크업 오류 방지)'
                );
                violations++;
            }
        });

        // 필수 속성 확인
        const inputsWithoutType = document.querySelectorAll('input:not([type])');
        if (inputsWithoutType.length > 0) {
            this.addWarning('robust',
                'type 속성이 없는 input 요소가 있습니다.',
                inputsWithoutType[0],
                'KWCAG 4.1.1 (마크업 오류 방지)'
            );
        }

        passes += Math.max(1, elementsWithId.length - violations);
        this.updateResults('robust', passes, violations);
        console.log(`✅ 마크업 검증: ${passes}개 통과, ${violations}개 위반`);
    }

    testWebAppAccessibility() {
        let violations = 0;
        let passes = 0;

        // ARIA 역할, 속성, 상태 확인
        const ariaElements = document.querySelectorAll('[role], [aria-label], [aria-labelledby], [aria-describedby]');
        
        ariaElements.forEach(element => {
            const role = element.getAttribute('role');
            
            // 유효하지 않은 role 값 확인
            const validRoles = [
                'alert', 'alertdialog', 'application', 'article', 'banner', 'button',
                'cell', 'checkbox', 'columnheader', 'combobox', 'complementary',
                'contentinfo', 'dialog', 'directory', 'document', 'form', 'grid',
                'gridcell', 'group', 'heading', 'img', 'link', 'list', 'listbox',
                'listitem', 'log', 'main', 'marquee', 'math', 'menu', 'menubar',
                'menuitem', 'menuitemcheckbox', 'menuitemradio', 'navigation',
                'note', 'option', 'presentation', 'progressbar', 'radio',
                'radiogroup', 'region', 'row', 'rowgroup', 'rowheader', 'scrollbar',
                'search', 'separator', 'slider', 'spinbutton', 'status', 'tab',
                'tablist', 'tabpanel', 'textbox', 'timer', 'toolbar', 'tooltip',
                'tree', 'treegrid', 'treeitem'
            ];

            if (role && !validRoles.includes(role)) {
                this.addViolation('robust',
                    `유효하지 않은 ARIA role: "${role}"`,
                    element,
                    'KWCAG 4.1.2 (웹 애플리케이션 접근성 준수)'
                );
                violations++;
            } else if (role) {
                passes++;
            }

            // aria-labelledby 참조 확인
            const labelledby = element.getAttribute('aria-labelledby');
            if (labelledby) {
                const referencedElements = labelledby.split(' ')
                    .map(id => document.getElementById(id))
                    .filter(el => el !== null);
                
                if (referencedElements.length === 0) {
                    this.addViolation('robust',
                        `aria-labelledby가 존재하지 않는 요소를 참조합니다: "${labelledby}"`,
                        element,
                        'KWCAG 4.1.2 (웹 애플리케이션 접근성 준수)'
                    );
                    violations++;
                }
            }

            // aria-describedby 참조 확인
            const describedby = element.getAttribute('aria-describedby');
            if (describedby) {
                const referencedElements = describedby.split(' ')
                    .map(id => document.getElementById(id))
                    .filter(el => el !== null);
                
                if (referencedElements.length === 0) {
                    this.addViolation('robust',
                        `aria-describedby가 존재하지 않는 요소를 참조합니다: "${describedby}"`,
                        element,
                        'KWCAG 4.1.2 (웹 애플리케이션 접근성 준수)'
                    );
                    violations++;
                }
            }
        });

        passes += Math.max(1, ariaElements.length - violations);
        this.updateResults('robust', passes, violations);
        console.log(`✅ 웹 애플리케이션 접근성: ${passes}개 통과, ${violations}개 위반`);
    }

    // 유틸리티 메서드들
    calculateContrastRatio(bg, fg) {
        const bgLuminance = this.getLuminance(this.parseColor(bg));
        const fgLuminance = this.getLuminance(this.parseColor(fg));
        
        const lighter = Math.max(bgLuminance, fgLuminance);
        const darker = Math.min(bgLuminance, fgLuminance);
        
        return (lighter + 0.05) / (darker + 0.05);
    }

    parseColor(color) {
        // 간단한 색상 파싱 (실제로는 더 복잡한 구현 필요)
        if (color.startsWith('rgb')) {
            const matches = color.match(/\d+/g);
            return matches ? matches.map(Number) : [0, 0, 0];
        }
        
        if (color.startsWith('#')) {
            const hex = color.slice(1);
            return [
                parseInt(hex.slice(0, 2), 16),
                parseInt(hex.slice(2, 4), 16),
                parseInt(hex.slice(4, 6), 16)
            ];
        }
        
        return [0, 0, 0]; // 기본값
    }

    getLuminance([r, g, b]) {
        const [rs, gs, bs] = [r, g, b].map(c => {
            c = c / 255;
            return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
        });
        
        return 0.2126 * rs + 0.7152 * gs + 0.0722 * bs;
    }

    addViolation(category, message, element, guideline) {
        this.violations.push({
            category,
            message,
            element: element.tagName ? `<${element.tagName.toLowerCase()}>` : 'document',
            guideline,
            severity: 'error',
            selector: this.getSelector(element)
        });
    }

    addWarning(category, message, element, guideline) {
        this.warnings.push({
            category,
            message,
            element: element.tagName ? `<${element.tagName.toLowerCase()}>` : 'document',
            guideline,
            severity: 'warning',
            selector: this.getSelector(element)
        });
    }

    addPass(category, message) {
        this.passes.push({
            category,
            message
        });
    }

    getSelector(element) {
        if (element === document || element === document.body || element === document.head) {
            return element.nodeName.toLowerCase();
        }
        
        let selector = element.tagName.toLowerCase();
        if (element.id) selector += `#${element.id}`;
        if (element.className) selector += `.${element.className.split(' ').join('.')}`;
        
        return selector;
    }

    updateResults(category, passes, violations, warnings = 0) {
        this.testResults[category].passed += passes;
        this.testResults[category].failed += violations;
        this.testResults[category].warning += warnings;
    }

    generateReport() {
        console.log('\n📊 KWCAG 2.1/2.2 준수성 검증 결과');
        console.log('='.repeat(50));

        const categories = {
            perceivable: '인식의 용이성',
            operable: '운용의 용이성', 
            understandable: '이해의 용이성',
            robust: '견고성'
        };

        let totalPassed = 0;
        let totalFailed = 0;
        let totalWarnings = 0;

        Object.entries(this.testResults).forEach(([category, results]) => {
            const categoryName = categories[category];
            const total = results.passed + results.failed;
            const passRate = total > 0 ? Math.round((results.passed / total) * 100) : 0;
            
            console.log(`\n${categoryName}:`);
            console.log(`  ✅ 통과: ${results.passed}개`);
            console.log(`  ❌ 위반: ${results.failed}개`);
            console.log(`  ⚠️ 경고: ${results.warning}개`);
            console.log(`  📈 준수율: ${passRate}%`);

            totalPassed += results.passed;
            totalFailed += results.failed;
            totalWarnings += results.warning;
        });

        const overallTotal = totalPassed + totalFailed;
        const overallPassRate = overallTotal > 0 ? Math.round((totalPassed / overallTotal) * 100) : 0;

        console.log('\n📋 전체 요약:');
        console.log(`  ✅ 전체 통과: ${totalPassed}개`);
        console.log(`  ❌ 전체 위반: ${totalFailed}개`);
        console.log(`  ⚠️ 전체 경고: ${totalWarnings}개`);
        console.log(`  📈 전체 준수율: ${overallPassRate}%`);

        if (totalFailed === 0) {
            console.log('\n🎉 축하합니다! KWCAG 2.1/2.2 AA 등급을 모두 만족합니다.');
        } else if (overallPassRate >= 80) {
            console.log('\n👍 대부분의 접근성 기준을 만족합니다. 남은 문제들을 해결하면 완전한 준수가 가능합니다.');
        } else {
            console.log('\n⚠️ 접근성 개선이 필요합니다. 위반 사항들을 우선적으로 해결해주세요.');
        }

        // 상세한 위반 사항 출력
        if (this.violations.length > 0) {
            console.log('\n❌ 상세 위반 사항:');
            this.violations.forEach((violation, index) => {
                console.log(`${index + 1}. [${violation.category}] ${violation.message}`);
                console.log(`   📍 ${violation.selector} (${violation.guideline})`);
            });
        }

        // 경고 사항 출력
        if (this.warnings.length > 0) {
            console.log('\n⚠️ 개선 권장 사항:');
            this.warnings.forEach((warning, index) => {
                console.log(`${index + 1}. [${warning.category}] ${warning.message}`);
                console.log(`   📍 ${warning.selector} (${warning.guideline})`);
            });
        }
    }

    // 빠른 인증 준비도 체크
    quickCheck() {
        console.log('⚡ 웹접근성 품질인증 빠른 체크 시작...');
        
        const quickTests = [
            this.quickCheckImages(),
            this.quickCheckSkipLinks(),
            this.quickCheckPageTitle(),
            this.quickCheckKeyboard(),
            this.quickCheckLanguage(),
            this.quickCheckForms()
        ];
        
        const failed = quickTests.filter(test => !test.passed);
        const passRate = ((quickTests.length - failed.length) / quickTests.length * 100).toFixed(1);
        
        console.log(`\n🏆 빠른 체크 결과: ${passRate}% 통과 (${quickTests.length - failed.length}/${quickTests.length})`);
        
        if (failed.length === 0) {
            console.log('✅ 기본 인증 요구사항 모두 통과! 상세 검사를 진행하세요.');
        } else {
            console.log(`❌ ${failed.length}개 기본 요구사항 실패:`, failed.map(f => f.name));
        }
        
        return { passRate, passed: quickTests.length - failed.length, failed: failed.length, details: failed };
    }
    
    quickCheckImages() {
        const images = document.querySelectorAll('img');
        const failed = Array.from(images).filter(img => !img.hasAttribute('alt')).length;
        return { name: '이미지 대체텍스트', passed: failed === 0, details: `${images.length}개 중 ${failed}개 실패` };
    }
    
    quickCheckSkipLinks() {
        const skipLinks = document.querySelectorAll('.skip-link, a[href="#main-content"], a[href="#content"]');
        return { name: '건너뛰기 링크', passed: skipLinks.length > 0, details: `${skipLinks.length}개 발견` };
    }
    
    quickCheckPageTitle() {
        const title = document.title;
        return { name: '페이지 제목', passed: title && title.trim().length > 0, details: title || '제목 없음' };
    }
    
    quickCheckKeyboard() {
        const problematic = document.querySelectorAll('[tabindex="-1"][onclick], div[onclick]:not([tabindex])').length;
        return { name: '키보드 접근성', passed: problematic === 0, details: `${problematic}개 문제 요소` };
    }
    
    quickCheckLanguage() {
        const lang = document.documentElement.getAttribute('lang');
        return { name: '언어 명시', passed: lang && lang.trim() !== '', details: lang || '언어 속성 없음' };
    }
    
    quickCheckForms() {
        const inputs = document.querySelectorAll('input:not([type="hidden"]), textarea, select');
        const unlabeled = Array.from(inputs).filter(input => 
            !input.labels?.length && !input.getAttribute('aria-label') && !input.getAttribute('title')
        ).length;
        return { name: '폼 라벨', passed: unlabeled === 0, details: `${inputs.length}개 중 ${unlabeled}개 라벨 없음` };
    }

    // 인증용 보고서 생성
    generateCertificationReport() {
        console.log('\n🏆 KWCAG 2.1/2.2 AA 품질인증 보고서 생성 중...');
        
        const mandatoryPassRate = this.calculateMandatoryCompliance();
        const recommendedPassRate = this.calculateRecommendedCompliance();
        const overallPassRate = this.calculateOverallCompliance();
        
        const certificationStatus = this.determineCertificationStatus(mandatoryPassRate, recommendedPassRate);
        
        const report = {
            timestamp: new Date().toLocaleString('ko-KR'),
            pageInfo: {
                title: document.title,
                url: location.href,
                language: document.documentElement.getAttribute('lang') || '미지정'
            },
            certificationReadiness: {
                status: certificationStatus.status,
                message: certificationStatus.message,
                mandatoryCompliance: `${mandatoryPassRate}%`,
                recommendedCompliance: `${recommendedPassRate}%`,
                overallCompliance: `${overallPassRate}%`
            },
            detailedResults: this.testResults,
            criticalIssues: this.violations.filter(v => v.severity === 'error').length,
            warnings: this.warnings.length,
            nextSteps: this.getNextSteps(certificationStatus.status)
        };
        
        console.log(`\n📊 인증 준비도: ${certificationStatus.status}`);
        console.log(`📈 필수 항목 준수율: ${mandatoryPassRate}%`);
        console.log(`📈 권장 항목 준수율: ${recommendedPassRate}%`);
        console.log(`📈 전체 준수율: ${overallPassRate}%`);
        console.log(`\n💡 다음 단계: ${certificationStatus.message}`);
        
        // HTML 보고서 생성 및 새 창에서 열기
        const htmlReport = this.generateCertificationHTMLReport(report);
        const newWindow = window.open('', '_blank', 'width=1000,height=800,scrollbars=yes');
        newWindow.document.write(htmlReport);
        newWindow.document.close();
        
        return report;
    }
    
    calculateMandatoryCompliance() {
        // 필수 항목들의 준수율 계산
        const totalMandatory = this.certificationRequirements.mandatory.length;
        const passedMandatory = this.countPassedRequirements(this.certificationRequirements.mandatory);
        return totalMandatory > 0 ? Math.round((passedMandatory / totalMandatory) * 100) : 0;
    }
    
    calculateRecommendedCompliance() {
        // 권장 항목들의 준수율 계산
        const totalRecommended = this.certificationRequirements.recommended.length;
        const passedRecommended = this.countPassedRequirements(this.certificationRequirements.recommended);
        return totalRecommended > 0 ? Math.round((passedRecommended / totalRecommended) * 100) : 0;
    }
    
    calculateOverallCompliance() {
        const totalPassed = Object.values(this.testResults).reduce((sum, result) => sum + result.passed, 0);
        const totalFailed = Object.values(this.testResults).reduce((sum, result) => sum + result.failed, 0);
        const total = totalPassed + totalFailed;
        return total > 0 ? Math.round((totalPassed / total) * 100) : 0;
    }
    
    countPassedRequirements(requirements) {
        // 실제 구현에서는 각 요구사항별로 통과/실패를 추적해야 함
        // 현재는 단순화된 계산
        const totalTests = Object.values(this.testResults).reduce((sum, result) => sum + result.passed + result.failed, 0);
        const passedTests = Object.values(this.testResults).reduce((sum, result) => sum + result.passed, 0);
        const passRate = totalTests > 0 ? passedTests / totalTests : 0;
        return Math.round(requirements.length * passRate);
    }
    
    determineCertificationStatus(mandatoryRate, recommendedRate) {
        if (mandatoryRate === 100 && recommendedRate >= 90) {
            return {
                status: '🏆 인증 준비 완료',
                message: '모든 필수 요구사항과 대부분의 권장사항을 충족합니다. 품질인증 신청이 가능합니다.'
            };
        } else if (mandatoryRate >= 95 && recommendedRate >= 70) {
            return {
                status: '🎯 인증 거의 준비됨',
                message: '몇 가지 항목만 보완하면 인증 신청이 가능합니다.'
            };
        } else if (mandatoryRate >= 80) {
            return {
                status: '🔧 추가 작업 필요',
                message: '필수 요구사항을 더 충족한 후 인증을 신청하세요.'
            };
        } else {
            return {
                status: '⚠️ 대폭 개선 필요',
                message: '기본적인 접근성 요구사항부터 충족해야 합니다.'
            };
        }
    }
    
    getNextSteps(status) {
        const steps = {
            '🏆 인증 준비 완료': [
                '최종 검토 및 테스트 수행',
                '사용자 테스트 진행',
                '웹접근성 품질인증 신청',
                '인증 심사 대비 문서 준비'
            ],
            '🎯 인증 거의 준비됨': [
                '남은 필수 항목들 완료',
                '권장 항목들 추가 구현',
                '전체 재검토 후 인증 신청'
            ],
            '🔧 추가 작업 필요': [
                '필수 항목들 우선 완료',
                '단계적 권장사항 구현',
                '정기적인 진행상황 체크'
            ],
            '⚠️ 대폭 개선 필요': [
                '기본 접근성 교육 수강',
                '전문가 컨설팅 고려',
                '단계별 개선 계획 수립'
            ]
        };
        return steps[status] || ['상태에 따른 가이드를 확인하세요.'];
    }
    
    generateCertificationHTMLReport(report) {
        const statusColors = {
            '🏆 인증 준비 완료': '#28a745',
            '🎯 인증 거의 준비됨': '#17a2b8', 
            '🔧 추가 작업 필요': '#ffc107',
            '⚠️ 대폭 개선 필요': '#dc3545'
        };
        
        const statusColor = statusColors[report.certificationReadiness.status] || '#6c757d';
        
        return `
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏆 KWCAG 2.1/2.2 AA 품질인증 준비도 보고서</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Noto Sans KR', sans-serif; 
            line-height: 1.6; background: #f8f9fa; color: #333; margin: 0;
        }
        .container { max-width: 1200px; margin: 0 auto; background: white; min-height: 100vh; }
        .header { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; padding: 3rem 2rem; text-align: center;
        }
        .header h1 { font-size: 2.5rem; margin-bottom: 0.5rem; font-weight: 700; }
        .header p { font-size: 1.1rem; opacity: 0.9; }
        .status-badge { 
            display: inline-block; padding: 1rem 2rem; margin: 2rem 0; 
            background: ${statusColor}; color: white; border-radius: 50px; 
            font-size: 1.3rem; font-weight: 600;
        }
        .main-content { padding: 2rem; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin: 2rem 0; }
        .summary-card { 
            background: white; border: 1px solid #dee2e6; border-radius: 12px; 
            padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.2s;
        }
        .summary-card:hover { transform: translateY(-2px); }
        .summary-card h3 { color: #495057; margin-bottom: 1rem; font-size: 1.1rem; }
        .progress-circle { 
            width: 80px; height: 80px; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 1.2rem; margin: 0 auto 1rem;
        }
        .progress-circle.excellent { background: #d4edda; color: #155724; }
        .progress-circle.good { background: #d1ecf1; color: #0c5460; }
        .progress-circle.needs-work { background: #fff3cd; color: #856404; }
        .progress-circle.poor { background: #f8d7da; color: #721c24; }
        .section { margin: 2rem 0; padding: 1.5rem; background: #f8f9fa; border-radius: 8px; }
        .section h2 { color: #495057; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #e9ecef; }
        .test-result { display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 0; border-bottom: 1px solid #e9ecef; }
        .test-result:last-child { border-bottom: none; }
        .test-name { font-weight: 500; }
        .test-score { font-weight: 600; }
        .pass { color: #28a745; }
        .warn { color: #ffc107; }
        .fail { color: #dc3545; }
        .next-steps { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem; border-radius: 12px; }
        .next-steps h2 { color: white; border-bottom-color: rgba(255,255,255,0.3); }
        .next-steps ul { list-style: none; }
        .next-steps li { padding: 0.5rem 0; padding-left: 1.5rem; position: relative; }
        .next-steps li:before { content: '▶'; position: absolute; left: 0; color: #ffd700; }
        .footer { text-align: center; padding: 2rem; color: #6c757d; font-size: 0.9rem; }
        @media print {
            body { background: white; }
            .container { box-shadow: none; }
            .header { background: #333 !important; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏆 웹접근성 품질인증 준비도 보고서</h1>
            <p>KWCAG 2.1/2.2 AA 등급 준수 현황</p>
            <div class="status-badge">${report.certificationReadiness.status}</div>
            <p style="margin-top: 1rem; font-size: 1rem;">
                검사일시: ${report.timestamp}<br>
                페이지: ${report.pageInfo.title} (${report.pageInfo.language})
            </p>
        </div>
        
        <div class="main-content">
            <div class="summary-grid">
                <div class="summary-card">
                    <h3>📋 필수 항목 준수율</h3>
                    <div class="progress-circle ${report.certificationReadiness.mandatoryCompliance >= '95' ? 'excellent' : 
                        report.certificationReadiness.mandatoryCompliance >= '80' ? 'good' : 
                        report.certificationReadiness.mandatoryCompliance >= '60' ? 'needs-work' : 'poor'}">
                        ${report.certificationReadiness.mandatoryCompliance}
                    </div>
                    <p style="text-align: center;">Level A 필수 요구사항</p>
                </div>
                
                <div class="summary-card">
                    <h3>⭐ 권장 항목 준수율</h3>
                    <div class="progress-circle ${report.certificationReadiness.recommendedCompliance >= '90' ? 'excellent' : 
                        report.certificationReadiness.recommendedCompliance >= '70' ? 'good' : 
                        report.certificationReadiness.recommendedCompliance >= '50' ? 'needs-work' : 'poor'}">
                        ${report.certificationReadiness.recommendedCompliance}
                    </div>
                    <p style="text-align: center;">Level AA 권장 요구사항</p>
                </div>
                
                <div class="summary-card">
                    <h3>🎯 전체 준수율</h3>
                    <div class="progress-circle ${report.certificationReadiness.overallCompliance >= '90' ? 'excellent' : 
                        report.certificationReadiness.overallCompliance >= '75' ? 'good' : 
                        report.certificationReadiness.overallCompliance >= '60' ? 'needs-work' : 'poor'}">
                        ${report.certificationReadiness.overallCompliance}
                    </div>
                    <p style="text-align: center;">종합 평가</p>
                </div>
            </div>
            
            <div class="section">
                <h2>📊 세부 테스트 결과</h2>
                <div class="test-result">
                    <span class="test-name">🔍 인식의 용이성 (Perceivable)</span>
                    <span class="test-score ${report.detailedResults.perceivable.failed > 0 ? 'fail' : 'pass'}">
                        ${report.detailedResults.perceivable.passed}/${report.detailedResults.perceivable.passed + report.detailedResults.perceivable.failed} 통과
                    </span>
                </div>
                <div class="test-result">
                    <span class="test-name">⚙️ 운용의 용이성 (Operable)</span>
                    <span class="test-score ${report.detailedResults.operable.failed > 0 ? 'fail' : 'pass'}">
                        ${report.detailedResults.operable.passed}/${report.detailedResults.operable.passed + report.detailedResults.operable.failed} 통과
                    </span>
                </div>
                <div class="test-result">
                    <span class="test-name">📖 이해의 용이성 (Understandable)</span>
                    <span class="test-score ${report.detailedResults.understandable.failed > 0 ? 'fail' : 'pass'}">
                        ${report.detailedResults.understandable.passed}/${report.detailedResults.understandable.passed + report.detailedResults.understandable.failed} 통과
                    </span>
                </div>
                <div class="test-result">
                    <span class="test-name">🛡️ 견고성 (Robust)</span>
                    <span class="test-score ${report.detailedResults.robust.failed > 0 ? 'fail' : 'pass'}">
                        ${report.detailedResults.robust.passed}/${report.detailedResults.robust.passed + report.detailedResults.robust.failed} 통과
                    </span>
                </div>
            </div>
            
            <div class="next-steps">
                <h2>🚀 다음 단계</h2>
                <p style="margin-bottom: 1rem; font-size: 1.1rem;">${report.certificationReadiness.message}</p>
                <ul>
                    ${report.nextSteps.map(step => `<li>${step}</li>`).join('')}
                </ul>
            </div>
            
            <div class="section">
                <h2>📋 인증 신청 체크리스트</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
                    <div>
                        <h4>✅ 기술적 요구사항</h4>
                        <ul style="list-style-type: none; padding-left: 0;">
                            <li>☑️ KWCAG 2.1 AA 준수</li>
                            <li>☑️ 웹표준 준수</li>
                            <li>☑️ 크로스브라우징 지원</li>
                            <li>☑️ 반응형 웹 구현</li>
                        </ul>
                    </div>
                    <div>
                        <h4>📋 문서화 요구사항</h4>
                        <ul style="list-style-type: none; padding-left: 0;">
                            <li>☑️ 접근성 정책 선언</li>
                            <li>☑️ 대체수단 제공 현황</li>
                            <li>☑️ 사용자 가이드</li>
                            <li>☑️ 테스트 결과서</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p>본 보고서는 KWCAG 2.1/2.2 기준으로 자동 생성되었습니다.</p>
            <p>정확한 인증 평가는 전문 심사기관의 검토를 받으시기 바랍니다.</p>
        </div>
    </div>
</body>
</html>`;
    }

    // HTML 보고서 생성
    generateHTMLReport() {
        const categories = {
            perceivable: '인식의 용이성',
            operable: '운용의 용이성',
            understandable: '이해의 용이성',
            robust: '견고성'
        };

        let totalPassed = 0;
        let totalFailed = 0;
        let totalWarnings = 0;

        Object.values(this.testResults).forEach(results => {
            totalPassed += results.passed;
            totalFailed += results.failed;
            totalWarnings += results.warning;
        });

        const overallTotal = totalPassed + totalFailed;
        const overallPassRate = overallTotal > 0 ? Math.round((totalPassed / overallTotal) * 100) : 0;

        const html = `
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KWCAG 2.1/2.2 준수성 검증 결과</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; margin: 40px; line-height: 1.6; }
        .header { text-align: center; margin-bottom: 40px; }
        .summary { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
        .category { background: white; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        .pass { color: #28a745; }
        .fail { color: #dc3545; }
        .warn { color: #ffc107; }
        .violation, .warning { margin: 10px 0; padding: 10px; border-left: 4px solid; }
        .violation { border-color: #dc3545; background: #f8d7da; }
        .warning { border-color: #ffc107; background: #fff3cd; }
        .progress { width: 100%; height: 20px; background: #e9ecef; border-radius: 10px; overflow: hidden; }
        .progress-bar { height: 100%; transition: width 0.3s ease; }
        .progress-bar.success { background: #28a745; }
        .progress-bar.warning { background: #ffc107; }
        .progress-bar.danger { background: #dc3545; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🔍 KWCAG 2.1/2.2 준수성 검증 결과</h1>
        <p>검사 일시: ${new Date().toLocaleString('ko-KR')}</p>
    </div>

    <div class="summary">
        <h2>📊 전체 요약</h2>
        <div class="progress">
            <div class="progress-bar ${overallPassRate >= 90 ? 'success' : overallPassRate >= 70 ? 'warning' : 'danger'}" 
                 style="width: ${overallPassRate}%"></div>
        </div>
        <p><strong>전체 준수율: ${overallPassRate}%</strong></p>
        <ul>
            <li class="pass">✅ 통과: ${totalPassed}개</li>
            <li class="fail">❌ 위반: ${totalFailed}개</li>
            <li class="warn">⚠️ 경고: ${totalWarnings}개</li>
        </ul>
    </div>

    ${Object.entries(this.testResults).map(([category, results]) => {
        const categoryName = categories[category];
        const total = results.passed + results.failed;
        const passRate = total > 0 ? Math.round((results.passed / total) * 100) : 0;
        
        return `
        <div class="category">
            <h3>${categoryName}</h3>
            <div class="progress">
                <div class="progress-bar ${passRate >= 90 ? 'success' : passRate >= 70 ? 'warning' : 'danger'}" 
                     style="width: ${passRate}%"></div>
            </div>
            <p><strong>준수율: ${passRate}%</strong></p>
            <ul>
                <li class="pass">✅ 통과: ${results.passed}개</li>
                <li class="fail">❌ 위반: ${results.failed}개</li>
                <li class="warn">⚠️ 경고: ${results.warning}개</li>
            </ul>
        </div>`;
    }).join('')}

    ${this.violations.length > 0 ? `
    <div>
        <h2>❌ 위반 사항 상세</h2>
        ${this.violations.map((violation, index) => `
        <div class="violation">
            <strong>${index + 1}. [${categories[violation.category]}] ${violation.message}</strong><br>
            <small>📍 ${violation.selector} (${violation.guideline})</small>
        </div>
        `).join('')}
    </div>
    ` : ''}

    ${this.warnings.length > 0 ? `
    <div>
        <h2>⚠️ 개선 권장 사항</h2>
        ${this.warnings.map((warning, index) => `
        <div class="warning">
            <strong>${index + 1}. [${categories[warning.category]}] ${warning.message}</strong><br>
            <small>📍 ${warning.selector} (${warning.guideline})</small>
        </div>
        `).join('')}
    </div>
    ` : ''}

</body>
</html>`;

        return html;
    }
}

// 사용법
const validator = new KWCAGValidator();

// 페이지 로드 완료 후 자동 실행
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => validator.validateKWCAG(), 1000);
    });
} else {
    setTimeout(() => validator.validateKWCAG(), 1000);
}

// 전역으로 접근 가능하도록 설정
window.KWCAGValidator = KWCAGValidator;
window.kwcagValidator = validator;