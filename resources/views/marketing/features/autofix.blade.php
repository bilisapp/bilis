<x-marketing.feature-page
    feature="autofix"
    title="Autofix: errors to pull requests"
    description="Autofix turns a recurring production error into a GitHub pull request, then checks your logs after you merge and tells you whether the error stopped."
    lead="An agent takes the error, its stack and the request that failed, and opens a pull request. After you merge, Bilis checks the logs to see if it worked."
    :docs="['getting-started/overview', 'Read the docs']"
    :next="['issues', 'traces', 'agent']"
    :points="[
        'It starts with the evidence' => 'The agent gets what you would ask for: the exception, the lines around it and the full path of the failing request.',
        'You decide what ships' => 'It opens a pull request and stops there. You read it, change it or close it, like any other.',
        'Your key, your budget' => 'Bring a key from Anthropic, OpenAI or OpenRouter, and set how many runs a day each repository gets.',
    ]"
    :faq="[
        ['q' => 'Does Autofix merge changes by itself?', 'a' => 'No. Autofix opens a pull request on GitHub and a person decides whether to merge it. It is switched on for each repository separately, and a pull request it opens goes through the same review and automated checks as any other change.'],
        ['q' => 'How does Autofix know the fix worked?', 'a' => 'After you merge, Bilis looks for the same error in your logs. If it has stopped, Bilis says so in a comment on the pull request. If it is still happening a day later, it says that instead, so a fix that missed is not forgotten.'],
        ['q' => 'What is an Autofix agent allowed to change?', 'a' => 'It changes application code in the repository you connected. When it is working from a production error, dependency files, build files and CI configuration are off limits, and Bilis checks the result against that list before it opens a pull request.'],
    ]"
>
    <div class="grid gap-6 lg:grid-cols-[1fr_24rem]">
        <x-ui.panel>
            <x-slot:header>
                <span class="text-sm font-semibold">Close connections after each export</span>
                <span class="text-caption text-muted-foreground">Opened by Autofix</span>
            </x-slot:header>
            <pre class="overflow-x-auto py-5 font-mono text-caption leading-6"><code class="block w-max min-w-full"><span class="block px-6">  for (const order of orders) {</span><span class="block px-6">    const db = await pool.connect();</span><span class="block bg-severity-error/10 px-6">-   await exportOrder(db, order);</span><span class="block bg-mark-teal/15 px-6">+   try { await exportOrder(db, order); }</span><span class="block bg-mark-teal/15 px-6">+   finally { db.release(); }</span><span class="block px-6">  }</span></code></pre>
        </x-ui.panel>
        <x-ui.panel title="After you merge">
            <div class="flex flex-1 flex-col justify-center p-6">
                <p class="text-xl font-semibold tracking-tight">The error stopped.</p>
                <p class="mt-2 text-sm leading-relaxed text-muted-foreground">TooManyConnections happened 48 times before the merge, and hasn’t been seen since.</p>
            </div>
        </x-ui.panel>
    </div>
</x-marketing.feature-page>
