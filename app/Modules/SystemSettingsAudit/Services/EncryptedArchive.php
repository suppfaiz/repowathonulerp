<?php

namespace App\Modules\SystemSettingsAudit\Services;

use Illuminate\Support\Facades\Crypt;
use RuntimeException;
use ZipArchive;

final class EncryptedArchive
{
    public static function supported(): bool
    {
        return class_exists(ZipArchive::class)
            && method_exists(ZipArchive::class, 'isEncryptionMethodSupported')
            && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)
            && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, false);
    }

    public static function password(): string
    {
        return bin2hex(hash_hkdf('sha256', Crypt::getKey(), 32, 'wathonnul-erp/backup-zip/v1'));
    }

    /** Publish only after every entry has been encrypted and checked. */
    public function write(string $target, callable $populate): void
    {
        if (! self::supported()) {
            throw new RuntimeException('PHP hosting belum mendukung ZIP AES-256.');
        }
        $temp = tempnam(dirname($target), '.zip-');
        if (! $temp) {
            throw new RuntimeException('Tidak dapat membuat arsip sementara.');
        }
        try {
            if (realpath(dirname($temp)) !== realpath(dirname($target))) {
                throw new RuntimeException('Lokasi arsip sementara tidak sesuai.');
            }
            $zip = new ZipArchive();
            if ($zip->open($temp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Tidak dapat membuka arsip.');
            }
            try {
                $populate($zip);
                $entries = $zip->numFiles;
                $password = self::password();
                for ($i = 0; $i < $entries; $i++) {
                    if (! $zip->setEncryptionIndex($i, ZipArchive::EM_AES_256, $password)) {
                        throw new RuntimeException('Gagal mengenkripsi arsip.');
                    }
                }
            } catch (\Throwable $exception) {
                $zip->unchangeAll();
                throw $exception;
            }
            if (! $zip->close() || ! chmod($temp, 0600) || $zip->open($temp, ZipArchive::RDONLY) !== true) {
                throw new RuntimeException('Gagal menyimpan arsip.');
            }
            if (! $entries || $zip->numFiles !== $entries || ! $zip->setPassword($password)) {
                throw new RuntimeException('Arsip tidak lengkap.');
            }
            for ($i = 0; $i < $entries; $i++) {
                if (($zip->statIndex($i)['encryption_method'] ?? null) !== ZipArchive::EM_AES_256) {
                    throw new RuntimeException('Enkripsi arsip tidak terverifikasi.');
                }
            }
            $sql = $zip->getFromName('database.sql', 32);
            if (! is_string($sql) || $sql === '' || ! $zip->close() || ! rename($temp, $target)) {
                throw new RuntimeException('Gagal memverifikasi arsip database.');
            }
        } finally {
            unset($zip);
            if (is_file($temp)) {
                unlink($temp);
            }
        }
    }
}
