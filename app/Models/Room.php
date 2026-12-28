<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $guarded = [];
    protected function casts(): array {
        return ['require_pj_per_shift'=>'boolean','enforce_m_x_l'=>'boolean'];
    }
    public function employees(): HasMany { return $this->hasMany(Employee::class); }
    public function entries(): HasMany { return $this->hasMany(ScheduleEntry::class); }
}
