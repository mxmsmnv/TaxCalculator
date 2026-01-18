# Tax Calculator for ProcessWire

A flexible US sales tax calculator for ProcessWire CMS that uses the zip.tax API to calculate accurate sales tax rates based on ZIP codes with automatic caching for optimal performance.

## Features

- **Accurate tax calculations**: Real-time sales tax rates for any US ZIP code
- **Detailed rate breakdown**: Separate state, county, city, and special district taxes
- **Smart caching system**: Minimizes API calls with configurable TTL (Time To Live)
- **REST API endpoint**: JSON API for integrating with other systems
- **User-friendly interface**: Clean, responsive web interface built with Tailwind CSS
- **Location information**: Returns city, county, and state for each ZIP code
- **Rate limiting protection**: Built-in safeguards against API quota overages
- **Freight taxability**: Indicates whether freight/shipping is taxable in the location

## Requirements

- ProcessWire 3.x
- PHP 7.4 or higher
- cURL extension enabled
- JSON extension enabled
- Write access to cache directory
- zip.tax API key

## Installation

### 1. Copy Files

Copy the following files to your ProcessWire installation:

```
site/
├── classes/
│   └── TaxCalculator.php
├── templates/
│   ├── tax.php
│   └── api-tax.php
└── config.php (merge configuration into your existing config)
```

### 2. Configure zip.tax API

Add your API configuration to `site/config.php`:

```php
// Tax Calculator Configuration
$config->taxCalculator = [
    'api_key' => 'YOUR_ZIP_TAX_API_KEY',
    'api_endpoint' => 'https://api.zip-tax.com/request/v60',
    'cache_enabled' => true,
    'cache_ttl' => 86400,  // 24 hours
    'cache_path' => $config->paths->cache . 'tax_rates.json',
    'debug' => $config->debug
];
```

### 3. Create Cache Directory

Ensure the cache directory exists and is writable:

```bash
mkdir -p site/assets/cache/
chmod 755 site/assets/cache/
```

### 4. Create Pages in ProcessWire

Create two pages in your ProcessWire admin:

#### Tax Calculator Page
- **Template**: tax
- **URL**: /tax/
- **Title**: US Sales Tax Calculator
- **Summary**: Calculate sales tax for any US ZIP code

#### API Endpoint Page
- **Template**: api-tax
- **URL**: /api/tax/
- **Title**: Tax Calculator API

## Usage

### Web Interface

Navigate to `/tax/` on your site to access the calculator interface. Users can:

1. Enter a US ZIP code (5 or 9 digits)
2. Enter purchase amount
3. Click "Calculate Sales Tax"
4. View detailed tax breakdown and location information

### API Endpoint

The API endpoint is available at `/api/tax/`

#### Request

```bash
curl -X POST https://yourdomain.com/api/tax/ \
  -H "Content-Type: application/json" \
  -d '{
    "zip_code": "19081",
    "amount": 100.00
  }'
```

#### Response (Success - Cached)

```json
{
  "success": true,
  "zip_code": "19081",
  "amount": 100,
  "tax_amount": 6.00,
  "total": 106.00,
  "rates": {
    "state": 0.06,
    "county": 0,
    "city": 0,
    "special": 0,
    "combined": 0.06
  },
  "location": {
    "state": "PA",
    "county": "DELAWARE",
    "city": "SWARTHMORE"
  },
  "freight_taxable": true,
  "cached": true,
  "timestamp": 1737170000,
  "endpoint": "/api/tax/"
}
```

#### Response (Success - Fresh API Call)

```json
{
  "success": true,
  "zip_code": "90210",
  "amount": 100,
  "tax_amount": 9.50,
  "total": 109.50,
  "rates": {
    "state": 0.0725,
    "county": 0.0025,
    "city": 0,
    "special": 0.0175,
    "combined": 0.095
  },
  "location": {
    "state": "CA",
    "county": "LOS ANGELES",
    "city": "BEVERLY HILLS"
  },
  "freight_taxable": false,
  "cached": false,
  "timestamp": 1737170000,
  "endpoint": "/api/tax/"
}
```

#### Response (Error - Invalid ZIP Code)

```json
{
  "success": false,
  "error": "Invalid ZIP code format. Expected 5 or 9 digits.",
  "zip_code": "123",
  "timestamp": 1737170000,
  "endpoint": "/api/tax/"
}
```

#### Response (Error - No API Key)

```json
{
  "success": false,
  "error": "API key not configured. Please add your zip.tax API key to site/config.php",
  "timestamp": 1737170000
}
```

### Programmatic Usage

You can also use the calculator directly in your PHP code:

