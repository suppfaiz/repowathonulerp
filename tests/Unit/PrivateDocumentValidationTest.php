<?php

namespace Tests\Unit;

use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class PrivateDocumentValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_storage_rejects_spoofed_php_or_html_payloads(): void
    {
        Storage::fake('local');
        $service = app(PrivateStorageService::class);

        $spoofedImage = UploadedFile::fake()->createWithContent(
            'evil.jpg',
            '<?php system($_GET["cmd"]); ?><html><script>alert(1)</script></html>'
        );

        $this->expectException(InvalidArgumentException::class);
        $service->storePrivatePhoto($spoofedImage, 'students/photos', 'photo', 2048);
    }

    public function test_private_storage_rejects_oversized_document(): void
    {
        Storage::fake('local');
        $service = app(PrivateStorageService::class);

        $oversizedPdf = UploadedFile::fake()->createWithContent(
            'large.pdf',
            "%PDF-1.4\n".str_repeat('A', 6000 * 1024)
        );

        $this->expectException(InvalidArgumentException::class);
        $service->storePrivateDocument($oversizedPdf, 'documents', 'doc', 5120);
    }

    public function test_private_storage_accepts_valid_pdf_and_returns_sandboxed_headers(): void
    {
        Storage::fake('local');
        $service = app(PrivateStorageService::class);

        $validPdf = UploadedFile::fake()->createWithContent(
            'kartu-keluarga.pdf',
            "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"
        );

        $stored = $service->storePrivateDocument($validPdf, 'documents', 'doc', 5120);

        $this->assertStringStartsWith('documents/doc-', $stored['path']);
        $this->assertSame('application/pdf', $stored['mime_type']);
        Storage::disk('local')->assertExists($stored['path']);

        $response = $service->streamPrivateFile($stored['path'], 'kartu-keluarga.pdf');
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame("default-src 'none'; sandbox", $response->headers->get('Content-Security-Policy'));
    }
}
