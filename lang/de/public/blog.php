<?php

/*
 * The blog's own words: the index, the frame around a post and the Atom feed.
 * The posts are markdown files under resources/blog.
 */
return [
    'name' => 'Blog',
    'title' => ':name-Blog',
    'description' => 'Notizen zur Entwicklung von Bilis – Log-Speicherung, ClickHouse, OTLP und die Entscheidungen hinter einem bewusst eng gefassten Produkt.',

    'index_description' => 'Notizen zur Entwicklung von Bilis: Log-Speicherung, ClickHouse, OTLP und die Entscheidungen hinter einem bewusst eng gefassten Produkt.',
    'index_heading' => 'Notizen zur Entwicklung von Bilis',
    'index_intro' => 'Was wir gewählt haben, was wir weggelassen haben und warum. Vor allem die Teile, die man von außen schlecht sieht: der Aufbau der ClickHouse-Tabelle, der Vertrag am Rand des Ingests und die Funktionen, die mit Absicht fehlen.',
    // The label beside the number of posts; the number itself is printed separately.
    'count' => 'Beitrag|Beiträge',
    'empty' => 'Noch nichts veröffentlicht.',

    // :date is a formatted date.
    'updated' => 'Aktualisiert: :date',
    'on_this_page' => 'Auf dieser Seite',
    'more_posts' => 'Weitere Beiträge',
    'older' => 'Älter',
    'newer' => 'Neuer',
    'all_posts' => 'Alle Beiträge',
    'feed' => 'Atom-Feed',
];
