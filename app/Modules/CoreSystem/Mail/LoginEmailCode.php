<?php

namespace App\Modules\CoreSystem\Mail;

use Illuminate\Mail\Mailable;

class LoginEmailCode extends Mailable
{
    public function __construct(
        public readonly string $code,
        public readonly bool $activation,
    ) {
    }

    public function build(): self
    {
        return $this->subject($this->activation ? 'Konfirmasi pengaturan verifikasi email' : 'Kode verifikasi masuk ERP')
            ->view('modules.core-system.auth.email-code-message');
    }
}
