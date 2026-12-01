<?php

namespace App\Http\Requests\Courses;

use App\Models\Slot;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ShowCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('view', $this->route('course'));

        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to'   => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.date_format'  => 'Informe uma data válida.',
            'to.date_format'    => 'Informe uma data válida.',
            'to.after_or_equal' => 'A data final deve ser igual ou posterior à inicial.',
        ];
    }

    /**
     * @return array{from: string|null, to: string|null}
     */
    public function filters(): array
    {
        return [
            'from' => $this->validated('from'),
            'to'   => $this->validated('to'),
        ];
    }

    public function periodStart(): ?CarbonImmutable
    {
        return $this->filled('from')
            ? CarbonImmutable::createFromFormat('!Y-m-d', $this->string('from')->value(), Slot::TIMEZONE)?->utc()
            : null;
    }

    public function periodEnd(): ?CarbonImmutable
    {
        return $this->filled('to')
            ? CarbonImmutable::createFromFormat('!Y-m-d', $this->string('to')->value(), Slot::TIMEZONE)?->endOfDay()->utc()
            : null;
    }
}
