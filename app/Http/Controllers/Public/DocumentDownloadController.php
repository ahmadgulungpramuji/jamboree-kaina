<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    /**
     * Download document from private disk with authorization check.
     */
    public function download(Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        if (! Storage::disk($document->disk)->exists($document->path)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        activity('document_download')
            ->performedOn($document)
            ->causedBy(auth()->user())
            ->withProperties([
                'ip' => request()->ip(),
                'original_name' => $document->original_name,
                'disk' => $document->disk,
            ])
            ->log('Mengunduh berkas privat');

        return Storage::disk($document->disk)->download(
            $document->path,
            $document->original_name ?: basename($document->path)
        );
    }

    /**
     * Inline preview of a private document (e.g. a player profile photo)
     * under the same authorization check as the download route.
     */
    public function preview(Document $document): Response
    {
        Gate::authorize('view', $document);

        if (! Storage::disk($document->disk)->exists($document->path)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        return response(Storage::disk($document->disk)->get($document->path))
            ->header('Content-Type', $document->mime)
            ->header('Content-Disposition', 'inline; filename="'.basename($document->path).'"')
            ->header('Cache-Control', 'private, no-store');
    }
}
