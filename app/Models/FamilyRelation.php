<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['mother_id', 'father_id', 'spouse_id'])]
class FamilyRelation extends Model
{
    //
}
