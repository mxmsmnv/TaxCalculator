<?php namespace ProcessWire;

/**
 * Tax Calculator Test Page
 * URL: /tax/
 * Template: tax
 */

// Get root URL safely
$rootUrl = '/';
if (isset($config) && is_object($config)) {
    if (isset($config->urls) && is_object($config->urls)) {
        $rootUrl = $config->urls->httpRoot ?: $config->urls->root ?: '/';
    }
}
// Clean double slashes
$rootUrl = rtrim($rootUrl, '/') . '/';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>US Sales Tax Calculator</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900 mb-2">US Sales Tax Calculator</h1>
            <p class="text-gray-600 mb-4">
                Accurate sales tax calculation using <strong>zip.tax</strong> API
            </p>
            <p class="text-sm text-gray-500">
                <strong>API Endpoint:</strong> <code class="bg-gray-100 px-2 py-1 rounded"><?= $rootUrl ?>api/tax/</code>
            </p>
        </div>

        <!-- Calculator Form -->
        <div class="mb-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4 pb-2 border-b-2 border-gray-200">Calculate Sales Tax</h2>
            
            <div class="grid md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        ZIP Code <span class="text-red-600">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="zip_code" 
                        placeholder="e.g., 19081"
                        class="w-full px-4 py-2 border border-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        maxlength="10"
                        value="19081"
                    >
                    <p class="text-xs text-gray-500 mt-1">5 or 9 digit US ZIP code</p>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Purchase Amount <span class="text-red-600">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-2 text-gray-600">$</span>
                        <input 
                            type="number" 
                            id="amount" 
                            value="100.00"
                            step="0.01"
                            min="0.01"
                            max="1000000"
                            placeholder="100.00"
                            class="w-full pl-8 pr-4 py-2 border border-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        >
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Amount before tax</p>
                </div>
            </div>
            
            <button 
                onclick="calculateTax()"
                class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium transition-colors"
            >
                Calculate Sales Tax
            </button>
        </div>

        <!-- Loading State -->
        <div id="loading" class="hidden mb-8">
            <div class="border border-blue-300 bg-blue-50 px-4 py-3">
                <p class="text-blue-800 font-medium">Calculating tax rates...</p>
            </div>
        </div>

        <!-- Error State -->
        <div id="error" class="hidden mb-8">
            <div class="border border-red-300 bg-red-50 px-4 py-3">
                <p class="text-red-800">
                    <strong>Error:</strong> <span id="error_message"></span>
                </p>
            </div>
        </div>

        <!-- Results -->
        <div id="results" class="hidden">
            <!-- Location Info -->
            <div class="mb-8">
                <h2 class="text-xl font-bold text-gray-900 mb-4 pb-2 border-b-2 border-gray-200">Location Information</h2>
                
                <table class="w-full border border-gray-300">
                    <tbody>
                        <tr class="border-b border-gray-300">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700 w-1/3">ZIP Code</td>
                            <td class="px-4 py-3 text-gray-900" id="location_zip">-</td>
                        </tr>
                        <tr class="border-b border-gray-300">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">City</td>
                            <td class="px-4 py-3 text-gray-900" id="location_city">-</td>
                        </tr>
                        <tr class="border-b border-gray-300">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">County</td>
                            <td class="px-4 py-3 text-gray-900" id="location_county">-</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">State</td>
                            <td class="px-4 py-3 text-gray-900" id="location_state">-</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Tax Rates -->
            <div class="mb-8">
                <h2 class="text-xl font-bold text-gray-900 mb-4 pb-2 border-b-2 border-gray-200">Tax Rates Breakdown</h2>
                
                <table class="w-full border border-gray-300">
                    <tbody>
                        <tr class="border-b border-gray-300">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700 w-1/3">State Tax</td>
                            <td class="px-4 py-3 text-gray-900" id="rate_state">0.000%</td>
                        </tr>
                        <tr class="border-b border-gray-300">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">County Tax</td>
                            <td class="px-4 py-3 text-gray-900" id="rate_county">0.000%</td>
                        </tr>
                        <tr class="border-b border-gray-300">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">City Tax</td>
                            <td class="px-4 py-3 text-gray-900" id="rate_city">0.000%</td>
                        </tr>
                        <tr class="border-b border-gray-300">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">Special Tax</td>
                            <td class="px-4 py-3 text-gray-900" id="rate_special">0.000%</td>
                        </tr>
                        <tr class="bg-gray-100">
                            <td class="px-4 py-3 font-bold text-gray-900">Combined Rate</td>
                            <td class="px-4 py-3 font-bold text-blue-600" id="rate_combined">0.000%</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Calculation Summary -->
            <div class="mb-8">
                <h2 class="text-xl font-bold text-gray-900 mb-4 pb-2 border-b-2 border-gray-200">Tax Calculation</h2>
                
                <table class="w-full border border-gray-300">
                    <tbody>
                        <tr class="border-b border-gray-300">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700 w-1/3">Subtotal</td>
                            <td class="px-4 py-3 text-gray-900" id="calc_subtotal">$0.00</td>
                        </tr>
                        <tr class="border-b border-gray-300">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">Sales Tax</td>
                            <td class="px-4 py-3 text-gray-900" id="calc_tax">$0.00</td>
                        </tr>
                        <tr class="bg-gray-100">
                            <td class="px-4 py-3 font-bold text-gray-900">Total Amount</td>
                            <td class="px-4 py-3 font-bold text-blue-600 text-lg" id="calc_total">$0.00</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Additional Information -->
            <div class="mb-8">
                <h2 class="text-xl font-bold text-gray-900 mb-4 pb-2 border-b-2 border-gray-200">Additional Information</h2>
                
                <table class="w-full border border-gray-300">
                    <tbody>
                        <tr class="border-b border-gray-300">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700 w-1/3">Freight Taxable</td>
                            <td class="px-4 py-3 text-gray-900" id="freight_taxable">-</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">Data Source</td>
                            <td class="px-4 py-3 text-gray-900" id="data_source">-</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Examples -->
        <div class="border-t-2 border-gray-200 pt-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Example ZIP Codes</h2>
            <p class="text-gray-600 mb-4">Click to test with example locations:</p>
            
            <div class="grid md:grid-cols-3 gap-4">
                <button onclick="quickTest('19081')" class="px-4 py-3 border border-gray-400 hover:border-blue-500 hover:bg-blue-50 transition-colors text-left">
                    <p class="font-bold text-gray-900">19081</p>
                    <p class="text-sm text-gray-600">Swarthmore, PA</p>
                </button>
                <button onclick="quickTest('90210')" class="px-4 py-3 border border-gray-400 hover:border-blue-500 hover:bg-blue-50 transition-colors text-left">
                    <p class="font-bold text-gray-900">90210</p>
                    <p class="text-sm text-gray-600">Beverly Hills, CA</p>
                </button>
                <button onclick="quickTest('10001')" class="px-4 py-3 border border-gray-400 hover:border-blue-500 hover:bg-blue-50 transition-colors text-left">
                    <p class="font-bold text-gray-900">10001</p>
                    <p class="text-sm text-gray-600">New York, NY</p>
                </button>
            </div>
        </div>
    </div>

    <script>
        const API_URL = '<?= $rootUrl ?>api/tax/';
        
        async function calculateTax() {
            const zip_code = document.getElementById('zip_code').value.trim();
            const amount = parseFloat(document.getElementById('amount').value);
            
            // Hide previous results
            document.getElementById('results').classList.add('hidden');
            document.getElementById('error').classList.add('hidden');
            
            // Validate input
            if (!zip_code) {
                showError('Please enter a ZIP code');
                return;
            }
            
            if (!amount || amount <= 0) {
                showError('Please enter a valid amount');
                return;
            }
            
            // Show loading
            document.getElementById('loading').classList.remove('hidden');
            
            try {
                console.log('Sending request to:', API_URL);
                console.log('Data:', { zip_code, amount });
                
                const response = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        zip_code: zip_code,
                        amount: amount
                    })
                });
                
                console.log('Response status:', response.status);
                
                // Get response text first
                const responseText = await response.text();
                console.log('Response text:', responseText);
                
                // Hide loading
                document.getElementById('loading').classList.add('hidden');
                
                // Try to parse JSON
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (e) {
                    console.error('JSON parse error:', e);
                    showError('Invalid response from server: ' + responseText.substring(0, 100));
                    return;
                }
                
                console.log('Parsed data:', data);
                
                if (data.success) {
                    displayResults(data);
                } else {
                    showError(data.error || 'An error occurred');
                }
            } catch (error) {
                console.error('Fetch error:', error);
                document.getElementById('loading').classList.add('hidden');
                showError('Network error: ' + error.message);
            }
        }
        
        function displayResults(data) {
            // Location
            document.getElementById('location_zip').textContent = document.getElementById('zip_code').value;
            document.getElementById('location_city').textContent = data.location.city || '-';
            document.getElementById('location_county').textContent = data.location.county || '-';
            document.getElementById('location_state').textContent = data.location.state || '-';
            
            // Tax rates
            document.getElementById('rate_state').textContent = formatPercent(data.rates.state);
            document.getElementById('rate_county').textContent = formatPercent(data.rates.county);
            document.getElementById('rate_city').textContent = formatPercent(data.rates.city);
            document.getElementById('rate_special').textContent = formatPercent(data.rates.special);
            document.getElementById('rate_combined').textContent = formatPercent(data.rates.combined);
            
            // Calculation
            document.getElementById('calc_subtotal').textContent = '$' + data.amount.toFixed(2);
            document.getElementById('calc_tax').textContent = '$' + data.tax_amount.toFixed(2);
            document.getElementById('calc_total').textContent = '$' + data.total.toFixed(2);
            
            // Additional info
            document.getElementById('freight_taxable').textContent = data.freight_taxable ? 'Yes' : 'No';
            document.getElementById('data_source').textContent = data.cached ? 'Cache' : 'API';
            
            // Show results
            document.getElementById('results').classList.remove('hidden');
        }
        
        function formatPercent(value) {
            return (value * 100).toFixed(3) + '%';
        }
        
        function showError(message) {
            document.getElementById('error_message').textContent = message;
            document.getElementById('error').classList.remove('hidden');
        }
        
        function quickTest(zip) {
            document.getElementById('zip_code').value = zip;
            calculateTax();
        }
        
        // Enter key support
        document.getElementById('zip_code').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                calculateTax();
            }
        });
        
        document.getElementById('amount').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                calculateTax();
            }
        });
    </script>
</body>
</html>