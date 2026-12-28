<?php

namespace App\Models\Catalog;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cie10Chapter extends Model
{
    use HasUuids;

    protected $table = 'catalog.cie10_chapters';

    protected $fillable = ['code', 'name', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(\App\Models\Clinical\AdmissionDiagnosis::class, 'cie10_chapter_id');
    }
}