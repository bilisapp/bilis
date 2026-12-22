<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"; ?>
{{-- The Atom feed.

     Ids are the post URLs: a post's URL is its permanent name here — the
     slug comes from the filename and renaming a file is renaming the post —
     so there is nothing a `tag:` URI would buy that this does not.

     `updated` is the publication date, or the `updated:` a post declares —
     never the file's modification time, so fixing a typo does not push the
     post back to the top of every subscriber's reader. --}}
<feed xmlns="http://www.w3.org/2005/Atom"
      xml:lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <title>{{ __('public/blog.title', ['name' => config('app.name', 'Bilis')]) }}</title>
    <subtitle>{{ __('public/blog.description') }}</subtitle>
    <id>{{ \App\Services\Seo\StructuredData::canonical(public_route('blog.index')) }}</id>
    <link rel="alternate"
          type="text/html"
          href="{{ \App\Services\Seo\StructuredData::canonical(public_route('blog.index')) }}" />
    <link rel="self"
          type="application/atom+xml"
          href="{{ \App\Services\Seo\StructuredData::canonical(public_route('blog.feed')) }}" />
    <updated>{{ $updated->toAtomString() }}</updated>
    <author>
        <name>{{ config('app.name', 'Bilis') }}</name>
    </author>
    @foreach ($posts as $post)
        <entry>
            <title>{{ $post->title }}</title>
            <id>{{ \App\Services\Seo\StructuredData::canonical($post->url()) }}</id>
            <link rel="alternate"
                  type="text/html"
                  href="{{ \App\Services\Seo\StructuredData::canonical($post->url()) }}" />
            <published>{{ $post->date->toAtomString() }}</published>
            <updated>{{ $post->lastChanged()->toAtomString() }}</updated>
            <author>
                <name>{{ $post->author ?? config('app.name', 'Bilis') }}</name>
            </author>
            @if ($post->description)
                <summary type="text">{{ $post->description }}</summary>
            @endif
            <content type="html">{{ $entries[$loop->index] }}</content>
        </entry>
    @endforeach
</feed>
