<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class RescheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('appointment'));
    }

    public function rules(): array
    {
        return ['starts_at' => ['required', 'date', 'after:now']];
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->validated('starts_at'))->setTimezone(config('app.timezone'));
    }
}
