<?php

namespace App\Http\Requests;

use App\Enums\ActivityAgeGroup;
use App\Enums\ActivityArea;
use App\Enums\ActivityCategory;
use App\Enums\ActivityDifficulty;
use App\Enums\ActivityModality;
use App\Enums\ActivityScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrowseActivityCatalogRequest extends FormRequest
{
    protected $redirectRoute = 'therapeuticActivityCatalog.index';

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'scope' => ['nullable', Rule::enum(ActivityScope::class)],
            'area' => ['sometimes', 'array', 'list', 'max:2'],
            'area.*' => ['required', 'distinct', Rule::enum(ActivityArea::class)],
            'category' => ['sometimes', 'array', 'list', 'max:7'],
            'category.*' => ['required', 'distinct', Rule::enum(ActivityCategory::class)],
            'difficulty' => ['sometimes', 'array', 'list', 'max:3'],
            'difficulty.*' => ['required', 'integer', 'distinct', Rule::enum(ActivityDifficulty::class)],
            'modalities' => ['sometimes', 'array', 'list', 'max:4'],
            'modalities.*' => ['required', 'distinct', Rule::enum(ActivityModality::class)],
            'age_groups' => ['sometimes', 'array', 'list', 'max:4'],
            'age_groups.*' => ['required', 'distinct', Rule::enum(ActivityAgeGroup::class)],
            'sort' => ['sometimes', Rule::in(['title', 'difficulty', 'duration', 'created'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', Rule::in([10, 20, 50])],
        ];
    }
}
