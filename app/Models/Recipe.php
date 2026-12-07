<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'author', 'category', 'description', 'prep_time', 'portions', 'ingredients', 'instructions', 'image', 'video'])]
class Recipe extends Model
{
    //
}
