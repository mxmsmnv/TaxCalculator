<?php

/**
 * Tax Calculator Class for ProcessWire
 * 
 * Calculate US sales tax using zip.tax API
 * 
 * @author Maxim Alex
 * @version 1.0.0
 */

if (!class_exists('TaxCalculator')) {

class TaxCalculator {
    private $config;
    private $cache_data = [];
    private $debug;
    private $request_count = 0;
    
    /**
     * Constructor
     * 
     * @param array $config Configuration array
     */
    public function __construct($config = []) {
        // Default configuration
        $defaults = [
            'api_key' => '',
            'api_endpoint' => 'https://api.zip-tax.com/request/v60',
            'cache_enabled' => true,
            'cache_ttl' => 86400, // 24 hours
            'cache_path' => __DIR__ . '/../cache/tax_rates.json',
            'max_requests_per_hour' => 100,
            'timeout' => 10,
            'debug' => false
        ];
        
        // Merge with provided config
        $this->config = array_merge($defaults, $config);
        
        // Validate cache_path is a string
        if (isset($this->config['cache_path']) && !is_string($this->config['cache_path'])) {
            // Convert to string or use default
            if (is_object($this->config['cache_path']) && method_exists($this->config['cache_path'], '__toString')) {
                $this->config['cache_path'] = (string)$this->config['cache_path'];
            } else {
                $this->config['cache_path'] = $defaults['cache_path'];
            }
        }
        
        $this->debug = $this->config['debug'];
        
        // Load cache if enabled
        if ($this->config['cache_enabled']) {
            $this->loadCache();
        }
        
        $this->debugLog("TaxCalculator initialized");
    }
    
    /**
     * Calculate tax for given ZIP code and amount
     * 
     * @param string $zip_code ZIP code (5 or 9 digits)
     * @param float $amount Purchase amount
     * @return array Tax calculation result
     */
    public function calculateTax($zip_code, $amount = 100.00) {
        $this->debugLog("Calculating tax for ZIP: {$zip_code}, Amount: \${$amount}");
        
        // Clean ZIP code
        $zip_code = $this->cleanZipCode($zip_code);
        
        // Validate ZIP code
        if (!$this->isValidZipCode($zip_code)) {
            return [
                'success' => false,
                'error' => 'Invalid ZIP code format. Expected 5 or 9 digits.',
                'zip_code' => $zip_code
            ];
        }
        
        // Get tax rate
        $rate_data = $this->getTaxRate($zip_code);
        
        if (!$rate_data['success']) {
            return $rate_data;
        }
        
        // Calculate tax amount
        $tax_amount = $amount * $rate_data['rate_combined'];
        
        return [
            'success' => true,
            'zip_code' => $zip_code,
            'amount' => $amount,
            'tax_amount' => round($tax_amount, 2),
            'total' => round($amount + $tax_amount, 2),
            'rates' => [
                'state' => $rate_data['rate_state'],
                'county' => $rate_data['rate_county'],
                'city' => $rate_data['rate_city'],
                'special' => $rate_data['rate_special'],
                'combined' => $rate_data['rate_combined']
            ],
            'location' => [
                'state' => $rate_data['state'],
                'county' => $rate_data['county'],
                'city' => $rate_data['city']
            ],
            'freight_taxable' => $rate_data['freight_taxable'] ?? false,
            'cached' => $rate_data['cached'] ?? false
        ];
    }
    
    /**
     * Get tax rate from API or cache
     * 
     * @param string $zip_code ZIP code
     * @return array Rate information
     */
    public function getTaxRate($zip_code) {
        // Check cache first
        if ($this->config['cache_enabled']) {
            $cached = $this->getCachedRate($zip_code);
            if ($cached !== null) {
                $this->debugLog("Using cached rate for ZIP: {$zip_code}");
                $cached['cached'] = true;
                return $cached;
            }
        }
        
        // Check rate limiting
        if (!$this->checkRateLimit()) {
            $this->debugLog("Rate limit exceeded");
            return [
                'success' => false,
                'error' => 'Rate limit exceeded. Please try again later.'
            ];
        }
        
        // Make API request
        $result = $this->makeApiRequest($zip_code);
        
        // Cache result if successful
        if ($result['success'] && $this->config['cache_enabled']) {
            $this->cacheRate($zip_code, $result);
        }
        
        return $result;
    }
    
    /**
     * Make request to zip.tax API
     * 
     * @param string $zip_code ZIP code
     * @return array API response
     */
    private function makeApiRequest($zip_code) {
        $api_key = $this->config['api_key'];
        
        if (empty($api_key)) {
            $this->debugLog("ERROR: API key not configured");
            return [
                'success' => false,
                'error' => 'API key not configured'
            ];
        }
        
        // Prepare URL
        $url = $this->config['api_endpoint'] . '?' . http_build_query([
            'key' => $api_key,
            'postalcode' => $zip_code
        ]);
        
        $this->debugLog("API Request: " . str_replace($api_key, 'XXXXX', $url));
        $this->request_count++;
        
        // Make request
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->config['timeout'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json'
            ]
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        if ($curl_error) {
            $this->debugLog("CURL Error: {$curl_error}");
            return [
                'success' => false,
                'error' => "API request failed: {$curl_error}"
            ];
        }
        
        $this->debugLog("API Response Code: {$http_code}");
        $this->debugLog("API Response: " . substr($response, 0, 200));
        
        if ($http_code !== 200) {
            return [
                'success' => false,
                'error' => "API returned HTTP {$http_code}",
                'http_code' => $http_code
            ];
        }
        
        // Parse response
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'error' => 'Failed to parse API response: ' . json_last_error_msg()
            ];
        }
        
        // Check for API errors
        if (isset($data['error'])) {
            return [
                'success' => false,
                'error' => $data['error']
            ];
        }
        
        // Parse results
        if (!isset($data['results']) || !is_array($data['results']) || count($data['results']) === 0) {
            return [
                'success' => false,
                'error' => 'No tax data found for this ZIP code'
            ];
        }
        
        $result = $data['results'][0];
        
        $rate_state = floatval($result['stateSalesTax'] ?? 0);
        $rate_county = floatval($result['countySalesTax'] ?? 0);
        $rate_city = floatval($result['citySalesTax'] ?? 0);
        $rate_special = floatval($result['districtSalesTax'] ?? 0);
        
        return [
            'success' => true,
            'zip_code' => $zip_code,
            'rate_state' => $rate_state,
            'rate_county' => $rate_county,
            'rate_city' => $rate_city,
            'rate_special' => $rate_special,
            'rate_combined' => $rate_state + $rate_county + $rate_city + $rate_special,
            'state' => $result['geoState'] ?? '',
            'county' => $result['geoCounty'] ?? '',
            'city' => $result['geoCity'] ?? '',
            'freight_taxable' => isset($result['txbFreight']) && $result['txbFreight'] === 'Y',
            'cached' => false
        ];
    }
    
    /**
     * Clean ZIP code
     * 
     * @param string $zip_code ZIP code
     * @return string Cleaned ZIP code
     */
    private function cleanZipCode($zip_code) {
        // Remove any spaces, dashes, or non-numeric characters
        return preg_replace('/[^0-9]/', '', trim($zip_code));
    }
    
    /**
     * Validate ZIP code format
     * 
     * @param string $zip_code ZIP code
     * @return bool
     */
    private function isValidZipCode($zip_code) {
        // Must be 5 or 9 digits
        return preg_match('/^\d{5}(\d{4})?$/', $zip_code);
    }
    
    /**
     * Check rate limiting
     * 
     * @return bool
     */
    private function checkRateLimit() {
        $max_requests = $this->config['max_requests_per_hour'];
        return $this->request_count < $max_requests;
    }
    
    /**
     * Load cache from file
     */
    private function loadCache() {
        $cache_file = $this->config['cache_path'];
        
        // CRITICAL: Ensure cache_path is a string
        if (!is_string($cache_file)) {
            // Try to convert to string
            if (is_object($cache_file)) {
                if (method_exists($cache_file, '__toString')) {
                    $cache_file = (string)$cache_file;
                } else if (method_exists($cache_file, 'toString')) {
                    $cache_file = $cache_file->toString();
                } else {
                    // Cannot convert, use default
                    $cache_file = __DIR__ . '/../cache/tax_rates.json';
                }
            } else if (is_array($cache_file)) {
                // If it's an array, use default
                $cache_file = __DIR__ . '/../cache/tax_rates.json';
            } else {
                // Unknown type, use default
                $cache_file = __DIR__ . '/../cache/tax_rates.json';
            }
            
            // Update config with valid string path
            $this->config['cache_path'] = $cache_file;
            $this->debugLog("WARNING: cache_path was not a string, converted to: {$cache_file}");
        }
        
        if (file_exists($cache_file)) {
            $content = file_get_contents($cache_file);
            $this->cache_data = json_decode($content, true) ?? [];
            $this->debugLog("Loaded " . count($this->cache_data) . " cached entries");
        } else {
            $this->cache_data = [];
            $this->debugLog("No cache file found");
        }
    }
    
    /**
     * Save cache to file
     */
    private function saveCache() {
        $cache_file = $this->config['cache_path'];
        
        // CRITICAL: Ensure cache_path is a string
        if (!is_string($cache_file)) {
            $cache_file = __DIR__ . '/../cache/tax_rates.json';
            $this->config['cache_path'] = $cache_file;
            $this->debugLog("WARNING: cache_path was not a string in saveCache, using default");
        }
        
        $cache_dir = dirname($cache_file);
        
        if (!is_dir($cache_dir)) {
            mkdir($cache_dir, 0755, true);
        }
        
        $result = file_put_contents($cache_file, json_encode($this->cache_data, JSON_PRETTY_PRINT));
        
        if ($result !== false) {
            $this->debugLog("Saved cache to {$cache_file}");
        } else {
            $this->debugLog("ERROR: Failed to save cache to {$cache_file}");
        }
    }
    
    /**
     * Get cached rate
     * 
     * @param string $zip_code ZIP code
     * @return array|null
     */
    private function getCachedRate($zip_code) {
        if (!isset($this->cache_data[$zip_code])) {
            return null;
        }
        
        $cached = $this->cache_data[$zip_code];
        
        // Check if cache is expired
        $ttl = $this->config['cache_ttl'];
        if (time() - $cached['timestamp'] > $ttl) {
            $this->debugLog("Cache expired for ZIP: {$zip_code}");
            unset($this->cache_data[$zip_code]);
            return null;
        }
        
        return $cached['data'];
    }
    
    /**
     * Cache rate data
     * 
     * @param string $zip_code ZIP code
     * @param array $data Rate data
     */
    private function cacheRate($zip_code, $data) {
        $this->cache_data[$zip_code] = [
            'timestamp' => time(),
            'data' => $data
        ];
        
        $this->saveCache();
        $this->debugLog("Cached rate for ZIP: {$zip_code}");
    }
    
    /**
     * Debug logging
     * 
     * @param string $message Message to log
     */
    private function debugLog($message) {
        if ($this->debug) {
            $timestamp = date('Y-m-d H:i:s');
            error_log("[{$timestamp}] TaxCalculator: {$message}");
        }
    }
    
    /**
     * Get statistics
     * 
     * @return array
     */
    public function getStats() {
        return [
            'request_count' => $this->request_count,
            'cache_size' => count($this->cache_data),
            'cache_enabled' => $this->config['cache_enabled']
        ];
    }
}

} // End if (!class_exists('TaxCalculator'))