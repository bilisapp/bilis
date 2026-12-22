<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"; ?>
{{-- A status page's outages as Atom. An entry's id is made from the page's and
     the outage's own numbers, not its address: moving the page to a custom
     domain must not show every subscriber every outage again. --}}
@php
    $outages = [...$report['ongoing'], ...$report['past']];
    $changed = fn (array $outage): string => max($outage['startedAt'], $outage['endedAt'] ?? '', $outage['updates'][0]['at'] ?? '');
    $updated = $outages === [] ? $page->created_at?->toIso8601ZuluString() : max(array_map($changed, $outages));
@endphp
<feed xmlns="http://www.w3.org/2005/Atom" xml:lang="en">
    <title>{{ $page->name }} status</title>
    <id>urn:bilis:status-page:{{ $page->id }}</id>
    <link rel="alternate" type="text/html" href="{{ $page->publicUrl() }}" />
    <link rel="self" type="application/atom+xml" href="{{ $page->publicUrl('feed.xml') }}" />
    <updated>{{ $updated }}</updated>
    <author><name>{{ $page->name }}</name></author>
    @foreach ($outages as $outage)
        <entry>
            <title>{{ $outage['title'] }}</title>
            <id>urn:bilis:status-page:{{ $page->id }}:outage:{{ $outage['id'] }}</id>
            <link rel="alternate" type="text/html" href="{{ $page->publicUrl() }}" />
            <published>{{ $outage['startedAt'] }}</published>
            <updated>{{ $changed($outage) }}</updated>
            <content type="text">{{ $outage['endedAt'] === null ? 'Started '.$outage['startedAt'].' and not over yet.' : 'Lasted '.$outage['duration'].'.' }}@foreach ($outage['updates'] as $update)


{{ $update['body'] }}@endforeach</content>
        </entry>
    @endforeach
</feed>
