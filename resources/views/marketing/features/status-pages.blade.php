@php
    /* Ninety days, oldest first; the days with an outage are listed. */
    $services = [['Website', [], '100%'], ['Checkout', [41, 89], '99.94%'], ['API', [41], '99.98%']];
@endphp

<x-marketing.feature-page
    feature="status"
    title="Status pages"
    description="A public status page driven by your uptime checks. Outages appear on their own, you add updates in your own words, and it can live on your own domain."
    lead="Give customers one place to look. Your status page updates itself from your uptime checks, under names they recognise."
    :docs="['uptime', 'Set up a status page']"
    :next="['uptime', 'alerts', 'logs']"
    :points="[
        'It updates itself' => 'A service shows as down while its check has an open incident, and recovers when the check does.',
        'Say it in your words' => 'Post an update while you work on it, and another when it’s over. It’s public as soon as you send it.',
        'It’s your page' => 'Your name at the top, no Bilis logo, and your own address, such as status.example.com.',
    ]"
    :faq="[
        ['q' => 'What do visitors see on a Bilis status page?', 'a' => 'They see the services you chose, under the public names you gave them, with 90 days of history, any outage in progress and the updates you wrote. Check addresses, status codes, error messages and exact response times stay private to your team.'],
        ['q' => 'Can I use my own domain for the status page?', 'a' => 'Yes. Enter a subdomain such as status.example.com and add the two DNS records Bilis shows you. It finds them, gets the certificate and starts serving the page. A self-hosted Bilis needs its proxy set up for this first, as the documentation describes.'],
        ['q' => 'How do customers follow an outage?', 'a' => 'They can keep the page open, since it refreshes itself every minute, or subscribe to its Atom feed in a feed reader or a chat tool that supports feeds. Every update you post during an outage appears in both places.'],
    ]"
>
    <div class="rounded-lg bg-card px-6 py-8 ring-1 ring-border sm:px-12 sm:py-12" role="img" aria-label="An example status page for a shop. Checkout is down, with an update from the team, above 90 days of history for three services.">
        <p class="text-lead font-semibold tracking-tight">Tidewater Shop status</p>
        <p class="mt-8 text-4xl leading-tight font-medium tracking-display sm:text-headline">Checkout is down</p>
        <div class="mt-6 grid gap-x-6 gap-y-2 md:grid-cols-[10rem_1fr]">
            <p class="text-sm text-muted-foreground"><span class="block font-semibold text-foreground">Tidewater team</span>20:19</p>
            <p class="max-w-2xl text-xl leading-relaxed tracking-tight">We’ve found the cause and are putting the fix in place. Your basket is safe, and nobody has been charged twice.</p>
        </div>
        <div class="mt-10 flex justify-between text-caption text-muted-foreground"><span>Last 90 days</span><span>Uptime</span></div>
        @foreach ($services as [$service, $outages, $uptime])
            <div class="grid grid-cols-[1fr_auto] items-center gap-x-6 gap-y-2 py-3 text-sm md:grid-cols-[10rem_1fr_4rem]">
                <span>{{ $service }}@if (in_array(89, $outages, true)) <span class="ml-1 font-medium text-severity-error">Down</span>@endif</span>
                <span class="order-last col-span-2 flex h-4 gap-px md:order-none md:col-span-1">
                    @for ($day = 0; $day < 90; $day++)
                        <span class="min-w-0 flex-1 rounded-[1px] {{ in_array($day, $outages, true) ? 'bg-severity-error' : 'bg-muted-foreground/35' }}"></span>
                    @endfor
                </span>
                <span class="text-right font-mono text-caption tabular-nums">{{ $uptime }}</span>
            </div>
        @endforeach
    </div>
</x-marketing.feature-page>
