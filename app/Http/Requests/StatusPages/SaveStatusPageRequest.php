<?php

namespace App\Http\Requests\StatusPages;

use App\Models\StatusPage;
use App\Models\Team;
use App\Models\UptimeCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A status page as the editor sends it (specs/status-pages.md).
 *
 * Every check must belong to one of the route team's projects. The slug is the
 * public address, so it is unique across teams and kept to what a DNS label
 * allows.
 *
 * Authorisation is the route's: `EnsureTeamMembership` on the team prefix and
 * the team-scoped `{statusPage}` binding, as for uptime checks.
 */
class SaveStatusPageRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $page = $this->route('statusPage');

        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => [
                'required',
                'string',
                'min:3',
                'max:63',
                'regex:/^[a-z0-9]+(-+[a-z0-9]+)*$/',
                Rule::unique('status_pages', 'slug')->ignore($page instanceof StatusPage ? $page->id : null),
            ],
            'homepage_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'published' => ['required', 'boolean'],
            'show_response_times' => ['required', 'boolean'],
            'checks' => ['present', 'array', 'max:'.StatusPage::MAX_CHECKS],
            'checks.*.id' => ['required', 'integer', 'distinct', Rule::in($this->teamCheckIds())],
            'checks.*.name' => ['required', 'string', 'max:80'],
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
            'slug.regex' => 'Use lowercase letters, numbers and dashes.',
            'slug.unique' => 'This address is taken.',
            'checks.*.name.required' => 'Give this service a name visitors will recognise.',
        ];
    }

    /**
     * The checks in the order sent, as `sync()` takes them.
     *
     * @return array<int, array{public_name: string, position: int}>
     */
    public function checks(): array
    {
        $checks = [];

        foreach (array_values((array) $this->validated('checks')) as $position => $check) {
            $checks[(int) $check['id']] = ['public_name' => trim((string) $check['name']), 'position' => $position];
        }

        return $checks;
    }

    /**
     * @return list<int>
     */
    private function teamCheckIds(): array
    {
        $team = $this->route('current_team');
        $slug = $team instanceof Team ? $team->slug : $team;

        return array_values(UptimeCheck::query()
            ->whereHas('project.team', fn ($query) => $query->where('slug', $slug))
            ->pluck('id')
            ->all());
    }
}
