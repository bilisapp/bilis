<?php

namespace App\Http\Requests\Metrics;

use App\Http\Controllers\Concerns\ResolvesTeamProjects;
use App\Models\Dashboard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A dashboard's name, unique within the team so a picker is never ambiguous.
 */
class SaveDashboardRequest extends FormRequest
{
    use ResolvesTeamProjects;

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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $dashboard = $this->route('dashboard');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('dashboards', 'name')
                    ->where('team_id', $this->team($this)->getKey())
                    ->ignore($dashboard instanceof Dashboard ? $dashboard->id : null),
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.unique' => 'This team already has a dashboard with that name.'];
    }
}
