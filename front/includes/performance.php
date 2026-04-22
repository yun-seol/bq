<?php
/**
 * Performance Monitoring and Caching System
 * 
 * Comprehensive performance optimization including caching strategies,
 * monitoring, and optimization recommendations.
 */

class PerformanceManager {
    private $cacheDir = '../cache/';
    private $logDir = '../logs/';
    private $cacheExpire = 3600; // 1 hour default
    private $metrics = [];
    private $startTime;
    
    public function __construct($config = []) {
        $this->startTime = microtime(true);
        $this->createDirectories();
        
        // Configuration
        $this->cacheExpire = $config['cache_expire'] ?? 3600;
        
        // Start monitoring
        $this->startMetrics();
    }
    
    /**
     * Create necessary directories
     */
    private function createDirectories() {
        $dirs = [
            $this->cacheDir,
            $this->cacheDir . 'pages/',
            $this->cacheDir . 'data/',
            $this->cacheDir . 'images/',
            $this->logDir
        ];
        
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }
    
    /**
     * Start performance metrics collection
     */
    private function startMetrics() {
        $this->metrics = [
            'start_time' => $this->startTime,
            'memory_start' => memory_get_usage(),
            'memory_peak' => 0,
            'queries' => 0,
            'cache_hits' => 0,
            'cache_misses' => 0,
            'files_loaded' => 0,
            'response_time' => 0
        ];
        
        // Register shutdown function to capture final metrics
        register_shutdown_function([$this, 'endMetrics']);
    }
    
    /**
     * Page caching system
     */
    public function cachePageStart($cacheKey, $expire = null) {
        $expire = $expire ?? $this->cacheExpire;
        $cacheFile = $this->cacheDir . 'pages/' . md5($cacheKey) . '.cache';
        
        // Check if cache exists and is not expired
        if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $expire) {
            $cached = unserialize(file_get_contents($cacheFile));
            
            // Send cached headers
            foreach ($cached['headers'] as $header) {
                header($header);
            }
            
            // Send cached content
            echo $cached['content'];
            
            $this->metrics['cache_hits']++;
            $this->logCacheEvent('hit', $cacheKey);
            
            exit; // Stop execution, serve from cache
        }
        
        $this->metrics['cache_misses']++;
        $this->logCacheEvent('miss', $cacheKey);
        
        // Start output buffering for cache
        ob_start();
        
