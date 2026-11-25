<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;

class ParentRequest extends Model
{
    use BelongsToInstitute;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'responded_at' => 'datetime'];
    }

    public function student() { return $this->belongsTo(Student::class); }
    public function parent() { return $this->belongsTo(User::class, 'parent_user_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
