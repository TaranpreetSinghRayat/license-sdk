<?php

namespace TweekersNut\LicenseSDK;

use TweekersNut\LicenseSDK\Exceptions\LicenseException;
use TweekersNut\LicenseSDK\Exceptions\ValidationException;
use TweekersNut\LicenseSDK\Exceptions\NetworkException;

/**
 * TweekersNut License SDK Client
 * 
 * Official PHP SDK for integrating TweekersNut License Management System
 * 
 * @package TweekersNut\LicenseSDK
 * @version 1.0.0
 */
class LicenseClient
{
    private string $serverUrl;
    private string $publicKey;
    private ?string $licenseFile;
    private ?array $licenseData = null;
    private HardwareFingerprint $hardware;
    private Cache $cache;
    
    /**
     * Initialize the License Client
     * 
     * @param string $serverUrl License server URL (e.g., https://license.yourdomain.com)
     * @param string $publicKey Public key for signature verification (PEM format)
     * @param string|null $licenseFile Path to store license file (optional)
     */
    public function __construct(string $serverUrl, string $publicKey, ?string $licenseFile = null)
    {
        $this->serverUrl = rtrim($serverUrl, '/');
        $this->publicKey = $publicKey;
        $this->licenseFile = $licenseFile;
        $this->hardware = new HardwareFingerprint();
        $this->cache = new Cache();
        
        $this->loadLicense();
    }
    
    /**
     * Activate a license with a license key
     * 
     * @param string $licenseKey The license key to activate
     * @return array Activation result
     * @throws LicenseException
     */
    public function activate(string $licenseKey): array
    {
        $hardware = $this->hardware->collect();
        
        $response = $this->apiRequest('POST', '/api/v1/activate', [
            'license_key' => $licenseKey,
            'hardware' => $hardware,
        ]);
        
        if ($response['success'] ?? false) {
            // Save license data
            $this->licenseData = [
                'license_key' => $licenseKey,
                'hardware' => $hardware,
                'activated_at' => date('Y-m-d H:i:s'),
            ];
            
            if ($this->licenseFile) {
                file_put_contents($this->licenseFile, json_encode($this->licenseData));
            }
            
            return [
                'success' => true,
                'message' => $response['message'] ?? 'License activated successfully',
            ];
        }
        
        throw new LicenseException($response['error'] ?? 'Activation failed');
    }
    
    /**
     * Validate the current license
     * 
     * @param bool $online Whether to validate online (true) or offline (false)
     * @return array Validation result
     * @throws ValidationException
     */
    public function validate(bool $online = true): array
    {
        if (!$this->licenseData) {
            throw new ValidationException('No license activated');
        }
        
        // Check cache first
        $cacheKey = 'license_validation_' . md5($this->licenseData['license_key']);
        if ($cached = $this->cache->get($cacheKey)) {
            return $cached;
        }
        
        if ($online) {
            try {
                $result = $this->validateOnline();
                $this->cache->set($cacheKey, $result, 900); // Cache for 15 minutes
                return $result;
            } catch (NetworkException $e) {
                // Fall back to offline validation
                return $this->validateOffline();
            }
        }
        
        return $this->validateOffline();
    }
    
    /**
     * Check if a specific feature is enabled
     * 
     * @param string $featureName Feature name to check
     * @return bool True if feature is enabled
     */
    public function hasFeature(string $featureName): bool
    {
        try {
            $validation = $this->validate();
            $features = $validation['features'] ?? [];
            return in_array($featureName, $features);
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Get all enabled features
     * 
     * @return array List of enabled features
     */
    public function getFeatures(): array
    {
        try {
            $validation = $this->validate();
            return $validation['features'] ?? [];
        } catch (\Exception $e) {
            return [];
        }
    }
    
    /**
     * Deactivate the current license
     * 
     * @return array Deactivation result
     * @throws LicenseException
     */
    public function deactivate(): array
    {
        if (!$this->licenseData) {
            throw new LicenseException('No license to deactivate');
        }
        
        $hardware = $this->hardware->collect();
        
        $response = $this->apiRequest('POST', '/api/v1/deactivate', [
            'license_key' => $this->licenseData['license_key'],
            'hardware' => $hardware,
        ]);
        
        if ($response['success'] ?? false) {
            // Clear license data
            $this->licenseData = null;
            if ($this->licenseFile && file_exists($this->licenseFile)) {
                unlink($this->licenseFile);
            }
            $this->cache->clear();
            
            return [
                'success' => true,
                'message' => 'License deactivated successfully',
            ];
        }
        
        throw new LicenseException($response['error'] ?? 'Deactivation failed');
    }
    
    /**
     * Get license information
     * 
     * @return array|null License data or null if not activated
     */
    public function getLicenseInfo(): ?array
    {
        return $this->licenseData;
    }
    
    /**
     * Check if license is activated
     * 
     * @return bool True if license is activated
     */
    public function isActivated(): bool
    {
        return $this->licenseData !== null;
    }
    
    /**
     * Validate license online with server
     * 
     * @return array Validation result
     * @throws NetworkException
     */
    private function validateOnline(): array
    {
        $hardware = $this->hardware->collect();
        
        try {
            $response = $this->apiRequest('POST', '/api/v1/activate', [
                'license_key' => $this->licenseData['license_key'],
                'hardware' => $hardware,
            ]);
            
            if ($response['success'] ?? false) {
                return [
                    'valid' => true,
                    'license_key' => $this->licenseData['license_key'],
                    'features' => $response['features'] ?? [],
                    'expires_at' => $response['expires_at'] ?? null,
                ];
            }
            
            return [
                'valid' => false,
                'reason' => $response['error'] ?? 'Validation failed',
            ];
        } catch (\Exception $e) {
            throw new NetworkException('Network error: ' . $e->getMessage());
        }
    }
    
    /**
     * Validate license offline (basic check)
     * 
     * @return array Validation result
     */
    private function validateOffline(): array
    {
        if (!$this->licenseData) {
            return ['valid' => false, 'reason' => 'No license data'];
        }
        
        // Basic offline validation
        return [
            'valid' => true,
            'license_key' => $this->licenseData['license_key'],
            'offline' => true,
            'message' => 'Offline validation (limited)',
        ];
    }
    
    /**
     * Load license from file
     */
    private function loadLicense(): void
    {
        if ($this->licenseFile && file_exists($this->licenseFile)) {
            $data = file_get_contents($this->licenseFile);
            $this->licenseData = json_decode($data, true);
        }
    }
    
    /**
     * Make API request to license server
     * 
     * @param string $method HTTP method
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @return array Response data
     * @throws NetworkException
     */
    private function apiRequest(string $method, string $endpoint, array $data = []): array
    {
        $url = $this->serverUrl . $endpoint;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'User-Agent: TweekersNut-License-SDK-PHP/1.0',
        ]);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new NetworkException("cURL error: $error");
        }
        
        if ($httpCode >= 500) {
            throw new NetworkException("Server error: HTTP $httpCode");
        }
        
        return json_decode($response, true) ?? [];
    }
}
