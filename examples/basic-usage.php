<?php
/**
 * Basic Usage Example
 * 
 * This example shows the simplest way to integrate the TweekersNut License SDK
 */

require __DIR__ . '/../vendor/autoload.php';

use TweekersNut\LicenseSDK\LicenseClient;
use TweekersNut\LicenseSDK\Exceptions\LicenseException;

// Initialize the license client
$license = new LicenseClient(
    'https://license.yourdomain.com',  // Your license server URL
    file_get_contents(__DIR__ . '/public.pem'),  // Public key
    __DIR__ . '/license.tnlic'  // License file storage
);

// Check if license is already activated
if (!$license->isActivated()) {
    echo "No license found. Please activate:\n";
    echo "License Key: ";
    $licenseKey = trim(fgets(STDIN));
    
    try {
        $result = $license->activate($licenseKey);
        echo "✓ " . $result['message'] . "\n";
    } catch (LicenseException $e) {
        die("✗ Activation failed: " . $e->getMessage() . "\n");
    }
}

// Validate the license
try {
    $result = $license->validate(true);  // true = online validation
    
    if ($result['valid']) {
        echo "✓ License is valid!\n";
        echo "License Key: " . $result['license_key'] . "\n";
        
        // Run your application
        echo "\n🚀 Starting application...\n";
        runYourApplication();
    } else {
        die("✗ License invalid: " . $result['reason'] . "\n");
    }
} catch (LicenseException $e) {
    die("✗ Validation error: " . $e->getMessage() . "\n");
}

function runYourApplication() {
    echo "Application is running with valid license!\n";
    // Your application logic here
}
