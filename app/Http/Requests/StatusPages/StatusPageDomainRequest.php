<?php

namespace App\Http\Requests\StatusPages;

use App\Services\StatusPages\Domains\DomainSettings;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A custom domain for a status page. Whether it is really theirs is DNS's to
 * say, not this form's.
 */
class StatusPageDomainRequest extends FormRequest
{
    /**
     * A lower-case ASCII hostname of at least three labels. The host ends up
     * inside a Traefik rule, so nothing looser may pass. 239 leaves room for
     * the ownership record's prefix within DNS's 253.
     */
    public const HOST = '/^(?=.{1,239}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.){2,}[a-z]([a-z0-9-]{0,61}[a-z0-9])?$/D';

    public function authorize(): bool
    {
        return DomainSettings::enabled();
    }

    /**
     * People paste addresses: take the hostname out of one.
     */
    protected function prepareForValidation(): void
    {
        $host = $this->input('host');

        if (! is_string($host)) {
            return;
        }

        $host = (string) preg_replace('#^https?://#i', '', trim($host));
        $host = rtrim($host, '/.');
        $ascii = $host === '' ? false : idn_to_ascii($host, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46);

        $this->merge(['host' => $ascii === false ? strtolower($host) : strtolower($ascii)]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'host' => [
                'bail',
                'required',
                'string',
                'regex:'.self::HOST,
                function (string $attribute, mixed $value, Closure $fail): void {
                    foreach ([DomainSettings::appHost(), DomainSettings::target()] as $ours) {
                        if ($value === $ours || str_ends_with((string) $value, '.'.$ours)) {
                            $fail('This domain belongs to '.config('app.name').'. Use one of your own.');

                            return;
                        }
                    }
                },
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
        return [
            'host.required' => 'Enter a domain, like status.example.com.',
            'host.regex' => 'Enter a subdomain you own, like status.example.com.',
        ];
    }
}
