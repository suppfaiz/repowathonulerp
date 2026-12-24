<?php

namespace App\Modules\SystemSettingsAudit\Services;

class ClamScanner
{
    public const CLEAN = 'clean';
    public const INFECTED = 'infected';
    public const UNAVAILABLE = 'unavailable';

    public function available(): bool
    {
        return $this->exchange(null) === 'PONG';
    }

    public function scan(string $data): string
    {
        $reply = $this->exchange($data);

        return match (true) {
            $reply === 'stream: OK' => self::CLEAN,
            str_ends_with($reply, ' FOUND') => self::INFECTED,
            default => self::UNAVAILABLE,
        };
    }

    private function exchange(?string $data): string
    {
        $path = (string) config('protection.clamd_socket');
        if (! str_starts_with($path, '/') || ! function_exists('stream_socket_client') || ! function_exists('stream_set_timeout') || ! function_exists('stream_get_line')) {
            return '';
        }
        try {
            $socket = @stream_socket_client('unix://'.$path, $errno, $errstr, 1);
        } catch (\ValueError) {
            return '';
        }
        if (! $socket) {
            return '';
        }

        try {
            stream_set_timeout($socket, 5);
            if ($data === null) {
                $this->write($socket, "zPING\0");
            } else {
                $this->write($socket, "zINSTREAM\0");
                for ($offset = 0; $offset < strlen($data); $offset += 65536) {
                    $chunk = substr($data, $offset, 65536);
                    $this->write($socket, pack('N', strlen($chunk)).$chunk);
                }
                $this->write($socket, pack('N', 0));
            }

            return (string) @stream_get_line($socket, 1024, "\0");
        } catch (\RuntimeException) {
            return '';
        } finally {
            fclose($socket);
        }
    }

    private function write($socket, string $bytes): void
    {
        while ($bytes !== '') {
            $written = @fwrite($socket, $bytes);
            if (! $written) {
                throw new \RuntimeException('Koneksi pemindai terputus.');
            }
            $bytes = substr($bytes, $written);
        }
    }
}
