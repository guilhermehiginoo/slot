<?php

namespace App\Http\Requests\Admin;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ConfirmRoomImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Room::class);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'csv'     => ['required', 'file', 'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel', 'max:5120'],
            'confirm' => ['required', 'accepted'],
        ];
    }
}