        return $cacheFile;
    }
    
    /**
     * End page caching and save to file
     */
    public function cachePageEnd($cacheFile, $headers = []) {
        $content = ob_get_contents();
        ob_end_clean();
        
        // Prepare cache data
        $cacheData = [
            'content' => $content,
            'headers' => $headers ?: [],
            'created' => time(),
            'url' => $_SERVER['REQUEST_URI'] ?? '',
            'size' => strlen($content)
        ];
        
        // Save to cache file
        file_put_contents($cacheFile, serialize($cacheData), LOCK_EX);
        
        // Output content
        echo $content;
    }
    
    /**
     * Data caching system
     */
    public function cacheGet($key, $expire = null) {
        $expire = $expire ?? $this->cacheExpire;
        $cacheFile = $this->cacheDir . 'data/' . md5($key) . '.data';
        
        if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $expire) {
            $this->metrics['cache_hits']++;
            $this->logCacheEvent('data_hit', $key);
            return unserialize(file_get_contents($cacheFile));
        }
        
        $this->metrics['cache_misses']++;
        $this->logCacheEvent('data_miss', $key);
        return null;
    }
    
    /**
     * Store data in cache
     */
    public function cacheSet($key, $data, $expire = null) {
        $expire = $expire ?? $this->cacheExpire;
        $cacheFile = $this->cacheDir . 'data/' . md5($key) . '.data';
        
        $cacheData = [
            'data' => $data,
            'created' => time(),
            'expire' => $expire,
            'key' => $key
        ];
        
        return file_put_contents($cacheFile, serialize($cacheData), LOCK_EX) !== false;
    }
    
    /**
     * Clear specific cache or all cache
     */
    public function clearCache($type = 'all', $key = null) {
        switch ($type) {
            case 'pages':
                $this->clearDirectory($this->cacheDir . 'pages/');
                break;
                
            case 'data':
                if ($key) {
                    $cacheFile = $this->cacheDir . 'data/' . md5($key) . '.data';
                    if (file_exists($cacheFile)) {
                        unlink($cacheFile);
                    }
                } else {
                    $this->clearDirectory($this->cacheDir . 'data/');
                }
                break;
                
            case 'images':
                $this->clearDirectory($this->cacheDir . 'images/');
                break;
                
            default:
                $this->clearDirectory($this->cacheDir);
                break;
        }
        
        $this->logCacheEvent('clear', $type . ($key ? ':' . $key : ''));
    }
    
    /**
     * Image optimization and caching
     */
    public function cacheOptimizedImage($imagePath, $width = null, $height = null, $quality = 85) {
        $cacheKey = md5($imagePath . $width . $height . $quality);
        $cacheFile = $this->cacheDir . 'images/' . $cacheKey . '.' . pathinfo($imagePath, PATHINFO_EXTENSION);
        
        // Return cached version if exists
        if (file_exists($cacheFile)) {
            $this->metrics['cache_hits']++;
            return $cacheFile;
        }
        
        // Create optimized version
        if ($this->optimizeImage($imagePath, $cacheFile, $width, $height, $quality)) {
            $this->metrics['cache_misses']++;
            return $cacheFile;
        }
        
        return $imagePath; // Return original if optimization failed
    }
    
    /**
     * Database query caching
     */
    public function cacheQuery($query, $params = [], $expire = 300) {
        $cacheKey = 'query_' . md5($query . serialize($params));
        
        // Try to get from cache
        $cached = $this->cacheGet($cacheKey, $expire);
        if ($cached !== null) {
            return $cached;
        }
        
        // Execute query (this would be implemented with your database layer)
        // $result = $this->executeQuery($query, $params);
        // $this->cacheSet($cacheKey, $result, $expire);
        
        return null; // Placeholder
    }
    
    /**
     * Gzip compression
     */
    public function enableCompression() {
        if (!ob_get_length() && 
            !headers_sent() && 
            extension_loaded('zlib') && 
            strpos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false) {
            
            ob_start('ob_gzhandler');
            header('Content-Encoding: gzip');
            header('Vary: Accept-Encoding');
        }
    }
    
    /**
     * Browser caching headers
     */
    public function setBrowserCache($type = 'static', $maxAge = 86400) {
        switch ($type) {
            case 'static':
                header('Cache-Control: public, max-age=' . $maxAge);
                header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT');
                break;
                
            case 'dynamic':
                header('Cache-Control: private, max-age=' . $maxAge);
                header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT');
                break;
                
            case 'no-cache':
                header('Cache-Control: no-cache, no-store, must-revalidate');
                header('Pragma: no-cache');
                header('Expires: 0');
                break;
        }
        
        // ETags for better caching
        if ($type !== 'no-cache') {
            $etag = md5($_SERVER['REQUEST_URI'] . filemtime(__FILE__));
            header('ETag: "' . $etag . '"');
            
            if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] === '"' . $etag . '"') {
                http_response_code(304);
                exit;
            }
        }
    }
    
    /**
     * Performance monitoring
     */
    public function recordMetric($name, $value) {
        $this->metrics[$name] = $value;
    }
    
    /**
     * Log query execution
     */
    public function logQuery($query, $executionTime) {
        $this->metrics['queries']++;
        
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'query' => $query,
            'execution_time' => $executionTime,
            'url' => $_SERVER['REQUEST_URI'] ?? '',
            'memory_usage' => memory_get_usage()
        ];
        
        file_put_contents(
            $this->logDir . 'queries.log',
            json_encode($logEntry) . "\n",
            FILE_APPEND | LOCK_EX
        );
    }
    
    /**
     * Generate performance report
     */
    public function generateReport() {
        $report = [
            'timestamp' => date('Y-m-d H:i:s'),
            'url' => $_SERVER['REQUEST_URI'] ?? '',
            'metrics' => $this->metrics,
            'server_info' => [
                'php_version' => PHP_VERSION,
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size')
            ],
            'cache_stats' => $this->getCacheStats(),
            'recommendations' => $this->getOptimizationRecommendations()
        ];
        
        return $report;
    }
    
    /**
     * Get cache statistics
     */
    private function getCacheStats() {
        $stats = [
            'pages' => ['count' => 0, 'size' => 0],
            'data' => ['count' => 0, 'size' => 0],
            'images' => ['count' => 0, 'size' => 0]
        ];
        
        foreach ($stats as $type => &$stat) {
            $dir = $this->cacheDir . $type . '/';
            if (is_dir($dir)) {
                $files = glob($dir . '*');
                $stat['count'] = count($files);
                
                foreach ($files as $file) {
                    if (is_file($file)) {
                        $stat['size'] += filesize($file);
                    }
                }
                
                $stat['size_formatted'] = $this->formatBytes($stat['size']);
            }
        }
        
        return $stats;
    }
    
    /**
     * Get optimization recommendations
     */
    private function getOptimizationRecommendations() {
        $recommendations = [];
        
        // Response time recommendations
        if ($this->metrics['response_time'] > 2) {
            $recommendations[] = '페이지 로딩 시간이 2초를 초과합니다. 캐싱 활용을 고려하세요.';
        }
        
        // Memory usage recommendations
        $memoryUsage = $this->metrics['memory_peak'] / 1024 / 1024; // MB
        if ($memoryUsage > 50) {
            $recommendations[] = '메모리 사용량이 높습니다(' . round($memoryUsage, 2) . 'MB). 코드 최적화가 필요합니다.';
        }
        
        // Cache efficiency
        $totalCache = $this->metrics['cache_hits'] + $this->metrics['cache_misses'];
        if ($totalCache > 0) {
            $hitRate = ($this->metrics['cache_hits'] / $totalCache) * 100;
            if ($hitRate < 70) {
                $recommendations[] = '캐시 히트율이 낮습니다(' . round($hitRate, 1) . '%). 캐시 전략을 검토하세요.';
            }
        }
        
        // Query optimization
        if ($this->metrics['queries'] > 10) {
            $recommendations[] = 'SQL 쿼리 수가 많습니다(' . $this->metrics['queries'] . '개). 쿼리 최적화를 고려하세요.';
        }
        
        return $recommendations;
    }
    
    /**
     * End metrics collection
     */
    public function endMetrics() {
        $this->metrics['response_time'] = microtime(true) - $this->metrics['start_time'];
        $this->metrics['memory_peak'] = memory_get_peak_usage();
        $this->metrics['memory_end'] = memory_get_usage();
        
        // Log performance metrics
        $this->logPerformanceMetrics();
        
        // Add performance data to HTML comment (in development)
        if (defined('DEBUG') && DEBUG) {
            echo "\n<!-- Performance Metrics:\n";
            echo "Response Time: " . number_format($this->metrics['response_time'] * 1000, 2) . "ms\n";
            echo "Memory Peak: " . $this->formatBytes($this->metrics['memory_peak']) . "\n";
            echo "Queries: " . $this->metrics['queries'] . "\n";
            echo "Cache Hits: " . $this->metrics['cache_hits'] . "\n";
            echo "Cache Misses: " . $this->metrics['cache_misses'] . "\n";
            echo "-->\n";
        }
    }
    
    /**
     * Log performance metrics to file
     */
    private function logPerformanceMetrics() {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'url' => $_SERVER['REQUEST_URI'] ?? '',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
            'response_time' => $this->metrics['response_time'],
            'memory_peak' => $this->metrics['memory_peak'],
            'queries' => $this->metrics['queries'],
            'cache_hits' => $this->metrics['cache_hits'],
            'cache_misses' => $this->metrics['cache_misses'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ];
        
        file_put_contents(
            $this->logDir . 'performance.log',
            json_encode($logEntry) . "\n",
            FILE_APPEND | LOCK_EX
        );
    }
    
    /**
     * Log cache events
     */
    private function logCacheEvent($type, $key) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'type' => $type,
            'key' => $key,
            'url' => $_SERVER['REQUEST_URI'] ?? ''
        ];
        
        file_put_contents(
            $this->logDir . 'cache.log',
            json_encode($logEntry) . "\n",
            FILE_APPEND | LOCK_EX
        );
    }
    
    /**
     * Optimize image
     */
    private function optimizeImage($source, $destination, $width = null, $height = null, $quality = 85) {
        if (!file_exists($source)) {
            return false;
        }
        
        $imageInfo = getimagesize($source);
        if (!$imageInfo) {
            return false;
        }
        
        $originalWidth = $imageInfo[0];
        $originalHeight = $imageInfo[1];
        $mimeType = $imageInfo['mime'];
        
        // Calculate dimensions
        if ($width || $height) {
            if (!$width) $width = ($height * $originalWidth) / $originalHeight;
            if (!$height) $height = ($width * $originalHeight) / $originalWidth;
        } else {
            $width = $originalWidth;
            $height = $originalHeight;
        }
        
        // Create source image
        switch ($mimeType) {
            case 'image/jpeg':
                $sourceImage = imagecreatefromjpeg($source);
                break;
            case 'image/png':
                $sourceImage = imagecreatefrompng($source);
                break;
            case 'image/gif':
                $sourceImage = imagecreatefromgif($source);
                break;
            default:
                return false;
        }
        
        if (!$sourceImage) {
            return false;
        }
        
        // Create destination image
        $destImage = imagecreatetruecolor($width, $height);
        
        // Preserve transparency for PNG and GIF
        if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
            imagealphablending($destImage, false);
            imagesavealpha($destImage, true);
            $transparent = imagecolorallocatealpha($destImage, 255, 255, 255, 127);
            imagefilledrectangle($destImage, 0, 0, $width, $height, $transparent);
        }
        
        // Resize image
        imagecopyresampled($destImage, $sourceImage, 0, 0, 0, 0, $width, $height, $originalWidth, $originalHeight);
        
        // Save optimized image
        $result = false;
        switch ($mimeType) {
            case 'image/jpeg':
                $result = imagejpeg($destImage, $destination, $quality);
                break;
            case 'image/png':
                $result = imagepng($destImage, $destination, 9 - (int)($quality / 10));
                break;
            case 'image/gif':
                $result = imagegif($destImage, $destination);
                break;
        }
        
        imagedestroy($sourceImage);
        imagedestroy($destImage);
        
        return $result;
    }
    
    /**
     * Clear directory
     */
    private function clearDirectory($dir) {
        if (is_dir($dir)) {
            $files = glob($dir . '*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }
    
    /**
     * Format bytes to human readable format
     */
    private function formatBytes($size) {
        $units = ['B', 'KB', 'MB', 'GB'];
        for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
            $size /= 1024;
        }
        return round($size, 2) . ' ' . $units[$i];
    }
    
    /**
     * Performance monitoring dashboard data
     */
    public function getDashboardData($days = 7) {
        $data = [
            'overview' => [
                'avg_response_time' => 0,
                'total_requests' => 0,
                'cache_hit_rate' => 0,
                'avg_memory_usage' => 0
            ],
            'daily_stats' => [],
            'slow_pages' => [],
            'popular_pages' => [],
            'cache_performance' => []
        ];
        
        // Read performance logs and calculate stats
        $logFile = $this->logDir . 'performance.log';
        if (file_exists($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES);
            $recentLines = array_slice($lines, -1000); // Last 1000 entries
            
            foreach ($recentLines as $line) {
                $entry = json_decode($line, true);
                if ($entry && strtotime($entry['timestamp']) > (time() - $days * 86400)) {
                    // Process entry for statistics
                    $data['overview']['total_requests']++;
                    $data['overview']['avg_response_time'] += $entry['response_time'];
                    $data['overview']['avg_memory_usage'] += $entry['memory_peak'];
                    
                    // Track slow pages
                    if ($entry['response_time'] > 2) {
                        $data['slow_pages'][] = [
                            'url' => $entry['url'],
                            'response_time' => $entry['response_time']
                        ];
                    }
                }
            }
            
            // Calculate averages
            if ($data['overview']['total_requests'] > 0) {
                $data['overview']['avg_response_time'] /= $data['overview']['total_requests'];
                $data['overview']['avg_memory_usage'] /= $data['overview']['total_requests'];
            }
        }
        
        return $data;
    }
}

/**
 * Performance utility functions
 */

// Simple page caching wrapper
function cache_page($cacheKey, $expire = 3600) {
    global $performance;
    if (!$performance) {
        $performance = new PerformanceManager();
    }
    
    return $performance->cachePageStart($cacheKey, $expire);
}

// End page caching
function end_cache($cacheFile, $headers = []) {
    global $performance;
    if ($performance) {
        $performance->cachePageEnd($cacheFile, $headers);
    }
}

// Data caching helpers
function cache_get($key, $expire = 3600) {
    global $performance;
    if (!$performance) {
        $performance = new PerformanceManager();
    }
    
    return $performance->cacheGet($key, $expire);
}

function cache_set($key, $data, $expire = 3600) {
    global $performance;
    if (!$performance) {
        $performance = new PerformanceManager();
    }
    
    return $performance->cacheSet($key, $data, $expire);
}

// Initialize performance monitoring
$performance = new PerformanceManager();

// Enable compression
$performance->enableCompression();

// Set appropriate cache headers based on content type
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
if (preg_match('/\.(css|js|jpg|jpeg|png|gif|ico|woff|woff2)$/', $requestUri)) {
    $performance->setBrowserCache('static', 2592000); // 30 days for static assets
} elseif (preg_match('/\.(php|html)$/', $requestUri) || strpos($requestUri, '?') !== false) {
    $performance->setBrowserCache('dynamic', 300); // 5 minutes for dynamic content
}
?>