<?php

namespace App\Services\Tools;

use RuntimeException;

/**
 * A page the crawler view could not fetch, with a sentence for the visitor.
 *
 * It carries the reason, not only the words, so the same refusal after a
 * redirect is its own whole sentence rather than two joined together.
 */
final class PageFetchFailed extends RuntimeException
{
    /**
     * @param  array<string, string|int>  $replace
     */
    private function __construct(
        string $message,
        private readonly string $reason,
        private readonly array $replace,
    ) {
        parent::__construct($message);
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    public static function because(string $reason, array $replace = []): self
    {
        return new self(ToolText::line("crawler-view.errors.{$reason}", $replace), $reason, $replace);
    }

    /**
     * The same refusal, met on an address the page redirects to.
     */
    public function afterRedirect(): self
    {
        return new self(ToolText::line("crawler-view.redirect_errors.{$this->reason}", $this->replace), $this->reason, $this->replace);
    }
}
