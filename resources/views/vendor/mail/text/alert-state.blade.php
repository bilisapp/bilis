@props(['state', 'severity' => null])
{{ strtoupper(match ($state) { 'error' => 'Rule error', 'new' => 'New issue', 'regressed' => 'Regressed issue', 'down' => 'Check down', 'recovered' => 'Check recovered', 'tls_expiring' => 'Certificate expiring', default => $state }) }}{{ $severity ? ' · '.ucfirst($severity) : '' }}
