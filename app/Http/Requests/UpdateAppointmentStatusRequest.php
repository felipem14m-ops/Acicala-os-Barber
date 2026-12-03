<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('markStatus', $this->route('appointment'));
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(AppointmentStatus::class)->only([
            AppointmentStatus::Completed, AppointmentStatus::NoShow, AppointmentStatus::Confirmed,
        ])]];
    }
}
