<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToInstitute;

class SystemSetting extends Model
{
    use HasFactory;
    use BelongsToInstitute;

    protected $guarded = ['id'];
}

