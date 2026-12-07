<?php

namespace App\Http\Controllers;

use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\Document;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Partners\Models\PartnerDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authorised downloads of confidential files from the private disk.
 * Every download is checked against the owning record's policy and written to the audit log.
 */
class DocumentDownloadController extends Controller
{
    public function document(Document $document): StreamedResponse
    {
        $owner = $document->documentable;
        abort_unless($owner, 404);

        match (true) {
            $owner instanceof Inquiry => Gate::authorize('downloadAttachment', $owner),
            default => abort(403),
        };

        return $this->stream($document->disk, $document->path, $document->original_name, $owner);
    }

    public function partnerDocument(PartnerDocument $document): StreamedResponse
    {
        Gate::authorize('downloadDocuments', $document->partner);

        return $this->stream($document->disk, $document->path, $document->original_name, $document->partner);
    }

    private function stream(string $disk, string $path, string $name, $subject): StreamedResponse
    {
        abort_unless(Storage::disk($disk)->exists($path), 404);

        AuditLog::record('document_downloaded', $subject, [], ['file' => $name]);

        return Storage::disk($disk)->download($path, $name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
