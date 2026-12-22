<?php

namespace App\Services\StatusPages\Domains;

/**
 * The DNS records a custom domain is judged by.
 *
 * Null always means "could not find out" and is never the same as an empty
 * list: a resolver having a bad minute must not take a customer's page down.
 */
class DomainDns
{
    /**
     * @return list<string>|null
     */
    public function cname(string $host): ?array
    {
        $records = $this->records($host, DNS_CNAME, 'target');

        return $records === null ? null : array_map(fn (string $name): string => strtolower(rtrim($name, '.')), $records);
    }

    /**
     * @return list<string>|null
     */
    public function txt(string $host): ?array
    {
        return $this->records($host, DNS_TXT, 'txt');
    }

    /**
     * Every A and AAAA address.
     *
     * @return list<string>|null
     */
    public function addresses(string $host): ?array
    {
        $ipv4 = $this->records($host, DNS_A, 'ip');
        $ipv6 = $this->records($host, DNS_AAAA, 'ipv6');

        return $ipv4 === null || $ipv6 === null ? null : [...$ipv4, ...$ipv6];
    }

    /**
     * @return list<string>|null
     */
    private function records(string $host, int $type, string $field): ?array
    {
        $records = @dns_get_record($host, $type);

        if ($records === false) {
            return null;
        }

        return array_values(array_filter(array_column($records, $field), 'is_string'));
    }
}
