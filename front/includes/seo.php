<?php
/**
 * SEO Optimization Module
 * Handles meta tags, structured data, Open Graph, and SEO best practices
 */

class SEOManager {
    private $config;
    private $pageData;
    private $structuredData;
    
    public function __construct($config = []) {
        $this->config = array_merge([
            'site_name' => '뉴윤슬 식물원',
            'site_description' => '자연과 함께하는 힐링 공간, 뉴윤슬 식물원에서 다양한 식물들을 만나보세요.',
            'site_url' => 'https://newyunsl.com',
            'site_logo' => '/assets/images/logo.png',
            'default_image' => '/assets/images/og-default.jpg',
            'facebook_app_id' => '',
            'twitter_handle' => '@newyunsl',
            'organization_name' => '뉴윤슬 식물원',
            'contact_phone' => '02-1234-5678',
            'contact_email' => 'info@newyunsl.com',
            'business_hours' => '09:00-18:00',
            'address' => '서울특별시 강남구 식물원로 123',
            'latitude' => '37.5665',
            'longitude' => '126.9780'
        ], $config);
        
        $this->pageData = [];
        $this->structuredData = [];
    }
    
    /**
     * Set page-specific SEO data
     */
    public function setPageData($data) {
        $this->pageData = array_merge($this->pageData, $data);
    }
    
    /**
     * Generate complete SEO meta tags
     */
    public function generateMetaTags() {
        $title = $this->getTitle();
        $description = $this->getDescription();
        $canonical = $this->getCanonicalUrl();
        $image = $this->getImage();
        
        $meta = [];
        
        // Basic meta tags
        $meta[] = '<title>' . htmlspecialchars($title) . '</title>';
        $meta[] = '<meta name="description" content="' . htmlspecialchars($description) . '">';
        $meta[] = '<meta name="keywords" content="' . htmlspecialchars($this->getKeywords()) . '">';
        $meta[] = '<meta name="robots" content="' . $this->getRobotsContent() . '">';
        $meta[] = '<meta name="author" content="' . htmlspecialchars($this->config['organization_name']) . '">';
        $meta[] = '<link rel="canonical" href="' . htmlspecialchars($canonical) . '">';
        
        // Open Graph tags
        $meta[] = '<meta property="og:title" content="' . htmlspecialchars($title) . '">';
        $meta[] = '<meta property="og:description" content="' . htmlspecialchars($description) . '">';
        $meta[] = '<meta property="og:image" content="' . htmlspecialchars($image) . '">';
        $meta[] = '<meta property="og:url" content="' . htmlspecialchars($canonical) . '">';
        $meta[] = '<meta property="og:type" content="' . $this->getOGType() . '">';
        $meta[] = '<meta property="og:site_name" content="' . htmlspecialchars($this->config['site_name']) . '">';
        $meta[] = '<meta property="og:locale" content="ko_KR">';
        
        // Twitter Card tags
        $meta[] = '<meta name="twitter:card" content="summary_large_image">';
        $meta[] = '<meta name="twitter:site" content="' . htmlspecialchars($this->config['twitter_handle']) . '">';
        $meta[] = '<meta name="twitter:title" content="' . htmlspecialchars($title) . '">';
        $meta[] = '<meta name="twitter:description" content="' . htmlspecialchars($description) . '">';
        $meta[] = '<meta name="twitter:image" content="' . htmlspecialchars($image) . '">';
        
        return implode("\n", $meta);
    }
    
    /**
     * Generate structured data (JSON-LD)
     */
    public function generateStructuredData() {
        $this->addOrganizationSchema();
        $this->addWebsiteSchema();
        $this->addBreadcrumbSchema();
        
        $currentPage = $this->getCurrentPage();
        
        switch ($currentPage) {
            case 'home':
                $this->addTouristAttractionSchema();
                break;
            case 'plants':
                $this->addPlantCollectionSchema();
                break;
            case 'reservation':
                $this->addEventSchema();
                break;
            case 'notice':
                $this->addNewsArticleSchema();
                break;
        }
        
        $jsonLd = [];
        foreach ($this->structuredData as $schema) {
            $jsonLd[] = '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE) . '</script>';
        }
        
        return implode("\n", $jsonLd);
    }
    
