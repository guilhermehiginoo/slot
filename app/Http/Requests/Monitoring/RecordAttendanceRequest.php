<?php

namespace App\Http\Requests\Monitoring;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RecordAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('recordAttendance', $this->route('booking'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(BookingStatus::class)->only([
                BookingStatus::Attended,
                BookingStatus::NoShow,
            ])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'status.required' => 'Selecione Atendido ou Faltou.',
            'status.enum'     => 'Selecione Atendido ou Faltou.',
        ];
    }
}
