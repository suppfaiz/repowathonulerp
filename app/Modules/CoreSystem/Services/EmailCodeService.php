<?php

namespace App\Modules\CoreSystem\Services;

use App\Modules\CoreSystem\Mail\LoginEmailCode;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Models\Setting;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class EmailCodeService
{
    public const SETTING = 'security.require_email_code';

    public const LOGIN = 'login';

    public const ACTIVATION = 'activation';

    public function __construct(private readonly AuditLogService $audit)
    {
    }

    public static function enabled(): bool
    {
        // A settings read failure must not silently turn off the login challenge.
        return Setting::query()->where('key', self::SETTING)->value('value') === '1';
    }

    public static function maskedEmail(User $user): string
    {
        [$local, $domain] = explode('@', (string) $user->email, 2);

        return mb_substr($local, 0, 1).'***@'.$domain;
    }

    public static function fingerprint(User $user): string
    {
        return hash_hmac('sha256', serialize([
            $user->id, $user->email, $user->password, $user->getRawOriginal('two_factor_secret'),
        ]), config('app.key'));
    }

    public function pending(Request $request, string $purpose): ?User
    {
        $pending = $request->session()->get("email_code.$purpose");
        if (! $pending || $pending['until'] <= now()->timestamp) {
            return null;
        }

        $user = User::query()->find($pending['id']);
        if (! $user?->is_active || ! hash_equals($pending['fingerprint'], self::fingerprint($user))) {
            return null;
        }

        return $user;
    }

    public function send(Request $request, User $user, string $purpose): void
    {
        if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email_code' => 'Alamat email akun belum lengkap. Hubungi administrator pondok.']);
        }

        $key = "email-code:$purpose:$user->id";
        if (RateLimiter::tooManyAttempts("$key:failed", 5) || RateLimiter::tooManyAttempts("$key:sends", 5)) {
            throw ValidationException::withMessages(['email_code' => 'Batas percobaan tercapai. Coba lagi dalam 15 menit.']);
        }
        if (! Cache::add("$key:cooldown", true, 60)) {
            throw ValidationException::withMessages(['email_code' => 'Tunggu 60 detik sejak pengiriman terakhir sebelum meminta kode baru.']);
        }

        RateLimiter::hit("$key:sends", 900);
        $code = sprintf('%06d', random_int(0, 999999));
        $nonce = Str::random(40);
        $transport = config('mail.mailers.'.config('mail.default').'.transport');
        try {
            // Never send a login secret to a log or a fallback logging transport.
            if (! in_array($transport, ['smtp', 'sendmail', 'ses', 'postmark', 'resend'], true)) {
                throw new \RuntimeException('Mailer tidak tersedia.');
            }
            Mail::to($user->email)->send(new LoginEmailCode($code, $purpose === self::ACTIVATION));
        } catch (Throwable) {
            $this->audit->record('auth.email_failed', 'auth', 'Pengiriman kode email gagal.', $user);
            throw ValidationException::withMessages(['email_code' => 'Kode gagal dikirim. Minta administrator memeriksa pengaturan SMTP dan alamat email.']);
        }

        // One active code per account and purpose. Only the issuing browser has its nonce.
        Cache::put($key, hash_hmac('sha256', $nonce.$code, config('app.key')), 300);
        $request->session()->put("email_code.$purpose", [
            'id' => $user->id,
            'nonce' => $nonce,
            'fingerprint' => self::fingerprint($user),
            'resend_at' => now()->addMinute()->timestamp,
            'until' => now()->addMinutes(10)->timestamp,
        ]);
    }

    public function verify(Request $request, User $user, string $purpose): void
    {
        $request->validate(['email_code' => ['required', 'string', 'regex:/^[0-9]{6}$/D']], [
            'email_code.*' => 'Masukkan 6 digit kode verifikasi.',
        ]);
        $key = "email-code:$purpose:$user->id";
        $pending = $request->session()->get("email_code.$purpose");
        if (! $pending || $pending['id'] !== $user->id || $pending['until'] <= now()->timestamp
            || ! hash_equals($pending['fingerprint'], self::fingerprint($user))) {
            throw ValidationException::withMessages(['email_code' => 'Sesi verifikasi berakhir. Minta kode baru.']);
        }

        $digest = hash_hmac('sha256', $pending['nonce'].$request->input('email_code'), config('app.key'));
        $valid = Cache::lock("$key:verify", 10)->get(function () use ($key, $digest, $user): bool {
            if (RateLimiter::tooManyAttempts("$key:failed", 5)) {
                return false;
            }
            if (! hash_equals((string) Cache::get($key), $digest)) {
                RateLimiter::hit("$key:failed", 900);
                $this->audit->record('auth.email_code_failed', 'auth', 'Verifikasi kode email gagal.', $user);

                return false;
            }

            if (! Cache::forget($key)) {
                return false;
            }
            RateLimiter::clear("$key:failed");

            return true;
        });
        if (! $valid) {
            $blocked = RateLimiter::tooManyAttempts("$key:failed", 5);
            throw ValidationException::withMessages(['email_code' => $blocked
                ? 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.'
                : 'Kode salah atau sudah kedaluwarsa. Gunakan kode terbaru.']);
        }
        $request->session()->forget("email_code.$purpose");
    }
}
