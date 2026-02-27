<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guardian extends SchoolAwareModel
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'student_id', 'user_id', 'relationship',
        'first_name', 'last_name', 'email',
        'phone', 'phone_alt', 'occupation',
        'address', 'national_id',
        'is_emergency_contact', 'can_pickup',
    ];

    protected $casts = [
        'is_emergency_contact' => 'boolean',
        'can_pickup'           => 'boolean',
        'national_id'          => 'encrypted',
    ];

    protected $hidden = ['national_id'];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function user(): BelongsTo    { return $this->belongsTo(User::class); }
    public function school(): BelongsTo  { return $this->belongsTo(School::class); }

    public function getFullNameAttribute(): string { return "{$this->first_name} {$this->last_name}"; }
}
