<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    protected $guarded = [];
    protected function casts(): array {
        return ['is_pj'=>'boolean','is_active'=>'boolean'];
    }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function entries(): HasMany { return $this->hasMany(ScheduleEntry::class); }
}
