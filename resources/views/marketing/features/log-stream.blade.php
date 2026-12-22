{{-- The Logs page in the app's own language: a query, the volume it matched,
     and the lines. Each bar is [errors, warnings] on a shared scale. --}}
@php
    $volume = [[0, 6], [0, 9], [0, 5], [0, 8], [0, 12], [0, 7], [0, 10], [0, 8], [6, 14], [22, 20], [48, 24], [66, 30], [58, 28], [70, 26], [40, 22], [18, 16], [4, 10], [0, 8], [0, 9], [0, 6]];
    $lines = [
        ['20:14:07.412', 'error', 'POST /checkout failed: no database connection after 30s'],
        ['20:14:06.988', 'error', 'TooManyConnections: 100 of 100 in use'],
        ['20:14:02.310', 'warn', 'Waiting for a database connection, 12s so far'],
        ['20:13:58.027', 'error', 'TooManyConnections: 100 of 100 in use'],
        ['20:13:51.644', 'warn', 'Waiting for a database connection, 5s so far'],
        ['20:13:49.201', 'warn', 'Connection pool is 95% used'],
    ];
@endphp

<x-ui.panel role="img" aria-label="An example log search for warnings and errors from checkout. They climb sharply, and the newest lines say the database has run out of connections.">
    <div class="border-b border-border p-4 sm:px-5">
        <div class="flex min-h-10 items-center justify-between gap-4 rounded-md border border-input px-3 font-mono text-xs">
            <span class="py-2"><span class="text-muted-foreground">service:</span>checkout <span class="text-muted-foreground">level:</span>&gt;=warn</span>
            <span class="flex items-center gap-2 font-sans font-medium"><span class="size-1.5 rounded-full bg-severity-debug"></span>Live</span>
        </div>
    </div>
    <div class="flex h-28 items-end gap-1 border-b border-border px-5 pt-5">
        @foreach ($volume as [$errors, $warnings])
            <span class="flex h-full flex-1 flex-col justify-end">
                <span class="bg-severity-error" style="height: {{ $errors }}%"></span>
                <span class="bg-severity-warn" style="height: {{ $warnings }}%"></span>
            </span>
        @endforeach
    </div>
    @foreach ($lines as [$time, $level, $message])
        <div @class([
            'grid grid-cols-[6.5rem_1fr] items-baseline gap-x-4 gap-y-1 px-5 py-2.5 font-mono text-xs sm:grid-cols-[6.5rem_3.5rem_5rem_1fr]',
            'border-b border-border/60' => ! $loop->last,
            'bg-severity-error/[0.06]' => $level === 'error',
        ])>
            <span class="text-muted-foreground tabular-nums">{{ $time }}</span>
            <span class="font-medium uppercase {{ $level === 'error' ? 'text-severity-error' : 'text-severity-warn' }}">{{ $level }}</span>
            <span class="hidden text-muted-foreground sm:block">checkout</span>
            <span class="col-span-2 sm:col-span-1">{{ $message }}</span>
        </div>
    @endforeach
</x-ui.panel>
