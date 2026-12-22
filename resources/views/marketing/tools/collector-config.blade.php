@php
    use App\Services\Tools\CollectorConfig;
    use App\Services\Tools\ToolText;

    /** @var CollectorConfig $collector */
    $yaml = $collector->yaml();

    $run = "otelcol-contrib validate --config=config.yaml\n"
        .CollectorConfig::KEY_VARIABLE.'=… otelcol-contrib --config=config.yaml';

    $select = 'w-full rounded-md border border-input bg-background px-3 py-2 text-sm';
@endphp

<x-tools.page route="tools.collector-config"
              :title="__('tools/collector-config.title')"
              :description="__('tools/collector-config.description')"
              :heading="__('tools/collector-config.heading')"
              :answer="__('tools/collector-config.answer')"
              :faq="ToolText::faq('collector-config')">
    <form method="GET"
          action="{{ public_route('tools.collector-config') }}"
          data-tool-form
          class="grid gap-10 lg:grid-cols-2">
        <div class="grid content-start gap-6">
            <x-tools.field id="collector-endpoint"
                           name="endpoint"
                           inputmode="url"
                           autocomplete="off"
                           spellcheck="false"
                           :value="$collector->endpoint"
                           :label="__('tools/collector-config.fields.endpoint.label')"
                           :hint="__('tools/collector-config.fields.endpoint.hint')" />

            @foreach ([
                ['signals', 'signal', CollectorConfig::SIGNALS, $collector->signals],
                ['receivers', 'receiver', array_keys(CollectorConfig::RECEIVERS), $collector->receivers],
            ] as [$group, $labels, $options, $chosen])
                <fieldset class="grid gap-2"
                          aria-describedby="collector-{{ $group }}-hint">
                    <legend class="mb-2 text-sm font-medium">{{ __('tools/collector-config.fields.'.$group) }}</legend>
                    <div class="flex flex-wrap gap-x-6 gap-y-2">
                        @foreach ($options as $option)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox"
                                       name="{{ $group }}[]"
                                       value="{{ $option }}"
                                       class="accent-primary"
                                       @checked(in_array($option, $chosen, true))>
                                {{ __('tools/collector-config.fields.'.$labels.'.'.$option) }}
                            </label>
                        @endforeach
                    </div>
                    <p id="collector-{{ $group }}-hint"
                       class="text-xs text-muted-foreground">{{ __('tools/collector-config.fields.'.$group.'_hint') }}</p>
                </fieldset>
            @endforeach

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid content-start gap-2">
                    <label for="collector-listen"
                           class="text-sm font-medium">{{ __('tools/collector-config.fields.listen') }}</label>
                    <select id="collector-listen"
                            name="listen"
                            class="{{ $select }}">
                        <option value="local">{{ __('tools/collector-config.fields.listen_local') }}</option>
                        <option value="all"
                                @selected($collector->listensOnAllInterfaces)>{{ __('tools/collector-config.fields.listen_all') }}</option>
                    </select>
                </div>
                @foreach (['memory' => $collector->memoryMib, 'batch' => $collector->batchItems, 'flush' => $collector->flushMilliseconds] as $name => $value)
                    <x-tools.field :id="'collector-'.$name"
                                   :name="$name"
                                   type="number"
                                   inputmode="numeric"
                                   min="1"
                                   step="1"
                                   :value="$value"
                                   :label="__('tools/collector-config.fields.'.$name.'.label')"
                                   :hint="__('tools/collector-config.fields.'.$name.'.hint')" />
                @endforeach
            </div>

            <div>
                <x-tools.submit>{{ __('tools/collector-config.submit') }}</x-tools.submit>
            </div>
        </div>

        <div data-tool-result
             aria-live="polite"
             class="grid min-w-0 content-start gap-4">
            @if ($collector->error !== null)
                <p class="rounded-lg border border-border bg-background px-4 py-3 text-sm text-severity-error"
                   data-test="collector-error">{{ $collector->error }}</p>
            @endif

            @if ($collector->error === null)
                @foreach ($collector->notes() as $note)
                    <p class="rounded-lg border border-border bg-background px-4 py-3 text-sm text-muted-foreground"
                       data-test="collector-note">{{ $note }}</p>
                @endforeach
            @endif

            @if ($yaml !== null)
                <div class="overflow-hidden rounded-xl border border-border bg-background">
                    <div class="flex items-center justify-between gap-4 border-b border-border px-4 py-2">
                        <span class="font-mono text-xs text-muted-foreground">{{ __('tools/collector-config.result.file') }}</span>
                        <x-tools.copy target="collector-yaml" />
                    </div>
                    <pre class="overflow-x-auto p-4 font-mono text-xs leading-relaxed"><code id="collector-yaml"
                              data-test="collector-yaml">{{ $yaml }}</code></pre>
                </div>
                <p class="text-sm leading-relaxed text-muted-foreground">{!! __('tools/collector-config.result.key', ['variable' => CollectorConfig::KEY_VARIABLE]) !!}</p>
            @endif
        </div>
    </form>

    <x-slot:explainer>
        <x-tools.prose :blocks="__('tools/collector-config.explainer', [
            'home' => route('home'),
            'shippers' => route('docs.show', ['section' => 'ingestion', 'page' => 'shippers']).'#opentelemetry-collector',
            'agent' => route('docs.show', ['section' => 'ingestion', 'page' => 'server-agent']),
        ])"
                       :code="['run' => $run]" />
    </x-slot:explainer>
</x-tools.page>
