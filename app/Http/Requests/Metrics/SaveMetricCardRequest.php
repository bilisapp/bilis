<?php

namespace App\Http\Requests\Metrics;

use App\Http\Controllers\Concerns\ResolvesTeamProjects;
use App\Models\Dashboard;
use App\Services\Metrics\MetricFilters;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A metric card — the explorer's query under a name — and the dashboards it
 * goes on: existing ones by id, plus optionally a new one by name.
 *
 * Project and dashboards are checked against the route's team, so neither can
 * name another team's.
 */
class SaveMetricCardRequest extends FormRequest
{
    use ResolvesTeamProjects;

    /**
     * The most dashboards one save puts a card on; each id is checked.
     */
    public const MAX_DASHBOARDS = 100;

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
        $teamId = $this->team($this)->getKey();

        return [
            'name' => ['required', 'string', 'max:120'],
            'project' => ['nullable', 'string', Rule::exists('projects', 'slug')->where('team_id', $teamId)],
            'metric' => ['required', 'string', 'max:255'],
            'service' => ['nullable', 'string', 'max:255'],
            'where' => ['nullable', 'array', 'max:'.MetricFilters::MAX_WHERE, $this->shortKeys(...)],
            'where.*' => ['required', 'string', 'max:255'],
            'group_by' => ['nullable', 'string', 'max:255'],
            'agg' => ['nullable', 'string', Rule::in(MetricFilters::AGGREGATIONS)],
            'dashboard_ids' => ['present', 'array', 'max:'.self::MAX_DASHBOARDS],
            'dashboard_ids.*' => ['integer', 'distinct', Rule::exists('dashboards', 'id')->where('team_id', $teamId)],
            'new_dashboard' => ['nullable', 'string', 'max:120', Rule::unique('dashboards', 'name')->where('team_id', $teamId)],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'project.exists' => 'That project does not belong to this team.',
            'dashboard_ids.*.exists' => 'That dashboard does not belong to this team.',
            'new_dashboard.unique' => 'This team already has a dashboard with that name. Tick it above instead.',
        ];
    }

    /**
     * The card's columns.
     *
     * @return array<string, mixed>
     */
    public function cardAttributes(): array
    {
        $slug = $this->validated('project');

        return [
            'name' => $this->validated('name'),
            'project_id' => $slug === null
                ? null
                : $this->team($this)->projects()->where('slug', $slug)->firstOrFail()->id,
            'metric' => $this->validated('metric'),
            'service' => $this->validated('service'),
            // Read as a whole: an attribute key holds dots.
            'filters' => (array) ($this->validated('where') ?? []),
            'group_by' => $this->validated('group_by'),
            'aggregation' => $this->validated('agg') ?? 'avg',
        ];
    }

    /**
     * The existing dashboards the card goes on.
     *
     * @return Collection<int, Dashboard>
     */
    public function dashboards(): Collection
    {
        return Dashboard::query()
            ->whereBelongsTo($this->team($this))
            ->whereKey((array) $this->validated('dashboard_ids'))
            ->orderBy('id')
            ->get();
    }

    /**
     * Attribute keys are bound as parameters like their values; cap them too.
     * A list (`where[]=…`) has no attribute names at all, only positions.
     */
    private function shortKeys(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_array($value) && $value !== [] && array_is_list($value)) {
            $fail('Each filter needs an attribute name.');

            return;
        }

        foreach (array_keys((array) $value) as $key) {
            if (trim((string) $key) === '' || mb_strlen((string) $key) > 255) {
                $fail('An attribute name must be between 1 and 255 characters.');
            }
        }
    }
}
