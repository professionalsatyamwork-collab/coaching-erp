<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeInstallment extends Model
{
    use HasFactory;
    use BelongsToInstitute;

    protected $guarded = ['id'];

    public function feeStructure()
    {
        return $this->belongsTo(FeeStructure::class);
    }
}

