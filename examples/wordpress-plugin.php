<?php
/**
 * WordPress Plugin Integration Example
 * 
 * Shows how to integrate the license SDK into a WordPress plugin
 */

/*
Plugin Name: My Premium Plugin
Description: A premium plugin with license validation
Version: 1.0.0
*/

require __DIR__ . '/vendor/autoload.php';

use TweekersNut\LicenseSDK\LicenseClient;
use TweekersNut\LicenseSDK\Exceptions\LicenseException;

class MyPremiumPlugin {
    private LicenseClient $license;
    private bool $isValid = false;
    
    public function __construct() {
        // Initialize license client
        $this->license = new LicenseClient(
            'https://license.yourdomain.com',
            file_get_contents(plugin_dir_path(__FILE__) . 'public.pem'),
            plugin_dir_path(__FILE__) . 'license.tnlic'
        );
        
        // Check license on admin init
        add_action('admin_init', [$this, 'checkLicense']);
        
        // Add license settings page
        add_action('admin_menu', [$this, 'addLicensePage']);
        
        // Only load features if license is valid
        if ($this->isLicenseValid()) {
            $this->loadFeatures();
        }
    }
    
    public function checkLicense() {
        if (!$this->license->isActivated()) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error"><p>';
                echo '<strong>License Required:</strong> Please activate your license to use this plugin. ';
                echo '<a href="' . admin_url('admin.php?page=my-plugin-license') . '">Activate Now</a>';
                echo '</p></div>';
            });
            return;
        }
        
        try {
            $result = $this->license->validate(true);
            
            if ($result['valid']) {
                $this->isValid = true;
            } else {
                add_action('admin_notices', function() use ($result) {
                    echo '<div class="notice notice-error"><p>';
                    echo '<strong>License Error:</strong> ' . esc_html($result['reason']);
                    echo '</p></div>';
                });
            }
        } catch (LicenseException $e) {
            add_action('admin_notices', function() use ($e) {
                echo '<div class="notice notice-error"><p>';
                echo '<strong>License Validation Error:</strong> ' . esc_html($e->getMessage());
                echo '</p></div>';
            });
        }
    }
    
    public function addLicensePage() {
        add_menu_page(
            'License Settings',
            'My Plugin License',
            'manage_options',
            'my-plugin-license',
            [$this, 'renderLicensePage'],
            'dashicons-lock'
        );
    }
    
    public function renderLicensePage() {
        // Handle activation
        if (isset($_POST['activate_license']) && isset($_POST['license_key'])) {
            $this->handleActivation($_POST['license_key']);
        }
        
        // Handle deactivation
        if (isset($_POST['deactivate_license'])) {
            $this->handleDeactivation();
        }
        
        ?>
        <div class="wrap">
            <h1>License Settings</h1>
            
            <?php if ($this->license->isActivated()): ?>
                <div class="notice notice-success">
                    <p><strong>✓ License Active</strong></p>
                </div>
                
                <?php
                $info = $this->license->getLicenseInfo();
                $features = $this->license->getFeatures();
                ?>
                
                <table class="form-table">
                    <tr>
                        <th>License Key</th>
                        <td><code><?php echo esc_html($info['license_key']); ?></code></td>
                    </tr>
                    <tr>
                        <th>Activated</th>
                        <td><?php echo esc_html($info['activated_at']); ?></td>
                    </tr>
                    <tr>
                        <th>Features</th>
                        <td><?php echo esc_html(implode(', ', $features)); ?></td>
                    </tr>
                </table>
                
                <form method="post">
                    <?php wp_nonce_field('deactivate_license'); ?>
                    <button type="submit" name="deactivate_license" class="button">Deactivate License</button>
                </form>
                
            <?php else: ?>
                <form method="post">
                    <?php wp_nonce_field('activate_license'); ?>
                    <table class="form-table">
                        <tr>
                            <th><label for="license_key">License Key</label></th>
                            <td>
                                <input type="text" id="license_key" name="license_key" class="regular-text" required>
                                <p class="description">Enter your license key to activate this plugin</p>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button('Activate License', 'primary', 'activate_license'); ?>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }
    
    private function handleActivation($licenseKey) {
        try {
            $result = $this->license->activate($licenseKey);
            add_settings_error('license', 'license_activated', 'License activated successfully!', 'success');
        } catch (LicenseException $e) {
            add_settings_error('license', 'license_error', 'Activation failed: ' . $e->getMessage(), 'error');
        }
    }
    
    private function handleDeactivation() {
        try {
            $this->license->deactivate();
            add_settings_error('license', 'license_deactivated', 'License deactivated successfully!', 'success');
        } catch (LicenseException $e) {
            add_settings_error('license', 'license_error', 'Deactivation failed: ' . $e->getMessage(), 'error');
        }
    }
    
    private function isLicenseValid(): bool {
        if (!$this->license->isActivated()) {
            return false;
        }
        
        try {
            $result = $this->license->validate();
            return $result['valid'];
        } catch (LicenseException $e) {
            return false;
        }
    }
    
    private function loadFeatures() {
        // Load premium features only if license is valid
        if ($this->license->hasFeature('premium')) {
            require_once plugin_dir_path(__FILE__) . 'includes/premium-features.php';
        }
        
        if ($this->license->hasFeature('api_access')) {
            require_once plugin_dir_path(__FILE__) . 'includes/api-features.php';
        }
    }
}

// Initialize plugin
new MyPremiumPlugin();
