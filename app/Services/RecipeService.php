<?php

namespace App\Services;

use App\Http\Requests\RecipeRequest;
use App\Models\Recipe;
use App\Models\RecipeMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RecipeService
{
    private const MEDIA_DISK = 'local';
    public function __construct(private ImageCompressionService $imageCompressionService)
    {
    }

    public function create(RecipeRequest $request, int $userId): Recipe
    {
        $createdFilePaths = [];

        try {
            return DB::transaction(function () use ($request, $userId, &$createdFilePaths) {
                $recipeData = $request->safe()->except([
                    'display_image',
                    'remove_display_image',
                    'images',
                    'videos',
                    'media_ids_to_delete',
                ]);
                $recipeData['created_by'] = $userId;

                $recipe = Recipe::create($recipeData);

                if ($request->hasFile('display_image')) {
                    $displayImagePath = $this->imageCompressionService->compressAndStoreImage(
                        $request->file('display_image'),
                        'recipes/display',
                        self::MEDIA_DISK
                    );
                    $createdFilePaths[] = $displayImagePath;

                    $recipe->update(['display_image' => $displayImagePath]);
                }

                $createdFilePaths = array_merge($createdFilePaths, $this->storeMedia($request, $recipe, $userId));

                return $recipe;
            });
        } catch (\Throwable $e) {
            $this->cleanupFiles($createdFilePaths);
            throw $e;
        }
    }

    public function update(RecipeRequest $request, Recipe $recipe, int $userId): Recipe
    {
        $createdFilePaths = [];
        $filesToDeleteAfterCommit = [];

        try {
            DB::transaction(function () use ($request, $recipe, $userId, &$createdFilePaths, &$filesToDeleteAfterCommit) {
                $recipeData = $request->safe()->except([
                    'display_image',
                    'remove_display_image',
                    'images',
                    'videos',
                    'media_ids_to_delete',
                ]);
                $recipeData['updated_by'] = $userId;

                $recipe->update($recipeData);

                if ($request->boolean('remove_display_image') && $recipe->display_image) {
                    $filesToDeleteAfterCommit[] = $recipe->display_image;
                    $recipe->update(['display_image' => null]);
                }

                if ($request->hasFile('display_image')) {
                    $newDisplayImagePath = $this->imageCompressionService->compressAndStoreImage(
                        $request->file('display_image'),
                        'recipes/display',
                        self::MEDIA_DISK
                    );
                    $createdFilePaths[] = $newDisplayImagePath;

                    if ($recipe->display_image) {
                        $filesToDeleteAfterCommit[] = $recipe->display_image;
                    }

                    $recipe->update(['display_image' => $newDisplayImagePath]);
                }

                if ($ids = $request->validated()['media_ids_to_delete'] ?? []) {
                    RecipeMedia::whereIn('id', $ids)
                        ->where('recipe_id', $recipe->id)
                        ->get()
                        ->each(function (RecipeMedia $m) use (&$filesToDeleteAfterCommit) {
                            $filesToDeleteAfterCommit[] = $m->file;
                            $m->delete();
                        });
                }

                $createdFilePaths = array_merge($createdFilePaths, $this->storeMedia($request, $recipe, $userId));
            });
        } catch (\Throwable $e) {
            $this->cleanupFiles($createdFilePaths);
            throw $e;
        }

        $this->cleanupFiles($filesToDeleteAfterCommit);

        return $recipe;
    }

    public function delete(Recipe $recipe): void
    {
        $filesToDeleteAfterCommit = $recipe->media->pluck('file')->all();
        if ($recipe->display_image) {
            $filesToDeleteAfterCommit[] = $recipe->display_image;
        }

        DB::transaction(function () use ($recipe) {
            $recipe->delete();
        });

        $this->cleanupFiles($filesToDeleteAfterCommit);
    }

    private function storeMedia(RecipeRequest $request, Recipe $recipe, int $userId): array
    {
        $createdFilePaths = [];

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path = $this->imageCompressionService->compressAndStoreImage(
                    $file,
                    'recipes/images',
                    self::MEDIA_DISK
                );
                $createdFilePaths[] = $path;
                $recipe->media()->create([
                    'file'       => $path,
                    'type'       => 'image',
                    'created_by' => $userId,
                ]);
            }
        }

        if ($request->hasFile('videos')) {
            foreach ($request->file('videos') as $file) {
                $path = $file->store('recipes/videos', self::MEDIA_DISK);
                $createdFilePaths[] = $path;
                $recipe->media()->create([
                    'file'       => $path,
                    'type'       => 'video',
                    'created_by' => $userId,
                ]);
            }
        }

        return $createdFilePaths;
    }

    private function cleanupFiles(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            Storage::disk(self::MEDIA_DISK)->delete($path);
        }
    }
}

