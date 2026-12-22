<?php

/*
 * The blog's own words: the index, the frame around a post and the Atom feed.
 * The posts are markdown files under resources/blog.
 */
return [
    'name' => 'Blog',
    'title' => ':name blog',
    'description' => 'Notes on building Bilis — log storage, ClickHouse, OTLP, and the decisions behind a deliberately narrow product.',

    'index_description' => 'Notes on building Bilis: log storage, ClickHouse, OTLP, and the decisions behind a deliberately narrow product.',
    'index_heading' => 'Notes on building Bilis',
    'index_intro' => 'What we chose, what we left out, and why. Mostly the parts that are hard to see from the outside: the shape of the ClickHouse table, the contract at the edge of ingest, and the features that are missing on purpose.',
    // The label beside the number of posts; the number itself is printed separately.
    'count' => 'Post|Posts',
    'empty' => 'Nothing published yet.',

    // :date is a formatted date.
    'updated' => 'Updated :date',
    'on_this_page' => 'On this page',
    'more_posts' => 'More posts',
    'older' => 'Older',
    'newer' => 'Newer',
    'all_posts' => 'All posts',
    'feed' => 'Atom feed',
];
