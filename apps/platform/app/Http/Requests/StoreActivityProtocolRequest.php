<?php

namespace App\Http\Requests;

use App\Enums\ActivityArea;
use App\Enums\ActivityCategory;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityProtocolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Professional;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'area' => ['required', Rule::enum(ActivityArea::class)],
            'category' => ['required', Rule::enum(ActivityCategory::class)],
            'items' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:template_id,suggested_week'],
            'items.*.template_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.suggested_week' => ['required', 'integer', 'min:1', 'max:52'],
        ];
    }
}
