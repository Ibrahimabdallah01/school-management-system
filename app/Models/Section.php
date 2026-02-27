<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends SchoolAwareModel
{
    use HasFactory;

    protected $fillable = ['school_id', 'class_id', 'name', 'capacity', 'room_number'];

    public function school(): BelongsTo    { return $this->belongsTo(School::class); }
    public function classroom(): BelongsTo { return $this->belongsTo(ClassRoom::class, 'class_id'); }
    public function students(): HasMany    { return $this->hasMany(Student::class); }
    public function attendances(): HasMany { return $this->hasMany(Attendance::class); }
}
