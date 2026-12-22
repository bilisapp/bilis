{{-- An explainer written as data in lang/{locale}/tools: a list of blocks, so
     a translator edits sentences and never markup around them. Strings are
     ours and may hold inline HTML; nothing a visitor typed belongs here.
     Code is passed in by name, because it is not translated, and so are the
     rows of a table the page computes. Links are written with the English URL
     and follow the page's language. --}}
@props(['blocks', 'code' => [], 'tables' => []])

@foreach ($blocks as $block)
    @isset($block['h2'])
        <h2>{{ public_html($block['h2']) }}</h2>
    @endisset
    @isset($block['p'])
        <p>{{ public_html($block['p']) }}</p>
    @endisset
    @isset($block['ul'])
        <ul>
            @foreach ($block['ul'] as $item)
                <li>{{ public_html($item) }}</li>
            @endforeach
        </ul>
    @endisset
    @isset($block['code'])
        <pre><code>{{ $code[$block['code']] }}</code></pre>
    @endisset
    @isset($block['head'])
        <div class="overflow-x-auto">
            <table>
                <thead>
                    <tr>
                        @foreach ($block['head'] as $cell)
                            <th scope="col">{{ public_html($cell) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($block['rows'] ?? $tables[$block['table']] as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>{{ public_html($cell) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endisset
@endforeach
