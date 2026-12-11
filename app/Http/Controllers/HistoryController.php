<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\History;
use App\Traits\ApiResponses;
use App\Http\Requests\HistoryRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HistoryController extends Controller
{
    use ApiResponses;
    private const MEDIA_DISK = 'local';

    public function index()
    {
        return $this->success(History::with('documents')->orderBy('date')->orderBy('year')->get());
    }

    public function store(HistoryRequest $request)
    {
        $createdFilePaths = [];

        try {
            $history = DB::transaction(function () use ($request, &$createdFilePaths) {
                $history = History::create(
                    $request->safe()->except(['photos', 'document_ids'])
                    + ['created_by' => auth()->id()]
                );

                $createdFilePaths = array_merge($createdFilePaths, $this->attachUploadedPhotos($request, $history));

                if ($ids = $request->validated()['document_ids'] ?? []) {
                    $history->documents()->syncWithoutDetaching($ids);
                }

                return $history;
            });
        } catch (\Throwable $e) {
            foreach ($createdFilePaths as $path) {
                Storage::disk(self::MEDIA_DISK)->delete($path);
            }

            throw $e;
        }

        return $this->success($history->load('documents'), 'Historie opprettet.', 201);
    }

    public function show(History $history)
    {
        return $this->success($history->load('documents'));
    }

    public function update(HistoryRequest $request, History $history)
    {
        $createdFilePaths = [];

        try {
            DB::transaction(function () use ($request, $history, &$createdFilePaths) {
                $history->update(
                    $request->safe()->except(['photos', 'document_ids'])
                    + ['updated_by' => auth()->id()]
                );

                $createdFilePaths = array_merge($createdFilePaths, $this->attachUploadedPhotos($request, $history));

                if ($ids = $request->validated()['document_ids'] ?? []) {
                    $history->documents()->syncWithoutDetaching($ids);
                }
            });
        } catch (\Throwable $e) {
            foreach ($createdFilePaths as $path) {
                Storage::disk(self::MEDIA_DISK)->delete($path);
            }

            throw $e;
        }

        return $this->success($history->load('documents'), 'Historie oppdatert.');
    }

    public function destroy(Request $request, History $history)
    {
        abort_if($history->created_by !== auth()->id(), 403, 'Only the author can delete this entry.');

        $filesToDeleteAfterCommit = [];

        if ($request->boolean('delete_documents')) {
            DB::transaction(function () use ($history, &$filesToDeleteAfterCommit) {
                $history->documents()
                    ->where('category', 'history')
                    ->whereDoesntHave('histories', fn ($q) => $q->where('histories.id', '!=', $history->id))
                    ->get()
                    ->each(function (Document $document) use (&$filesToDeleteAfterCommit) {
                        $filesToDeleteAfterCommit[] = $document->file;
                        $document->delete();
                    });

                $history->delete();
            });
        } else {
            DB::transaction(function () use ($history) {
                $history->delete();
            });
        }

        foreach (array_unique($filesToDeleteAfterCommit) as $path) {
            Storage::disk(self::MEDIA_DISK)->delete($path);
        }

        return $this->success(null, 'Historie slettet.', 204);
    }

    private function attachUploadedPhotos(HistoryRequest $request, History $history): array
    {
        if (! $request->hasFile('photos')) {
            return [];
        }

        $createdFilePaths = [];

        foreach ($request->file('photos') as $file) {
            $path = $file->store('documents', self::MEDIA_DISK);
            $createdFilePaths[] = $path;

            $document = Document::create([
                'title'      => $history->title,
                'category'   => 'history',
                'year'       => $history->year,
                'date'       => $history->date,
                'file'       => $path,
                'created_by' => auth()->id(),
            ]);

            $history->documents()->attach($document->id);
        }

        return $createdFilePaths;
    }
}
