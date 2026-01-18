<?php namespace ProcessWire;

// Tax Calculator Configuration
$config->taxCalculator = [
    'api_key' => '',
    'api_endpoint' => 'https://api.zip-tax.com/request/v40',
    'cache_enabled' => true,
    'cache_ttl' => 86400,
    'cache_path' => $config->paths->cache . 'tax_rates.json',
    'debug' => $config->debug
];
