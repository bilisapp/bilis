@php
    use App\Services\Tools\ToolText;

    /** @var \App\Services\Tools\Traceparent $parsed */
    $flags = array_filter([
        __($parsed->isSampled() ? 'tools/traceparent.result.sampled_on' : 'tools/traceparent.result.sampled_off'),
        __($parsed->isRandom() ? 'tools/traceparent.result.random_on' : 'tools/traceparent.result.random_off'),
        $parsed->unknownFlagBits() ? __('tools/traceparent.result.unknown_bits') : null,
    ]);

    // Drawn under the header value, each label starting at its field.
    $anatomy = "traceparent: 00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01\n"
        ."             │  │                                │                │\n"
        .'             │  '.mb_str_pad(__('tools/traceparent.anatomy.trace_id'), 33).mb_str_pad(__('tools/traceparent.anatomy.parent_id'), 17).__('tools/traceparent.anatomy.flags')."\n"
        .'             '.__('tools/traceparent.anatomy.version');
@endphp

<x-tools.page route="tools.traceparent"
              :title="__('tools/traceparent.title')"
              :description="__('tools/traceparent.description')"
              :heading="__('tools/traceparent.heading')"
              :answer="__('tools/traceparent.answer')"
              :faq="ToolText::faq('traceparent')">
    <form method="GET"
          action="{{ public_route('tools.traceparent') }}"
          data-tool-form
          class="grid gap-6">
        <div class="grid gap-2">
            <label for="traceparent-value"
                   class="text-sm font-medium">traceparent</label>
            <input id="traceparent-value"
                   name="value"
                   type="text"
                   autocomplete="off"
                   spellcheck="false"
                   placeholder="00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01"
                   value="{{ $generated ? '' : $value }}"
                   class="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-sm">
            <div class="flex flex-wrap gap-2">
                <x-tools.submit>{{ __('tools/traceparent.submit') }}</x-tools.submit>
                <button type="submit"
                        name="generate"
                        value="1"
                        class="rounded-md border border-border px-5 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground">{{ __('tools/traceparent.generate') }}</button>
            </div>
        </div>

        <div data-tool-result
             aria-live="polite"
             class="grid gap-4">
            @if ($parsed->isParsed())
                <div class="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-background px-4 py-3">
                    <code id="traceparent-header"
                          class="min-w-0 font-mono text-sm break-all">{{ $parsed->header() }}</code>
                    <x-tools.copy target="traceparent-header"
                                  class="ml-auto shrink-0" />
                </div>

                @if ($generated)
                    <p class="text-sm text-muted-foreground"
                       data-test="traceparent-generated">{{ __('tools/traceparent.result.generated') }}</p>
                @elseif ($parsed->isValid())
                    <p class="text-sm text-severity-debug"
                       data-test="traceparent-valid">{{ __('tools/traceparent.result.valid') }}</p>
                @endif

                <dl class="grid gap-px overflow-hidden rounded-xl border border-border bg-border sm:grid-cols-2">
                    @foreach ([
                        ['version', $parsed->version, __($parsed->version === '00' ? 'tools/traceparent.result.version_current' : 'tools/traceparent.result.version_future')],
                        ['flags', $parsed->flags, implode(' · ', $flags)],
                        ['trace_id', $parsed->traceId, __('tools/traceparent.result.trace_id_note')],
                        ['parent_id', $parsed->parentId, __('tools/traceparent.result.parent_id_note')],
                    ] as [$key, $field, $note])
                        <div class="bg-background p-4">
                            <dt class="text-xs text-muted-foreground">{{ __('tools/traceparent.result.'.$key) }}</dt>
                            <dd class="mt-1 font-mono text-sm break-all">{{ $field }}</dd>
                            <dd class="mt-1 text-xs text-muted-foreground">{{ $note }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            @if ($parsed->errors !== [])
                <ul class="grid gap-2 text-sm"
                    data-test="traceparent-errors">
                    @foreach ($parsed->errors as $error)
                        <li class="rounded-lg border border-border bg-background px-4 py-3 text-severity-error">{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </form>

    <x-slot:explainer>
        <x-tools.prose :blocks="__('tools/traceparent.explainer', ['home' => route('home'), 'docs' => route('docs.show', ['section' => 'ingestion', 'page' => 'traces'])])"
                       :code="['anatomy' => $anatomy]" />
    </x-slot:explainer>
</x-tools.page>
