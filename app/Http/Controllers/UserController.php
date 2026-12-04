<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
  public function index(): JsonResponse
  {
      $users = User::all();
      return response()->json([
          'users' => $users,
      ]);
  }

  public function update(Request $request): JsonResponse
  {
      $user = $request->user();

      $request->validate([
          'name' => ['sometimes', 'string', 'max:255'],
          'email' => ['sometimes', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
          'password' => ['sometimes', 'string', 'min:8', 'confirmed'],
          'phone' => ['sometimes', 'string', 'max:20'],
          'location' => ['sometimes', 'string', 'max:255'],
          'birth_date' => ['sometimes', 'date'],
      ]);

      $user->update($request->only(['name', 'email', 'password', 'phone', 'location', 'birth_date']));

      return response()->json([
          'user' => $user,
      ]);
  }
}
