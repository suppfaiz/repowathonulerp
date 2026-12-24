<?php

namespace App\Modules\MasterDataSantri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataSantri\Http\Requests\Document\StorePersonDocumentRequest;
use App\Modules\MasterDataSantri\Models\PersonDocument;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Services\PersonDocumentService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PersonDocumentController extends Controller
{
    public function __construct(
        private readonly PersonDocumentService $documentService,
        private readonly PrivateStorageService $privateStorageService,
    ) {
    }

    public function store(StorePersonDocumentRequest $request, string $ownerType, string $publicId): RedirectResponse
    {
        $owner = $this->resolveOwner($ownerType, $publicId);
        Gate::authorize('createForOwner', [PersonDocument::class, $owner]);

        $document = $this->documentService->upload(
            $owner,
            $request->validated(),
            $request->file('document_file'),
            $request->user(),
        );

        return back()->with('status', "Dokumen {$document->title} berhasil diunggah ke penyimpanan privat.");
    }

    public function download(Request $request, PersonDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        abort_unless(str_starts_with($document->file_path, 'documents/'), 404);
        $this->documentService->recordDownload($document, $request->user());

        return $this->privateStorageService->streamPrivateFile(
            $document->file_path,
            $document->original_filename,
        );
    }

    public function destroy(Request $request, PersonDocument $document): RedirectResponse
    {
        Gate::authorize('delete', $document);

        $title = $document->title;
        $this->documentService->delete($document, $request->user());

        return back()->with('status', "Dokumen {$title} berhasil dihapus.");
    }

    private function resolveOwner(string $ownerType, string $publicId): Model
    {
        return match ($ownerType) {
            'student' => Student::query()->where('public_id', $publicId)->firstOrFail(),
            'staff' => class_exists(StaffMember::class)
                ? StaffMember::query()->where('public_id', $publicId)->firstOrFail()
                : abort(404),
            default => abort(404),
        };
    }
}
