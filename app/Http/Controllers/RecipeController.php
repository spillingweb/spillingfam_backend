<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecipeRequest;
use App\Models\Recipe;
use App\Services\RecipeService;
use App\Traits\ApiResponses;

class RecipeController extends Controller
{
    use ApiResponses;

    public function __construct(private RecipeService $recipeService)
    {
    }

    public function index()
    {
        return $this->success(Recipe::all(), 'Oppskrifter hentet.');
    }

    public function store(RecipeRequest $request)
    {
        $recipe = $this->recipeService->create($request, (int) auth()->id());

        if (!$recipe) return $this->error('Kunne ikke opprette oppskrift.');

        return $this->success($recipe->load('media'), 'Oppskrift opprettet.', 201);
    }

    public function show(Recipe $recipe)
    {
        return $this->success($recipe->load('media', 'createdBy', 'updatedBy'));
    }

    public function update(RecipeRequest $request, Recipe $recipe)
    {
        $recipe = $this->recipeService->update($request, $recipe, (int) auth()->id());

        if (!$recipe) return $this->error('Kunne ikke oppdatere oppskrift.');

        return $this->success($recipe->load('media'), 'Oppskrift oppdatert.');
    }

    public function destroy(Recipe $recipe)
    {
        abort_if($recipe->created_by !== auth()->id(), 403, 'Kun forfatteren kan slette denne oppskriften.');
        $this->recipeService->delete($recipe);

        return $this->success(null, 'Oppskrift slettet.', 204);
    }
}

