<?php

namespace App\Http\Requests\Courses;

use App\Enums\{CourseFilter, Role};
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class IndexCoursesRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'filter' => ['nullable', Rule::enum(CourseFilter::class)],
        ];
    }

    public function search(): ?string
    {
        return $this->string('search')->trim()->value() ?: null;
    }

    public function filter(): CourseFilter
    {
        return $this->enum('filter', CourseFilter::class)
            ?? ($this->user()?->role === Role::Student ? CourseFilter::WithMonitors : CourseFilter::All);
    }
}
