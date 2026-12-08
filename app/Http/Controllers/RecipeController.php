<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponses;
use App\Http\Requests\RecipeRequest;
use App\Models\Recipe;
use Illuminate\Http\JsonResponse;

class RecipeController extends Controller
{
    use ApiResponses;
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Return a list of all recipes
        return $this->success(Recipe::all(), 'Recipes retrieved successfully');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RecipeRequest $request)
    {
        $validated = $request->validated();

        $recipe = Recipe::create($validated);
        return $this->success($recipe, 'Recipe created successfully', 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Recipe $recipe)
    {
        return $this->success($recipe);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RecipeRequest $request, Recipe $recipe)
    {
        $validated = $request->validated();

        $recipe->update($validated);
        return $this->success($recipe, 'Recipe updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Recipe $recipe)
    {
        $recipe->delete();
        return $this->success(null, 'Recipe deleted successfully', 204);
    }
}