```php
// Load the class
require_once(wire('config')->paths->site . 'classes/TaxCalculator.php');

// Create calculator instance with config
$calculator = new \TaxCalculator(wire('config')->taxCalculator);

// Calculate tax
$result = $calculator->calculateTax('19081', 100.00);

// Check result
if ($result['success']) {
    echo "Tax Amount: $" . $result['tax_amount'] . "\n";
    echo "Total: $" . $result['total'] . "\n";
    echo "Tax Rate: " . ($result['rates']['combined'] * 100) . "%\n";
    echo "Location: " . $result['location']['city'] . ", " . $result['location']['state'] . "\n";
} else {
    echo "Error: " . $result['error'] . "\n";
}

// Get statistics
$stats = $calculator->getStats();
echo "API Requests: " . $stats['request_count'] . "\n";
echo "Cache Size: " . $stats['cache_size'] . " entries\n";
```

## Tax Rate Structure

The calculator returns detailed breakdowns of all applicable taxes:

| Tax Type | Description | Example (Beverly Hills, CA) |
|----------|-------------|----------------------------|
| State Tax | California state sales tax | 7.25% |
| County Tax | Los Angeles county tax | 0.25% |
| City Tax | Beverly Hills city tax | 0% |
| Special Tax | Special district taxes | 1.75% |
| **Combined** | **Total sales tax rate** | **9.50%** |

### Example Calculations:

- **Philadelphia, PA (19115)**: 8.00% (6% state + 2% county)
- **Chicago, IL (60601)**: 10.25% (6.25% state + 1.75% county + 1.25% city + 1% special)
- **New York, NY (10001)**: 8.875% (4% state + 4.5% city + 0.375% special)
- **Seattle, WA (98101)**: 10.25% (6.5% state + 0.3% county + 3.45% city)
- **Miami, FL (33101)**: 7.00% (6% state + 1% county)

## Configuration Options

### Core Settings

```php
$config->taxCalculator = [
    // Required: Your zip.tax API key
    'api_key' => 'YOUR_API_KEY',
    
    // API endpoint version (v40 or v60)
    'api_endpoint' => 'https://api.zip-tax.com/request/v60',
    
    // Enable caching (highly recommended)
    'cache_enabled' => true,
    
    // Cache duration in seconds (86400 = 24 hours)
    'cache_ttl' => 86400,
    
    // Cache file location
    'cache_path' => $config->paths->cache . 'tax_rates.json',
    
    // Maximum API requests per hour (safety limit)
    'max_requests_per_hour' => 100,
    
    // Request timeout in seconds
    'timeout' => 10,
    
    // Enable debug logging
    'debug' => false
];
```

### Cache Configuration

The cache system automatically:
- Stores tax rates for 24 hours by default (configurable)
- Saves to JSON file for persistence across requests
- Automatically cleans expired entries
- Can be disabled if needed

**Recommended cache settings:**
- **Development**: `cache_ttl` = 3600 (1 hour)
- **Production**: `cache_ttl` = 86400 (24 hours)
- **High-volume**: `cache_ttl` = 604800 (7 days)

## zip.tax API Setup

