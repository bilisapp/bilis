<?php

namespace App\Enums;

/**
 * Why a run failed, as the probe reported it.
 *
 * - `Transport`: no HTTP answer at all — DNS, connect, TLS, timeout.
 * - `Status`: an answer outside 2xx/3xx.
 * - `Validation`: a 2xx/3xx answer whose body failed an assertion.
 */
enum UptimeCause: string
{
    case Transport = 'transport';
    case Status = 'status';
    case Validation = 'validation';

    /**
     * The cause as a sentence fragment: `could not connect`.
     */
    public function label(): string
    {
        return match ($this) {
            self::Transport => 'no response',
            self::Status => 'error status',
            self::Validation => 'failed assertion',
        };
    }
}
