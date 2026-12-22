<?php

namespace App\Services\StatusPages\Domains;

use App\Models\StatusPageDomain;
use App\Services\Alerting\Webhooks\SafeWebhookUrl;
use App\Services\Alerting\Webhooks\UnsafeWebhookUrl;
use Illuminate\Http\Client\ConnectionException;

/**
 * Asks a domain, over https with a certificate that must be valid, which page
 * it serves. The host is a customer's, so the request goes through the same
 * SSRF guard as webhooks: public addresses only, pinned, no redirects.
 */
class DomainProbe
{
    public function serves(StatusPageDomain $domain): bool
    {
        try {
            $target = SafeWebhookUrl::forEnvironment()->resolve('https://'.$domain->host.StatusPageDomain::PROOF_PATH);
            $response = $target->pendingRequest()->get($target->url);
        } catch (UnsafeWebhookUrl|ConnectionException) {
            return false;
        }

        return $response->successful() && hash_equals($domain->recordValue(), trim(substr($response->body(), 0, 200)));
    }
}
