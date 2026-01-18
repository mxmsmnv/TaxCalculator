<?php namespace ProcessWire;

/**
 * Tax Calculator API Endpoint
 * Template: api-tax
 * URL: /api/tax/
 * 
 * POST Request:
 * {
 *   "zip_code": "19081",
 *   "amount": 100.00
 * }
 *
 * Example 1 (PA - Allegheny County):
 * curl -X POST https://yourdomain.com/api/tax/ \
 *   -H "Content-Type: application/json" \
 *   -d '{"zip_code":"15102","amount":100}'
 *
 * Example 2 (PA - Philadelphia):
 * curl -X POST https://yourdomain.com/api/tax/ \
 *   -H "Content-Type: application/json" \
 *   -d '{"zip_code":"19115","amount":100}'

 *
 * Response Example (Success - Cached):
 * {
 *   "success": true,
 *   "zip_code": "15102",
 *   "amount": 100,
 *   "tax_amount": 7,
 *   "total": 107,
 *   "rates": {
 *     "state": 0.06,
 *     "county": 0.01,
 *     "city": 0,
 *     "special": 0,
 *     "combined": 0.07
 *   },
 *   "location": {
 *     "state": "PA",
 *     "county": "ALLEGHENY",
 *     "city": "BETHEL PARK"
 *   },
 *   "freight_taxable": true,
 *   "cached": true,
 *   "timestamp": 1767724239,
 *   "endpoint": "/api/tax/"
 * }
 *
 * Response Example (Success - Fresh):
 * {
 *   "success": true,
 *   "zip_code": "19115",
 *   "amount": 100,
 *   "tax_amount": 8,
 *   "total": 108,
 *   "rates": {
 *     "state": 0.06,
 *     "county": 0.02,
 *     "city": 0,
 *     "special": 0,
 *     "combined": 0.08
 *   },
 *   "location": {
 *     "state": "PA",
 *     "county": "PHILADELPHIA",
 *     "city": "PHILADELPHIA"
 *   },
 *   "freight_taxable": true,
 *   "cached": false,
 *   "timestamp": 1767724254,
 *   "endpoint": "/api/tax/"
 * }
 *
 * Response Example (Error - Invalid ZIP):
 * {
 *   "success": false,
 *   "error": "API returned HTTP 422",
 *   "http_code": 422,
 *   "timestamp": 1767724269,
 *   "endpoint": "/api/tax/"
 * }
 */

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight request
if ($input->requestMethod() === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only accept POST requests
if ($input->requestMethod() !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed. Use POST.'
    ]);
    exit;
}

try {
    // Get raw POST data
    $rawData = file_get_contents('php://input');
    
    // Try to parse JSON
    $data = json_decode($rawData, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new \Exception('Invalid JSON: ' . json_last_error_msg());
    }
    
    // Validate required fields
    if (!isset($data['zip_code']) || empty($data['zip_code'])) {
        throw new \Exception('Missing required field: zip_code');
    }
    
    $zip_code = $sanitizer->text($data['zip_code']);
    $amount = isset($data['amount']) ? floatval($data['amount']) : 100.00;
    
    // Validate amount
    if ($amount <= 0) {
        throw new \Exception('Amount must be greater than 0');
    }
    
    if ($amount > 1000000) {
        throw new \Exception('Amount exceeds maximum allowed value');
    }
    
    // Load TaxCalculator class if not already loaded
    if (!class_exists('TaxCalculator')) {
        $calculatorPath = wire('config')->paths->site . 'classes/TaxCalculator.php';
        if (!file_exists($calculatorPath)) {
            throw new \Exception('TaxCalculator class not found at: ' . $calculatorPath);
        }
        require_once($calculatorPath);
    }
    
    // Get tax calculator config
    $taxConfig = wire('config')->taxCalculator;
    if (!isset($taxConfig) || !is_array($taxConfig)) {
        throw new \Exception('Tax calculator configuration not found in site/config.php');
    }
    
    // Validate API key
    if (empty($taxConfig['api_key'])) {
        throw new \Exception('API key not configured. Please add your zip.tax API key to site/config.php');
    }
    
    // Get cache path (ensure it's a string) - CRITICAL!
    $cachePath = (string)wire('config')->paths->cache . 'tax_rates.json';
    
    // Override if provided in config AND it's already a valid string
    if (isset($taxConfig['cache_path'])) {
        if (is_string($taxConfig['cache_path']) && !empty($taxConfig['cache_path'])) {
            $cachePath = $taxConfig['cache_path'];
        } else if (is_object($taxConfig['cache_path']) && method_exists($taxConfig['cache_path'], '__toString')) {
            $cachePath = (string)$taxConfig['cache_path'];
        }
        // If it's an array or invalid - ignore it and use default $cachePath
    }
    
    // Final validation - must be a string
    if (!is_string($cachePath) || empty($cachePath)) {
        throw new \Exception('Cache path is invalid. Check your configuration.');
    }
    
    // Create calculator instance
    $calculator = new \TaxCalculator([
        'api_key' => $taxConfig['api_key'],
        'cache_path' => $cachePath,  // Guaranteed to be a valid string now
        'cache_enabled' => isset($taxConfig['cache_enabled']) ? $taxConfig['cache_enabled'] : true,
        'cache_ttl' => isset($taxConfig['cache_ttl']) ? $taxConfig['cache_ttl'] : 86400,
        'debug' => wire('config')->debug
    ]);
    
    // Calculate tax
    $result = $calculator->calculateTax($zip_code, $amount);
    
    // Add metadata
    $result['timestamp'] = time();
    $result['endpoint'] = '/api/tax/';
    
    // Return result
    http_response_code($result['success'] ? 200 : 400);
    echo json_encode($result, JSON_PRETTY_PRINT);
    
} catch (\Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => time()
    ], JSON_PRETTY_PRINT);
}

// Prevent template output
exit;