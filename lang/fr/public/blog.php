<?php

/*
 * The blog's own words: the index, the frame around a post and the Atom feed.
 * The posts are markdown files under resources/blog.
 */
return [
    'name' => 'Blog',
    'title' => 'Blog de :name',
    'description' => 'Notes sur la construction de Bilis — stockage de logs, ClickHouse, OTLP et les décisions derrière un produit volontairement restreint.',

    'index_description' => 'Notes sur la construction de Bilis : stockage de logs, ClickHouse, OTLP et les décisions derrière un produit volontairement restreint.',
    'index_heading' => 'Notes sur la construction de Bilis',
    'index_intro' => 'Ce que nous avons choisi, ce que nous avons laissé de côté, et pourquoi. Surtout ce qui se voit mal de l\'extérieur : la forme de la table ClickHouse, le contrat à l\'entrée de l\'ingestion et les fonctions absentes à dessein.',
    // The label beside the number of posts; the number itself is printed separately.
    'count' => 'Article|Articles',
    'empty' => 'Rien de publié pour l\'instant.',

    // :date is a formatted date.
    'updated' => 'Mis à jour le :date',
    'on_this_page' => 'Sur cette page',
    'more_posts' => 'Autres articles',
    'older' => 'Plus ancien',
    'newer' => 'Plus récent',
    'all_posts' => 'Tous les articles',
    'feed' => 'Flux Atom',
];
