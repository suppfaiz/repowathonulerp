<?php

namespace App\Modules\SystemSettingsAudit\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Manages cached institutional, branding, security, and backup settings with optimistic concurrency.
 */
class SettingService
{
    private const CACHE_KEY = 'system:settings:all';

    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly PrivateStorageService $privateStorageService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        try {
            $settings = Cache::memo()->remember(self::CACHE_KEY, now()->addMinutes(60), function (): array {
                return Setting::query()
                    ->get(['key', 'value', 'value_type'])
                    ->mapWithKeys(fn (Setting $setting): array => [
                        $setting->key => $this->castValue($setting->value, $setting->value_type),
                    ])
                    ->all();
            });

            // Git-only cPanel updates keep the original database and its cached seed values.
            if (($settings['pondok.name'] ?? null) === 'Pondok Pesantren Wathonul Islam') {
                $settings['pondok.name'] = Setting::DEFAULT_NAME;
            }
            if (($settings['pondok.short_name'] ?? null) === 'PP Wathonul') {
                $settings['pondok.short_name'] = Setting::DEFAULT_SHORT_NAME;
            }

            return $settings;
        } catch (Throwable) {
            return [];
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function getLatestUpdatedAt(): ?string
    {
        $latest = Setting::query()->max('updated_at');

        return $latest !== null ? (string) $latest : null;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, UploadedFile|null>  $files
     * @param  array<string, bool>  $remove
     */
    public function update(array $values, array $files, User $actor, ?string $expectedUpdatedAt = null, array $remove = []): void
    {
        $newFiles = [];
        $obsolete = [];

        try {
            DB::transaction(function () use ($values, $files, $actor, $expectedUpdatedAt, $remove, &$newFiles, &$obsolete): void {
                $rows = Setting::query()->lockForUpdate()->get()->keyBy('key');
                if ($expectedUpdatedAt !== null && $this->getLatestUpdatedAt() !== $expectedUpdatedAt) {
                    throw new RuntimeException('Pengaturan telah diubah oleh administrator lain. Muat ulang halaman sebelum menyimpan kembali.');
                }

                foreach ($files as $key => $upload) {
                    if ($upload instanceof UploadedFile) {
                        $field = $key === 'branding.favicon_path' ? 'favicon' : 'logo';
                        try {
                            $values[$key] = $this->privateStorageService->storeBrandingImage($upload, $field);
                            $newFiles[] = $values[$key];
                        } catch (InvalidArgumentException $e) {
                            throw ValidationException::withMessages([$field => $e->getMessage()]);
                        }
                    } elseif ($remove[$key] ?? false) {
                        $values[$key] = null;
                    } else {
                        continue;
                    }
                    $obsolete[] = $rows->get($key)?->value;
                }

                $oldSnapshot = [];
                $newSnapshot = [];
                foreach ($values as $key => $value) {
                    $setting = $rows->get($key) ?? new Setting([
                        'key' => $key,
                        'group' => explode('.', $key, 2)[0],
                        'value_type' => array_key_exists($key, $files) ? 'file' : gettype($value),
                    ]);
                    $normalized = match ($setting->value_type) {
                        'boolean' => $value ? '1' : '0',
                        'integer' => (string) ((int) $value),
                        default => $value !== null ? (string) $value : null,
                    };
                    if ($setting->exists && $setting->value === $normalized) {
                        continue;
                    }
                    $oldSnapshot[$key] = $setting->value;
                    $newSnapshot[$key] = $normalized;
                    $setting->fill(['value' => $normalized, 'updated_by' => $actor->id])->save();
                }

                if ($newSnapshot !== []) {
                    $this->auditLogService->record(
                        event: 'setting.updated',
                        module: 'settings',
                        description: 'Memperbarui konfigurasi pondok & sistem',
                        actor: $actor,
                        auditableType: Setting::class,
                        auditableId: 'global',
                        oldValues: $oldSnapshot,
                        newValues: $newSnapshot,
                    );
                }
            });
        } catch (Throwable $e) {
            foreach ($newFiles as $path) {
                $this->privateStorageService->deleteIfExists($path);
            }
            throw $e;
        }

        Cache::memo()->forget(self::CACHE_KEY);
        foreach ($obsolete as $path) {
            $this->privateStorageService->deleteIfExists($path);
        }
    }

    private function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'integer' => (int) $value,
            'boolean' => in_array(strtolower($value), ['1', 'true', 'yes'], true),
            'json' => json_decode($value, true),
            default => $value,
        };
    }
}
