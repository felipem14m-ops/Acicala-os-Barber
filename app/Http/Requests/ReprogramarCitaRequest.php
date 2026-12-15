<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ReprogramarCitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('appointment'));
    }

    public function rules(): array
    {
        return ['inicia_en' => ['required', 'date', 'after:now']];
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->validated('inicia_en'))->setTimezone(config('app.timezone'));
    }
}
