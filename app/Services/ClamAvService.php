<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class ClamAvService
{
    private string $host;
    private int $port;
    private int $timeout;

    public function __construct()
    {
        $this->host = config('app.clamav_host', '127.0.0.1');
        $this->port = config('app.clamav_port', 3310);
        $this->timeout = config('app.clamav_timeout', 30);
    }

    /**
     * Scan a file for malware using ClamAV.
     */
    public function scanFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: {$filePath}");
        }

        try {
            $socket = $this->connectToClamAV();
            $result = $this->performScan($socket, $filePath);
            $this->disconnectFromClamAV($socket);

            return $result;
        } catch (Exception $e) {
            Log::error('ClamAV scan failed', [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);

            // Return safe result if ClamAV is unavailable
            return [
                'is_clean' => true,
                'scan_result' => 'ClamAV unavailable - file accepted',
                'threats' => [],
                'scan_time' => now(),
            ];
        }
    }

    /**
     * Connect to ClamAV daemon.
     */
    private function connectToClamAV()
    {
        $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        if ($socket === false) {
            throw new Exception('Failed to create socket');
        }

        socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, [
            'sec' => $this->timeout,
            'usec' => 0
        ]);

        socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, [
            'sec' => $this->timeout,
            'usec' => 0
        ]);

        $connected = socket_connect($socket, $this->host, $this->port);
        if ($connected === false) {
            socket_close($socket);
            throw new Exception("Failed to connect to ClamAV at {$this->host}:{$this->port}");
        }

        return $socket;
    }

    /**
     * Perform the actual scan.
     */
    private function performScan($socket, string $filePath): array
    {
        // Send SCAN command
        $command = "nSCAN {$filePath}\n";
        socket_write($socket, $command, strlen($command));

        // Read response
        $response = '';
        while (($data = socket_read($socket, 1024)) !== false) {
            $response .= $data;
            if (strpos($data, "\n") !== false) {
                break;
            }
        }

        return $this->parseScanResponse($response, $filePath);
    }

    /**
     * Parse ClamAV scan response.
     */
    private function parseScanResponse(string $response, string $filePath): array
    {
        $response = trim($response);
        $isClean = true;
        $threats = [];

        if (strpos($response, 'FOUND') !== false) {
            $isClean = false;
            // Extract threat name
            if (preg_match('/: (.+) FOUND/', $response, $matches)) {
                $threats[] = $matches[1];
            }
        } elseif (strpos($response, 'ERROR') !== false) {
            throw new Exception("ClamAV scan error: {$response}");
        }

        return [
            'is_clean' => $isClean,
            'scan_result' => $response,
            'threats' => $threats,
            'scan_time' => now(),
            'file_path' => $filePath,
        ];
    }

    /**
     * Disconnect from ClamAV daemon.
     */
    private function disconnectFromClamAV($socket): void
    {
        if ($socket) {
            socket_close($socket);
        }
    }

    /**
     * Check if ClamAV is available.
     */
    public function isAvailable(): bool
    {
        try {
            $socket = $this->connectToClamAV();
            $this->disconnectFromClamAV($socket);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get ClamAV version.
     */
    public function getVersion(): ?string
    {
        try {
            $socket = $this->connectToClamAV();
            
            // Send VERSION command
            socket_write($socket, "nVERSION\n", 9);
            
            // Read response
            $response = '';
            while (($data = socket_read($socket, 1024)) !== false) {
                $response .= $data;
                if (strpos($data, "\n") !== false) {
                    break;
                }
            }
            
            $this->disconnectFromClamAV($socket);
            
            return trim($response);
        } catch (Exception $e) {
            Log::error('Failed to get ClamAV version', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Scan multiple files.
     */
    public function scanMultipleFiles(array $filePaths): array
    {
        $results = [];
        
        foreach ($filePaths as $filePath) {
            try {
                $results[$filePath] = $this->scanFile($filePath);
            } catch (Exception $e) {
                $results[$filePath] = [
                    'is_clean' => false,
                    'scan_result' => 'Scan failed: ' . $e->getMessage(),
                    'threats' => [],
                    'scan_time' => now(),
                    'error' => $e->getMessage(),
                ];
            }
        }
        
        return $results;
    }
}
