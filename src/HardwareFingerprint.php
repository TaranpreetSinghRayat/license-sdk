<?php

namespace TweekersNut\LicenseSDK;

/**
 * Hardware Fingerprint Collection
 * 
 * Collects hardware information for license binding
 * Excludes removable storage (USB drives, external drives)
 */
class HardwareFingerprint
{
    /**
     * Collect hardware information
     * 
     * @return array Hardware components
     */
    public function collect(): array
    {
        return [
            'cpu_id' => $this->getCpuId(),
            'disk_serial' => $this->getSystemDiskSerial(),
            'mac_address' => $this->getMacAddress(),
            'motherboard_serial' => $this->getMotherboardSerial(),
            'tpm_id' => null, // TPM support can be added
            'os_type' => PHP_OS_FAMILY,
            'os_version' => php_uname('r'),
            'hostname' => gethostname(),
        ];
    }
    
    /**
     * Get CPU ID
     * 
     * @return string|null CPU identifier
     */
    private function getCpuId(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = @shell_exec('wmic cpu get ProcessorId 2>&1');
            if ($output && preg_match('/\w{8,}/', $output, $matches)) {
                return trim($matches[0]);
            }
        } elseif (PHP_OS_FAMILY === 'Linux') {
            $cpuinfo = @file_get_contents('/proc/cpuinfo');
            if ($cpuinfo && preg_match('/Serial\s+:\s+(\w+)/', $cpuinfo, $matches)) {
                return $matches[1];
            }
        } elseif (PHP_OS_FAMILY === 'Darwin') {
            $output = @shell_exec('sysctl -n machdep.cpu.brand_string 2>&1');
            if ($output) {
                return md5(trim($output));
            }
        }
        
        return null;
    }
    
    /**
     * Get system disk serial (primary disk only, excludes USB/external)
     * 
     * @return string|null System disk serial
     */
    private function getSystemDiskSerial(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            // Get only PHYSICALDRIVE0 (system drive)
            $output = @shell_exec('wmic diskdrive where "DeviceID=\'\\\\\\\\.\\\\PHYSICALDRIVE0\'" get SerialNumber 2>&1');
            if ($output && preg_match('/\w+/', $output, $matches)) {
                return trim($matches[0]);
            }
        } elseif (PHP_OS_FAMILY === 'Linux') {
            // Get root filesystem disk only
            $output = @shell_exec('df / | tail -1 | awk \'{print $1}\' 2>&1');
            if ($output) {
                $device = trim($output);
                $serial = @shell_exec("udevadm info --query=property --name=$device 2>&1 | grep ID_SERIAL= | cut -d= -f2");
                if ($serial) {
                    return trim($serial);
                }
            }
        } elseif (PHP_OS_FAMILY === 'Darwin') {
            $output = @shell_exec('diskutil info / | grep "Volume UUID" | awk \'{print $3}\' 2>&1');
            if ($output) {
                return trim($output);
            }
        }
        
        return null;
    }
    
    /**
     * Get primary MAC address
     * 
     * @return string|null MAC address
     */
    private function getMacAddress(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = @shell_exec('getmac /fo csv /nh 2>&1');
            if ($output && preg_match('/([0-9A-F]{2}[:-]){5}([0-9A-F]{2})/i', $output, $matches)) {
                return $matches[0];
            }
        } elseif (PHP_OS_FAMILY === 'Linux') {
            $output = @shell_exec('cat /sys/class/net/*/address 2>&1 | head -n1');
            if ($output && preg_match('/([0-9a-f]{2}:){5}[0-9a-f]{2}/i', $output, $matches)) {
                return $matches[0];
            }
        } elseif (PHP_OS_FAMILY === 'Darwin') {
            $output = @shell_exec('ifconfig en0 | grep ether | awk \'{print $2}\' 2>&1');
            if ($output) {
                return trim($output);
            }
        }
        
        return null;
    }
    
    /**
     * Get motherboard serial
     * 
     * @return string|null Motherboard serial
     */
    private function getMotherboardSerial(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = @shell_exec('wmic baseboard get SerialNumber 2>&1');
            if ($output && preg_match('/\w+/', $output, $matches)) {
                return trim($matches[0]);
            }
        } elseif (PHP_OS_FAMILY === 'Linux') {
            $output = @shell_exec('sudo dmidecode -s baseboard-serial-number 2>&1');
            if ($output) {
                return trim($output);
            }
        }
        
        return null;
    }
}