    private function addOrganizationSchema() {
        $this->structuredData[] = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $this->config['organization_name'],
            'url' => $this->config['site_url'],
            'logo' => $this->config['site_url'] . $this->config['site_logo'],
            'description' => $this->config['site_description'],
            'telephone' => $this->config['contact_phone'],
            'email' => $this->config['contact_email'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $this->config['address'],
                'addressCountry' => 'KR'
            ]
        ];
    }
    
    private function addWebsiteSchema() {
        $this->structuredData[] = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $this->config['site_name'],
            'url' => $this->config['site_url'],
            'description' => $this->config['site_description'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $this->config['site_url'] . '/search?q={search_term_string}',
                'query-input' => 'required name=search_term_string'
            ]
        ];
    }
    
    private function addBreadcrumbSchema() {
        $breadcrumbs = $this->getBreadcrumbs();
        
        if (!empty($breadcrumbs)) {
            $itemList = [];
            
            foreach ($breadcrumbs as $index => $crumb) {
                $itemList[] = [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url']
                ];
            }
            
            $this->structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => $itemList
            ];
        }
    }
    
    private function addTouristAttractionSchema() {
        $this->structuredData[] = [
            '@context' => 'https://schema.org',
            '@type' => 'TouristAttraction',
            'name' => $this->config['site_name'],
            'description' => $this->config['site_description'],
            'url' => $this->config['site_url'],
            'image' => $this->config['site_url'] . $this->config['default_image'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $this->config['address'],
                'addressCountry' => 'KR'
            ]
        ];
    }
    
    private function addPlantCollectionSchema() {
        $this->structuredData[] = [
            '@context' => 'https://schema.org',
            '@type' => 'Collection',
            'name' => '식물 도감',
            'description' => '다양한 식물들의 정보와 특징을 확인할 수 있습니다.',
            'url' => $this->config['site_url'] . '/plants/'
        ];
    }
    
    private function addEventSchema() {
        $this->structuredData[] = [
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => '식물원 체험 프로그램',
            'description' => '가족과 함께 즐기는 식물원 체험 프로그램입니다.',
            'startDate' => date('Y-m-d'),
            'location' => [
                '@type' => 'Place',
                'name' => $this->config['organization_name'],
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $this->config['address'],
                    'addressCountry' => 'KR'
                ]
            ]
        ];
    }
    
    private function addNewsArticleSchema() {
        if (isset($this->pageData['article'])) {
            $article = $this->pageData['article'];
            
            $this->structuredData[] = [
                '@context' => 'https://schema.org',
                '@type' => 'NewsArticle',
                'headline' => $article['title'],
                'description' => $article['excerpt'],
                'datePublished' => $article['published_date'],
                'author' => [
                    '@type' => 'Organization',
                    'name' => $this->config['organization_name']
                ]
            ];
        }
    }
    
    public function generateSitemap() {
        $urls = [
            ['loc' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => '/intro/', 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => '/plants/', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => '/reservation/', 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => '/notice/', 'priority' => '0.7', 'changefreq' => 'weekly']
        ];
        
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        
        foreach ($urls as $url) {
            $xml .= '  <url>' . "\n";
            $xml .= '    <loc>' . htmlspecialchars($this->config['site_url'] . $url['loc']) . '</loc>' . "\n";
            $xml .= '    <lastmod>' . date('Y-m-d') . '</lastmod>' . "\n";
            $xml .= '    <changefreq>' . $url['changefreq'] . '</changefreq>' . "\n";
            $xml .= '    <priority>' . $url['priority'] . '</priority>' . "\n";
            $xml .= '  </url>' . "\n";
        }
        
        $xml .= '</urlset>';
        return $xml;
    }
    
    public function generateRobotsTxt() {
        $robots = "User-agent: *\n";
        $robots .= "Allow: /\n";
        $robots .= "Disallow: /admin/\n";
        $robots .= "Disallow: /includes/\n";
        $robots .= "\n";
        $robots .= "Sitemap: " . $this->config['site_url'] . "/sitemap.xml\n";
        
        return $robots;
    }
    
    private function getTitle() {
        if (isset($this->pageData['title'])) {
            return $this->pageData['title'] . ' - ' . $this->config['site_name'];
        }
        
        $currentPage = $this->getCurrentPage();
        $titles = [
            'home' => $this->config['site_name'] . ' - ' . $this->config['site_description'],
            'intro' => '소개 - ' . $this->config['site_name'],
            'plants' => '식물 도감 - ' . $this->config['site_name'],
            'reservation' => '예약하기 - ' . $this->config['site_name'],
            'notice' => '공지사항 - ' . $this->config['site_name']
        ];
        
        return $titles[$currentPage] ?? $this->config['site_name'];
    }
    
    private function getDescription() {
        if (isset($this->pageData['description'])) {
            return $this->pageData['description'];
        }
        
        $currentPage = $this->getCurrentPage();
        $descriptions = [
            'home' => $this->config['site_description'],
            'intro' => '뉴윤슬 식물원의 역사, 시설 소개, 이용 안내를 확인하세요.',
            'plants' => '다양한 식물들의 정보와 특징을 확인할 수 있는 식물 도감입니다.',
            'reservation' => '온라인으로 간편하게 식물원 방문을 예약하세요.',
            'notice' => '뉴윤슬 식물원의 최신 소식과 공지사항을 확인하세요.'
        ];
        
        return $descriptions[$currentPage] ?? $this->config['site_description'];
    }
    
    private function getKeywords() {
        $currentPage = $this->getCurrentPage();
        $keywords = [
            'home' => '식물원, 뉴윤슬, 관람, 체험, 힐링, 자연, 온실, 정원',
            'intro' => '식물원 소개, 시설 안내, 이용 안내, 교육 프로그램',
            'plants' => '식물 도감, 식물 정보, 꽃, 나무, 허브, 다육식물',
            'reservation' => '식물원 예약, 온라인 예약, 관람 예약, 체험 프로그램',
            'notice' => '공지사항, 소식, 이벤트, 식물원 뉴스'
        ];
        
        return $keywords[$currentPage] ?? '식물원, 뉴윤슬, 자연, 힐링';
    }
    
    private function getCanonicalUrl() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'newyunsl.com';
        $uri = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
        
        return $protocol . '://' . $host . $uri;
    }
    
    private function getImage() {
        if (isset($this->pageData['image'])) {
            return $this->config['site_url'] . $this->pageData['image'];
        }
        
        return $this->config['site_url'] . $this->config['default_image'];
    }
    
    private function getOGType() {
        return $this->getCurrentPage() === 'home' ? 'website' : 'article';
    }
    
    private function getRobotsContent() {
        return 'index, follow';
    }
    
    private function getCurrentPage() {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        
        if ($path === '/' || $path === '/index.php') {
            return 'home';
        }
        
        $segments = explode('/', trim($path, '/'));
        return $segments[0] ?? 'home';
    }
    
    private function getBreadcrumbs() {
        $currentPage = $this->getCurrentPage();
        $breadcrumbs = [
            ['name' => '홈', 'url' => $this->config['site_url']]
        ];
        
        $pageTitles = [
            'intro' => '소개',
            'plants' => '식물 도감',
            'reservation' => '예약하기',
            'notice' => '공지사항'
        ];
        
        if (isset($pageTitles[$currentPage])) {
            $breadcrumbs[] = [
                'name' => $pageTitles[$currentPage],
                'url' => $this->config['site_url'] . '/' . $currentPage . '/'
            ];
        }
        
        return $breadcrumbs;
    }
}

// Helper functions
function initSEO($pageData = []) {
    global $seoManager;
    $seoManager = new SEOManager();
    if (!empty($pageData)) {
        $seoManager->setPageData($pageData);
    }
    return $seoManager;
}

function seoMetaTags() {
    global $seoManager;
    if ($seoManager) {
        echo $seoManager->generateMetaTags();
    }
}

function seoStructuredData() {
    global $seoManager;
    if ($seoManager) {
        echo $seoManager->generateStructuredData();
    }
}
?>