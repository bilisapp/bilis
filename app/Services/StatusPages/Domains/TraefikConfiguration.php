<?php

namespace App\Services\StatusPages\Domains;

use App\Models\StatusPageDomain;

/**
 * The verified domains as Traefik dynamic configuration, for its HTTP
 * provider: per domain an https router with a certificate resolver, and an
 * http one that redirects to it.
 *
 * The middleware is there even with no domains: Traefik rejects an empty
 * `routers` element and then keeps routing what it had.
 */
class TraefikConfiguration
{
    private const REDIRECT = 'bilis-status-https';

    /**
     * @return array{http: array<string, array<string, mixed>>}
     */
    public function build(): array
    {
        $service = DomainSettings::string('traefik.service');
        $http = ['middlewares' => [self::REDIRECT => ['redirectScheme' => ['scheme' => 'https']]]];

        if (str_starts_with($service, 'http://') || str_starts_with($service, 'https://')) {
            $http['services'] = ['bilis-status' => ['loadBalancer' => ['servers' => [['url' => $service]]]]];
            $service = 'bilis-status';
        }

        $routers = [];

        foreach ($this->domains() as $domain) {
            // The host passed `StatusPageDomainRequest::HOST`, so it cannot close the backticks.
            $rule = 'Host(`'.$domain->verified_host.'`)';

            $routers['bilis-status-'.$domain->id] = [
                'rule' => $rule,
                'entryPoints' => [DomainSettings::string('traefik.https_entrypoint')],
                'service' => $service,
                'tls' => ['certResolver' => DomainSettings::string('traefik.cert_resolver')],
            ];
            $routers['bilis-status-'.$domain->id.'-http'] = [
                'rule' => $rule,
                'entryPoints' => [DomainSettings::string('traefik.http_entrypoint')],
                'middlewares' => [self::REDIRECT],
                'service' => $service,
            ];
        }

        if ($routers !== []) {
            $http['routers'] = $routers;
        }

        return ['http' => $http];
    }

    /**
     * Unpublished pages keep their route (it answers 404), so publishing again
     * needs no new certificate.
     *
     * @return iterable<StatusPageDomain>
     */
    private function domains(): iterable
    {
        return StatusPageDomain::query()
            ->whereNotNull('verified_host')
            ->whereHas('page', fn ($query) => $query->whereHas('team'))
            ->orderBy('id')
            ->get();
    }
}