1. Go to [zip.tax](https://zip-tax.com/)
2. Sign up for an account
3. Choose a plan:
   - **Free**: 100 requests/month
   - **Starter**: $9/month - 1,000 requests
   - **Basic**: $19/month - 5,000 requests
   - **Pro**: $49/month - 25,000 requests
4. Copy your API key from the dashboard
5. Add the API key to your config.php

### API Plans Comparison

| Plan | Requests/Month | Cost | Best For |
|------|---------------|------|----------|
| Free | 100 | $0 | Testing/Development |
| Starter | 1,000 | $9 | Small stores |
| Basic | 5,000 | $19 | Medium stores |
| Pro | 25,000 | $49 | Large stores |

**Note**: With caching enabled, you only consume 1 API request per unique ZIP code within the cache TTL period.

## Security

- Input validation for ZIP code format (5 or 9 digits only)
- Sanitization of all user inputs using ProcessWire's sanitizer
- API endpoint validates request method (POST only)
- CORS headers properly configured
- Maximum amount validation ($1,000,000 limit)
- API key never exposed in responses
- Rate limiting to prevent quota exhaustion
- SSL verification for API requests

## Caching & Performance

### Cache Benefits

With caching enabled:
- **First request** for a ZIP code: 1 API call
- **Subsequent requests** (within 24 hours): 0 API calls
- Average response time: <10ms (from cache) vs ~200ms (API call)

### Cache File Structure

```json
{
  "19081": {
    "timestamp": 1737170000,
    "data": {
      "success": true,
      "rate_state": 0.06,
      "rate_county": 0,
      ...
    }
  }
}
```

### Cache Management

```php
// Clear cache manually
unlink(wire('config')->paths->cache . 'tax_rates.json');

// Disable caching temporarily
$calculator = new \TaxCalculator([
    'cache_enabled' => false,
    // other config...
]);
```

## Customization

### Modify the User Interface

Edit `templates/tax.php` to customize:
- Form layout and styling
- Results display format
- Example ZIP codes section
- Page header and descriptions

### Modify API Response

Edit `templates/api-tax.php` to:
- Add custom response fields
- Implement authentication
- Add logging for specific requests
- Customize error messages

### Extend Calculator Class

You can extend the `TaxCalculator` class to add features:

```php
class CustomTaxCalculator extends TaxCalculator {
    // Add custom tax exemptions
    public function calculateWithExemption($zip_code, $amount, $exemptionRate = 0) {
        $result = parent::calculateTax($zip_code, $amount);
        if ($result['success']) {
            $exemption = $result['tax_amount'] * $exemptionRate;
            $result['exemption'] = round($exemption, 2);
            $result['tax_after_exemption'] = round($result['tax_amount'] - $exemption, 2);
            $result['total_after_exemption'] = round($amount + $result['tax_after_exemption'], 2);
        }
        return $result;
    }
    
    // Add tax-inclusive pricing
    public function calculateReverse($zip_code, $totalWithTax) {
        $rateData = parent->getTaxRate($zip_code);
        if ($rateData['success']) {
            $amount = $totalWithTax / (1 + $rateData['rate_combined']);
            return $this->calculateTax($zip_code, $amount);
        }
        return $rateData;
    }
}
```

## Troubleshooting

### "API key not configured"
- Verify API key is set in config.php
- Check API key is valid at zip.tax dashboard
- Ensure config array name is exactly `taxCalculator`

### "Route not found" or HTTP 422 errors
- Verify ZIP code is valid (5 digits)
- Check if ZIP code exists in USPS database
- Try with a known valid ZIP code (e.g., 10001)

### "Rate limit exceeded"
- Cache is disabled or not working
- Too many unique ZIP codes in short time
- Increase `max_requests_per_hour` in config
- Check cache file permissions

### Cache not working
- Verify cache directory exists and is writable
- Check `cache_path` in configuration
- Ensure `cache_enabled` is true
- Check PHP error logs for file write errors

### Calculator not loading
- Check that TaxCalculator.php is in site/classes/
- Verify file permissions (644 for files, 755 for directories)
- Check PHP error logs
- Enable debug mode in config

### CORS errors with API
- Verify CORS headers in api-tax.php
- Check if your domain is properly configured
- Test API endpoint with curl first

## Debug Mode

Enable debug mode to troubleshoot issues:

```php
$config->taxCalculator['debug'] = true;
```

Debug logs will appear in your PHP error log with prefix `TaxCalculator:`:

```
[2025-01-18 10:30:45] TaxCalculator: Calculating tax for ZIP: 19081, Amount: $100
[2025-01-18 10:30:45] TaxCalculator: Using cached rate for ZIP: 19081
[2025-01-18 10:30:45] TaxCalculator: Loaded 42 cached entries
```

## Example ZIP Codes for Testing

| ZIP Code | Location | State | Tax Rate |
|----------|----------|-------|----------|
| 19081 | Swarthmore | PA | 6.00% |
| 90210 | Beverly Hills | CA | 9.50% |
| 10001 | New York | NY | 8.875% |
| 33101 | Miami | FL | 7.00% |
| 60601 | Chicago | IL | 10.25% |
| 98101 | Seattle | WA | 10.25% |
| 02101 | Boston | MA | 6.25% |
| 78701 | Austin | TX | 8.25% |

## Error Codes

| HTTP Code | Error | Description |
|-----------|-------|-------------|
| 200 | Success | Tax calculated successfully |
| 400 | Bad Request | Invalid input or validation error |
| 405 | Method Not Allowed | Only POST requests accepted |
| 422 | Unprocessable Entity | Invalid ZIP code (from API) |
| 500 | Server Error | Internal server error |

## API Response Fields

### Success Response

```javascript
{
  success: true,           // Boolean: operation successful
  zip_code: "19081",      // String: queried ZIP code
  amount: 100.00,         // Number: purchase amount
  tax_amount: 6.00,       // Number: calculated tax
  total: 106.00,          // Number: amount + tax
  rates: {
    state: 0.06,          // Number: state tax rate
    county: 0.00,         // Number: county tax rate
    city: 0.00,           // Number: city tax rate
    special: 0.00,        // Number: special district tax rate
    combined: 0.06        // Number: total tax rate
  },
  location: {
    state: "PA",          // String: state abbreviation
    county: "DELAWARE",   // String: county name
    city: "SWARTHMORE"    // String: city name
  },
  freight_taxable: true,  // Boolean: is shipping taxable?
  cached: true,           // Boolean: from cache or fresh API?
  timestamp: 1737170000,  // Number: Unix timestamp
  endpoint: "/api/tax/"   // String: API endpoint URL
}
```

### Error Response

```javascript
{
  success: false,         // Boolean: operation failed
  error: "Error message", // String: error description
  timestamp: 1737170000   // Number: Unix timestamp
}
```

## License

This project is released under the MIT License. You are free to use, modify, and distribute this software.

## Credits

Developed for ProcessWire CMS  
Uses zip.tax API for tax rate data  
Built with Tailwind CSS

## Support

For issues, questions, or contributions:
- Check the [Troubleshooting](#troubleshooting) section
- Enable debug mode for detailed logs
- Contact the developer for assistance

---

**Author:** Maxim Alex  
**Version**: 1.0.0  
**Last Updated**: January 2025  
**Compatibility**: ProcessWire 3.x, PHP 8.3+
