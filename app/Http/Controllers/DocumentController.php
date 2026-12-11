<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentRequest;
use App\Models\Document;
use App\Traits\ApiResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    use ApiResponses;

    private const MEDIA_DISK = 'local';

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return $this->success(
            Document::with(['histories', 'createdBy', 'updatedBy'])
                ->orderByDesc('id')
                ->get()
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(DocumentRequest $request)
    {
        $validated = $request->validated();

        $createdFilePath = $request->file('file')->store('documents', self::MEDIA_DISK);
        $validated['file'] = $createdFilePath;
        $validated['created_by'] = auth()->id();

        try {
            $document = DB::transaction(function () use ($validated) {
                $document = Document::create($validated);

                if ($historyIds = $validated['history_ids'] ?? []) {
                    $document->histories()->syncWithoutDetaching($historyIds);
                }

                return $document;
            });
        } catch (\Throwable $e) {
            Storage::disk(self::MEDIA_DISK)->delete($createdFilePath);
            throw $e;
        }

        return $this->success(
            $document->load(['histories', 'createdBy', 'updatedBy']),
            'Dokument opprettet.',
            201
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(Document $document)
    {
        return $this->success($document->load(['histories', 'createdBy', 'updatedBy']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(DocumentRequest $request, Document $document)
    {
        $validated = $request->validated();
        $createdFilePath = null;
        $oldFilePath = null;

        if ($request->hasFile('file')) {
            $oldFilePath = $document->file;
            $createdFilePath = $request->file('file')->store('documents', self::MEDIA_DISK);
            $validated['file'] = $createdFilePath;
        } else {
            unset($validated['file']);
        }

        $validated['updated_by'] = auth()->id();

        try {
            DB::transaction(function () use ($document, $validated) {
                $document->update($validated);

                if (array_key_exists('history_ids', $validated)) {
                    $document->histories()->sync($validated['history_ids'] ?? []);
                }
            });
        } catch (\Throwable $e) {
            if ($createdFilePath) {
                Storage::disk(self::MEDIA_DISK)->delete($createdFilePath);
            }

            throw $e;
        }

        if ($oldFilePath) {
            Storage::disk(self::MEDIA_DISK)->delete($oldFilePath);
        }

        return $this->success(
            $document->load(['histories', 'createdBy', 'updatedBy']),
            'Dokument oppdatert.'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Document $document)
    {
        abort_if($document->created_by !== auth()->id(), 403, 'Only the author can delete this entry.');

        $filePath = $document->file;

        DB::transaction(function () use ($document) {
            $document->delete();
        });

        Storage::disk(self::MEDIA_DISK)->delete($filePath);

        return $this->success(null, 'Dokument slettet.', 204);
    }

    public function file(Document $document, Request $request)
    {
        $disk = Storage::disk(self::MEDIA_DISK);
        abort_unless($disk->exists($document->file), 404, 'Document file not found.');

        $filename = basename($document->file);

        if ($request->boolean('download')) {
            return $disk->download($document->file, $filename);
        }

        return $disk->response(
            $document->file,
            $filename,
            ['Content-Disposition' => 'inline; filename="' . $filename . '"']
        );
    }
}
