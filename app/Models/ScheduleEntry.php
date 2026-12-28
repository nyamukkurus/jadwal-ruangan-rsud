<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleEntry extends Model
{
    protected $guarded = [];
    protected function casts(): array {
        return ['work_date'=>'date','is_locked'=>'boolean'];
    }
    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
}
