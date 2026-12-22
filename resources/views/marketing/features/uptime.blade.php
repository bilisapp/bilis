@php
    $regions = [
        ['Frankfurt', 'No answer, twice in a row', [28, 29]],
        ['Virginia', 'No answer, twice in a row', [28, 29]],
        ['Singapore', 'Answered in 212 ms', []],
    ];
@endphp

<x-marketing.feature-page
    feature="uptime"
    title="Uptime monitoring"
    description="Check your site or API every minute from several regions. Two regions have to agree before you get a message, with certificate warnings and incident history."
    lead="Bilis checks your site from several regions, as often as every minute. Two of them have to agree it’s down before anyone is woken up."
    :docs="['uptime', 'How a check is judged']"
    :next="['status', 'alerts', 'logs']"
    :points="[
        'Check the answer, too' => 'A page can load and still be wrong. Look for a piece of text, a JSON value or a pattern in the response.',
        'From down to why' => 'Every incident links to the logs your app wrote while it was happening. No second tool to open.',
        'No expired certificates' => 'You get a reminder 14 days before a certificate runs out, and another at three.',
    ]"
    :faq="[
        ['q' => 'How quickly does Bilis notice that my site is down?', 'a' => 'About two to three minutes for a check that runs every minute. At least two regions have to fail twice in a row, which is what separates a real outage from one bad network route. The message then goes to email, Slack or a webhook.'],
        ['q' => 'What can a Bilis uptime check test?', 'a' => 'Any HTTP or HTTPS address, with the method, headers and body you choose. Beyond the status code, a check can require a piece of text, a JSON value, a regular expression or a response size, and it watches the TLS certificate.'],
        ['q' => 'Can I run uptime checks on my own servers?', 'a' => 'Yes. When you host Bilis yourself you run its small probe in each place you want to check from, and it judges the results the same way. The Bilis server agent can also check addresses inside your private network.'],
    ]"
>
    <x-ui.panel role="img" aria-label="An example check. Frankfurt and Virginia failed their last two runs while Singapore still answers, so the check is down.">
        <x-slot:header>
            <span class="truncate text-sm font-semibold">Checkout</span>
            <span class="text-sm font-medium text-severity-error">Down, two regions agree</span>
        </x-slot:header>
        @foreach ($regions as [$region, $result, $failed])
            <div @class(['grid items-center gap-x-8 gap-y-3 px-5 py-5 md:grid-cols-[7rem_1fr_13rem]', 'border-b border-border/60' => ! $loop->last])>
                <span class="text-sm font-medium">{{ $region }}</span>
                <span class="flex h-8 gap-1">
                    @for ($run = 0; $run < 30; $run++)
                        <span class="flex-1 rounded-xs {{ in_array($run, $failed, true) ? 'bg-severity-error' : 'bg-muted-foreground/30' }}"></span>
                    @endfor
                </span>
                <span class="text-sm md:text-right {{ $failed === [] ? 'text-muted-foreground' : 'text-severity-error' }}">{{ $result }}</span>
            </div>
        @endforeach
    </x-ui.panel>

    <x-slot:detail heading="A message means it’s down." lead="One region failing is usually the internet between it and you. So Bilis compares them every minute before it says anything.">
        <x-marketing.fact-list :entries="[
            'Down' => 'Two regions failed twice in a row. You get a message, and an incident starts.',
            'Degraded' => 'One region is having trouble. It shows on the page, and you sleep.',
            'Up' => 'Everything answers. If it was down, you’re told it recovered.',
        ]" />
    </x-slot:detail>
</x-marketing.feature-page>
