<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecipeRequest;
use App\Models\Recipe;
use App\Services\RecipeService;
use App\Traits\ApiResponses;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

class RecipeController extends Controller
{
    use ApiResponses;
    private const MEDIA_DISK = 'local';

    public function __construct(private RecipeService $recipeService)
    {
    }

    public function index()
    {
        return $this->success(Recipe::all(), 'Oppskrifter hentet.');
    }

    public function store(RecipeRequest $request)
    {
        $recipe = $this->recipeService->create($request, (int) $request->user()->id);

        if (!$recipe) return $this->error('Kunne ikke opprette oppskrift.');

        return $this->success($recipe->load('media'), 'Oppskrift opprettet.', 201);
    }

    public function show(Recipe $recipe)
    {
        return $this->success($recipe->load('media', 'createdBy', 'updatedBy'));
    }

    public function displayImage(Recipe $recipe)
    {
        abort_if(!$recipe->display_image, 404, 'Oppskriften har ikke visningsbilde.');

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(self::MEDIA_DISK);
        abort_unless($disk->exists($recipe->display_image), 404, 'Visningsbildet ble ikke funnet.');

        return $disk->response($recipe->display_image);
    }

    public function update(RecipeRequest $request, Recipe $recipe)
    {
        $recipe = $this->recipeService->update($request, $recipe, (int) $request->user()->id);

        if (!$recipe) return $this->error('Kunne ikke oppdatere oppskrift.');

        return $this->success($recipe->load('media'), 'Oppskrift oppdatert.');
    }

    public function destroy(Recipe $recipe)
    {
        abort_if($recipe->created_by !== request()->user()->id, 403, 'Kun forfatteren kan slette denne oppskriften.');
        $this->recipeService->delete($recipe);

        return $this->success(null, 'Oppskrift slettet.', 204);
    }
}

