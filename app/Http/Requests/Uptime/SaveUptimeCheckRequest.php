<?php

namespace App\Http\Requests\Uptime;

use App\Models\Team;
use App\Models\UptimeCheck;
use App\Services\Uptime\Re2Pattern;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An uptime check as the editor sends it (specs/uptime.md, "Checks").
 *
 * The project must belong to the route's team. Headers arrive as a list of
 * `{name, value}`; on an edit a blank value for a name already stored keeps
 * the stored value, so a secret header never has to travel back to the
 * browser — but only while the URL keeps its origin: pointed at another
 * server, the check would hand that server a secret nobody had to know, so
 * the value must be typed again. The URL is http(s) without credentials — the probe refuses
 * private addresses itself, at dial time, where DNS cannot fool it.
 *
 * Authorisation is the route's: `EnsureTeamMembership` on the team prefix and
 * the team-scoped `{uptimeCheck}` binding. Any member may write checks.
 */
class SaveUptimeCheckRequest extends FormRequest
{
    public const MAX_HEADERS = 20;

    public const MAX_VALIDATIONS = 10;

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
        return [
            'project_id' => ['required', 'integer', Rule::in($this->teamProjectIds())],
            'name' => ['required', 'string', 'max:120'],
            'url' => ['required', 'string', 'max:2048', $this->httpUrl(...)],
            'method' => ['required', 'string', Rule::in(UptimeCheck::METHODS)],
            'headers' => ['nullable', 'array', 'max:'.self::MAX_HEADERS],
            'headers.*.name' => ['required', 'string', 'max:100', 'distinct:ignore_case', 'regex:/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/'],
            'headers.*.value' => ['nullable', 'string', 'max:2000', 'regex:/^[^\r\n]*$/'],
            'body' => ['nullable', 'string', 'max:10000'],
            'validations' => ['nullable', 'array', 'max:'.self::MAX_VALIDATIONS],
            'validations.*.type' => ['required', 'string', Rule::in(UptimeCheck::VALIDATION_TYPES)],
            'validations.*.value' => ['required', 'string', 'max:500'],
            'validations.*.path' => ['nullable', 'string', 'max:200'],
            'interval' => ['required', 'integer', Rule::in(array_map('intval', (array) config('uptime.intervals', [60, 300])))],
            'follow_redirects' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Rules that need more than one field.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            $this->storedHeadersStayWithTheirServer(...),
            function (Validator $validator): void {
                foreach ((array) $this->input('validations', []) as $index => $validation) {
                    if (! is_array($validation)) {
                        continue;
                    }

                    $type = $validation['type'] ?? null;
                    $value = (string) ($validation['value'] ?? '');

                    if ($type === 'json_path' && ! preg_match('/^\$(\.[A-Za-z0-9_-]+|\[\d+\]|\[\'[^\']+\'\])*$/', (string) ($validation['path'] ?? ''))) {
                        $validator->errors()->add("validations.{$index}.path", 'Use a path like $.status or $.items[0].id.');
                    }

                    if (in_array($type, ['min_size', 'max_size'], true) && ! ctype_digit($value)) {
                        $validator->errors()->add("validations.{$index}.value", 'A size is a whole number of bytes.');
                    }

                    if ($type === 'regex') {
                        $unsupported = Re2Pattern::unsupported($value);

                        // A control character delimits, so no `/` needs escaping.
                        if ($unsupported !== null) {
                            $validator->errors()->add("validations.{$index}.value", "The probes use RE2 regular expressions, which do not support {$unsupported}.");
                        } elseif (@preg_match("\x01{$value}\x01u", '') === false) {
                            $validator->errors()->add("validations.{$index}.value", 'This is not a valid regular expression.');
                        }
                    }
                }
            },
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
            'project_id.in' => 'Choose one of this team\'s projects.',
            'headers.*.name.regex' => 'A header name is letters, digits and !#$%&\'*+.^_`|~- only.',
            'headers.*.name.distinct' => 'Each header can be set once; names ignore case.',
            'headers.*.value.regex' => 'A header value is one line.',
        ];
    }

    /**
     * The headers to store: the submitted ones, with a blank value standing
     * for the value already stored under that name.
     *
     * @param  array<string, string>  $stored
     * @return array<string, string>|null
     */
    public function headers(array $stored = []): ?array
    {
        $storedByName = [];

        foreach ($stored as $name => $value) {
            $storedByName[strtolower($name)] = $value;
        }

        $headers = [];

        foreach ((array) $this->validated('headers', []) as $header) {
            $name = trim((string) ($header['name'] ?? ''));
            $value = (string) ($header['value'] ?? '');

            if ($name === '') {
                continue;
            }

            $headers[$name] = $value === '' ? ($storedByName[strtolower($name)] ?? '') : $value;
        }

        return $headers === [] ? null : $headers;
    }

    /**
     * The validations to store, in the probe's vocabulary.
     *
     * @return list<array{type: string, value: string, path?: string}>
     */
    public function validations(): array
    {
        return array_values(array_map(function (array $validation): array {
            $type = (string) $validation['type'];

            return $type === 'json_path'
                ? ['type' => $type, 'path' => (string) ($validation['path'] ?? ''), 'value' => (string) $validation['value']]
                : ['type' => $type, 'value' => (string) $validation['value']];
        }, (array) $this->validated('validations', [])));
    }

    /**
     * Refuse a blank value that would carry a stored secret to a new server.
     */
    private function storedHeadersStayWithTheirServer(Validator $validator): void
    {
        $check = $this->route('uptimeCheck');

        if (! $check instanceof UptimeCheck || self::origin($check->url) === self::origin((string) $this->input('url'))) {
            return;
        }

        $stored = array_map(fn (int|string $name): string => strtolower((string) $name), array_keys(array_filter($check->headers ?? [], fn (string $value): bool => $value !== '')));

        foreach ((array) $this->input('headers', []) as $index => $header) {
            if (is_array($header)
                && (string) ($header['value'] ?? '') === ''
                && in_array(strtolower(trim((string) ($header['name'] ?? ''))), $stored, true)
            ) {
                $validator->errors()->add("headers.{$index}.value", 'The URL now points to another server. Enter this value again to send it there.');
            }
        }
    }

    /**
     * Scheme, host and port: what decides who receives a request.
     *
     * @return array{0: string, 1: string, 2: int}
     */
    private static function origin(string $url): array
    {
        $parts = parse_url(trim($url)) ?: [];
        $scheme = strtolower($parts['scheme'] ?? '');

        return [$scheme, strtolower($parts['host'] ?? ''), $parts['port'] ?? ($scheme === 'http' ? 80 : 443)];
    }

    /**
     * An absolute http(s) URL with a host and no userinfo.
     */
    private function httpUrl(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = is_string($value) ? parse_url(trim($value)) : false;

        if ($parts === false
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || ($parts['host'] ?? '') === ''
            || preg_match('/\s/', (string) $value) === 1
        ) {
            $fail('Enter a full http:// or https:// URL.');

            return;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            $fail('Put credentials in a header, not in the URL.');
        }
    }

    /**
     * @return list<int>
     */
    private function teamProjectIds(): array
    {
        $team = $this->route('current_team');
        $team = $team instanceof Team ? $team : Team::query()->where('slug', (string) $team)->first();

        return $team === null ? [] : array_values(array_map('intval', $team->projects()->pluck('id')->all()));
    }
}
