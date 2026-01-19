<?php
/**
 * Feature Gating Example
 * 
 * This example shows how to control features based on license type
 */

require __DIR__ . '/../vendor/autoload.php';

use TweekersNut\LicenseSDK\LicenseClient;

$license = new LicenseClient(
    'https://license.yourdomain.com',
    file_get_contents(__DIR__ . '/public.pem'),
    __DIR__ . '/license.tnlic'
);

// Validate license
if (!$license->isActivated()) {
    die("Please activate your license first\n");
}

$result = $license->validate();

if (!$result['valid']) {
    die("License invalid: " . $result['reason'] . "\n");
}

echo "=== Application Features ===\n\n";

// Basic features (always available)
echo "✓ Basic Features (included in all licenses)\n";
echo "  - Core functionality\n";
echo "  - Standard support\n";
echo "  - Basic reports\n\n";

// Premium features
if ($license->hasFeature('premium')) {
    echo "✓ Premium Features (UNLOCKED)\n";
    echo "  - Advanced analytics\n";
    echo "  - Priority support\n";
    echo "  - Custom branding\n\n";
    
    // Show premium dashboard
    showPremiumDashboard();
} else {
    echo "🔒 Premium Features (LOCKED)\n";
    echo "  Upgrade to unlock premium features\n\n";
}

// API Access
if ($license->hasFeature('api_access')) {
    echo "✓ API Access (UNLOCKED)\n";
    echo "  - REST API access\n";
    echo "  - Webhooks\n";
    echo "  - API key: " . generateApiKey($result['license_key']) . "\n\n";
} else {
    echo "🔒 API Access (LOCKED)\n";
    echo "  Upgrade to unlock API access\n\n";
}

// Export functionality
if ($license->hasFeature('export')) {
    echo "✓ Export Features (UNLOCKED)\n";
    echo "  - CSV export\n";
    echo "  - PDF reports\n";
    echo "  - Data backup\n\n";
} else {
    echo "🔒 Export Features (LOCKED)\n\n";
}

// Show all enabled features
echo "Enabled features: " . implode(', ', $license->getFeatures()) . "\n";

function showPremiumDashboard() {
    echo "  → Loading premium dashboard...\n";
}

function generateApiKey($licenseKey) {
    return substr(md5($licenseKey), 0, 16);
}
