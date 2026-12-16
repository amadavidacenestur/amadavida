<?php

namespace App\Models;

use App\Enums\ActivityScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property array<string, mixed>|null $clinical_profile */
#[Fillable(['professional_id', 'title', 'instructions', 'category', 'scope', 'code', 'area', 'category_slug', 'clinical_profile'])]
class TherapeuticActivityTemplate extends Model
{
    public const array CATEGORY_RULES = ['nullable', 'string', 'max:100'];

    public const array CONTENT_RULES = [
        'title' => ['required', 'string', 'max:150'],
        'instructions' => ['required', 'string', 'max:5000'],
    ];

    public const array CONTENT_MESSAGES = [
        'title.*' => 'Escribe un título de hasta 150 caracteres.',
        'instructions.*' => 'Escribe las instrucciones de la actividad (hasta 5000 caracteres).',
    ];

    /** @param Builder<self> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('superseded_at')->whereNull('archived_at');
    }

    /** @param Builder<self> $query */
    public function scopeVisibleTo(Builder $query, User $actor): void
    {
        $query->where(fn (Builder $visibility) => $visibility->where('scope', ActivityScope::System->value)
            ->orWhere(fn (Builder $custom) => $custom->where('scope', ActivityScope::Custom->value)
                ->where('professional_id', $actor->id)));
    }

    public function canEdit(User $actor): bool
    {
        return $actor->can('update', $this);
    }

    /** @return array<string, mixed>|null */
    public function clinicalSchema(): ?array
    {
        if ($this->clinical_profile === null) {
            return null;
        }

        return [
            ...$this->only(['code', 'scope', 'title', 'area', 'category_slug']),
            ...$this->clinical_profile,
        ];
    }

    /** @return HasMany<TherapeuticActivityFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(TherapeuticActivityFile::class, 'template_id');
    }

    protected function casts(): array
    {
        return ['archived_at' => 'immutable_datetime', 'title' => 'encrypted', 'instructions' => 'encrypted', 'clinical_profile' => 'encrypted:array'];
    }
}
