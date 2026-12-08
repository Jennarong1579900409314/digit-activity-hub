<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
// cache.php - Simple File-based Caching System for Query Optimization
define('CACHE_DIR', __DIR__ . '/../cache');

if (!is_dir(CACHE_DIR)) {
    @mkdir(CACHE_DIR, 0755, true);
}

/**
 * Retrieves data from cache or executes the callback if cache is missed/expired.
 *
 * @param string $key Unique cache key
 * @param int $ttl Time to live in seconds
 * @param callable $callback Function that returns data to cache
 * @return mixed
 */
function get_cached_data($key, $ttl, $callback) {
    $cache_file = CACHE_DIR . '/' . md5($key) . '.cache';
    
    // Check if cache exists and is valid
    if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $ttl) {
        $data = file_get_contents($cache_file);
        $decoded = json_decode($data, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }
    }
    
    // Execute the query/callback
    $data = $callback();
    
    // Save to cache
    file_put_contents($cache_file, json_encode($data), LOCK_EX);
    
    return $data;
}

/**
 * Clears a specific cache key
 */
function clear_cache($key) {
    $cache_file = CACHE_DIR . '/' . md5($key) . '.cache';
    if (file_exists($cache_file)) {
        @unlink($cache_file);
    }
}
?>
