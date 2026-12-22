<?php

namespace App\Services\StatusPages\Domains;

/**
 * `config('status_pages.domains')`, read in one place.
 */
final class DomainSettings
{
    /**
     * Whether this instance offers custom domains at all.
     */
    public static function enabled(): bool
    {
        return self::target() !== ''
            && self::string('traefik.token') !== ''
            && self::string('traefik.service') !== '';
    }

    /**
     * The hostname a customer's CNAME points at.
     */
    public static function target(): string
    {
        return self::string('target');
    }

    /**
     * The host Bilis itself is served from.
     */
    public static function appHost(): string
    {
        return strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
    }

    public static function string(string $key): string
    {
        return (string) config('status_pages.domains.'.$key);
    }
}
