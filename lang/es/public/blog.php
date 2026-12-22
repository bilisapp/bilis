<?php

/*
 * The blog's own words: the index, the frame around a post and the Atom feed.
 * The posts are markdown files under resources/blog.
 */
return [
    'name' => 'Blog',
    'title' => 'Blog de :name',
    'description' => 'Notas sobre la construcción de Bilis: almacenamiento de logs, ClickHouse, OTLP y las decisiones detrás de un producto acotado a propósito.',

    'index_description' => 'Notas sobre la construcción de Bilis: almacenamiento de logs, ClickHouse, OTLP y las decisiones detrás de un producto acotado a propósito.',
    'index_heading' => 'Notas sobre la construcción de Bilis',
    'index_intro' => 'Qué elegimos, qué dejamos fuera y por qué. Sobre todo, las partes que cuesta ver desde fuera: la forma de la tabla de ClickHouse, el contrato en el borde de la ingesta y las funciones que faltan a propósito.',
    // The label beside the number of posts; the number itself is printed separately.
    'count' => 'Artículo|Artículos',
    'empty' => 'Aún no hay nada publicado.',

    // :date is a formatted date.
    'updated' => 'Actualizado: :date',
    'on_this_page' => 'En esta página',
    'more_posts' => 'Más artículos',
    'older' => 'Anterior',
    'newer' => 'Siguiente',
    'all_posts' => 'Todos los artículos',
    'feed' => 'Feed Atom',
];
