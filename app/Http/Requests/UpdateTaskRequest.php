<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $task = $this->route('task');

        $duedateRules = ['nullable', 'date_format:Y-m-d'];

        if ($this->input('due_date') !== $task->due_date?->format('Y-m-d')) {
            $duedateRules[] = 'after_or_equal:today';
        }
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable','string'],
            'status' => ['required', 'in:pending,in_progress,completed'],
            'priority' => ['required','in:low,medium,high'],
            'due_date' => $duedateRules
        ];
    }
}
