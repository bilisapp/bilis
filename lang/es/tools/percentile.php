<?php

return [
    'title' => 'Calculadora de percentiles: p50, p95 y p99',
    'description' => 'Calcula p50, p90, p95 y p99 a partir de los límites y recuentos de un histograma, y mira el error de interpolación y lo que oculta el último bucket.',
    'heading' => 'Calculadora de percentiles para histogramas',
    'answer' => 'Un histograma guarda cuántos valores cayeron en cada bucket, no los valores en sí, así que sus p50, p90, p95 y p99 son estimaciones. Pega los límites y los recuentos de los buckets para obtenerlos: la calculadora busca el bucket que contiene cada posición e interpola dentro de él, igual que Prometheus.',

    'fields' => [
        'bounds' => ['label' => 'Límites de los buckets', 'hint' => 'Límites superiores en orden ascendente, en cualquier unidad. Sepáralos con comas o espacios.'],
        'counts' => ['label' => 'Recuentos de los buckets', 'hint' => 'Un recuento por bucket, sin acumular, más uno final para todo lo que supera el límite más alto.'],
    ],
    'submit' => 'Calcular',

    'result' => [
        'open' => 'En el bucket abierto: el valor real está por encima de :lower, y el histograma no puede decir cuánto.',
        'open_low' => 'En el primer bucket: el valor real es :upper o menos, y nada indica cuánto menos.',
        'between' => 'El valor real está por encima de :lower y es como máximo :upper.',
        'observations' => '{1} :formatted observación en :buckets buckets.|[2,*] :formatted observaciones en :buckets buckets.',
        'bucket' => 'Bucket',
        'count' => 'Recuento',
        'cumulative' => 'Acumulado',
        'above' => 'más de :lower',
        'up_to' => 'hasta :upper',
        'range' => 'de :lower a :upper',
    ],

    'errors' => [
        'number' => 'Uno de los valores no es un número que podamos usar. Escribe números sencillos separados por comas o espacios, con punto para los decimales.',
        'empty' => 'Escribe al menos un límite de bucket.',
        'too_many' => 'Son más de :limit límites. Combina antes los buckets contiguos.',
        'order' => 'Los límites deben ir en orden ascendente, cada uno mayor que el anterior.',
        'lengths' => 'Las dos listas no encajan. :bounds límites forman :expected buckets, porque el último contiene todo lo que supera el límite más alto, y hay :counts recuentos.',
        'negative' => 'Un bucket no puede tener un recuento negativo.',
        'no_observations' => 'Todos los buckets están vacíos, así que no hay ningún percentil que leer.',
    ],

    'explainer' => [
        ['h2' => 'Cómo se lee un percentil en un histograma'],
        ['p' => 'El p95 es el valor que el 95 % de las observaciones no supera. Con 1000 observaciones, es la número 950. Un histograma no conserva ese valor, solo en qué bucket está, así que la calculadora suma los recuentos hasta llegar a esa posición y supone que los valores del bucket están repartidos de manera uniforme.'],
        ['code' => 'formula'],
        ['p' => 'En el ejemplo inicial, el p50 es la posición 500. El primer bucket contiene las posiciones de la 1 a la 600 y va de 0 a 100, así que la estimación es 100 × 500 / 600 = 83,3.'],
        ['h2' => 'Cuánto puede equivocarse la estimación'],
        ['p' => 'Tanto como ancho sea el bucket. Si el p90 cae en un bucket de 250 a 500, el valor real puede estar en cualquier punto de ese rango, sea cual sea el número que se muestre. La estimación solo es exacta cuando el percentil coincide con un límite. Para poder fiarte de un número sobre el que alertas, pon un límite de bucket justo en el umbral.'],
        ['h2' => 'El último bucket, sin límite superior'],
        ['p' => 'El último bucket no tiene límite superior, así que no hay hacia dónde interpolar. Esta calculadora, igual que <a href="https://prometheus.io/docs/prometheus/latest/querying/functions/#histogram_quantile"><code>histogram_quantile</code></a> de Prometheus, devuelve en su lugar el límite más alto. Un p99 clavado en tu límite más alto que nunca se mueve significa que las peticiones más lentas quedan fuera del histograma: añade buckets más grandes.'],
        ['h2' => 'Los buckets de Prometheus son acumulados'],
        ['p' => 'Una serie <code>_bucket</code> de Prometheus cuenta todo hasta su etiqueta <code>le</code>, así que <code>600, 850, 950, 990, 1000</code> tiene que convertirse antes en <code>600, 250, 100, 40, 10</code>: resta a cada recuento el anterior. Los <code>bucketCounts</code> de OpenTelemetry ya son un recuento por bucket y se pueden pegar tal cual.'],
        ['h2' => 'Percentiles en Bilis'],
        ['p' => '<a href=":home">Bilis</a> dibuja el p50, el p95 y el p99 de cualquier histograma de OpenTelemetry con el mismo código que ejecuta esta página, así que ambos coinciden. Primero suma los buckets de todas las series y después lee el percentil. Consulta <a href=":metrics">cómo enviar métricas</a>.'],
    ],

    'faq' => [
        ['q' => '¿Cómo se calcula el p95 a partir de los buckets de un histograma?', 'a' => 'Multiplica el recuento total por 0,95 para obtener una posición y suma los recuentos de los buckets hasta alcanzarla. El p95 está en ese bucket. Estímalo por interpolación lineal: límite inferior + ancho del bucket × (posición − recuento anterior al bucket) ÷ recuento del bucket.'],
        ['q' => '¿Por qué mi p99 es siempre el mismo número?', 'a' => 'Probablemente sea el límite del bucket más alto. Cuando el p99 cae en el bucket abierto por encima de ese límite, el histograma no tiene un tope hacia el que interpolar, y herramientas como Prometheus devuelven el propio límite. Añade buckets más grandes hasta que menos del 1 % de los valores supere el último.'],
        ['q' => '¿Puedo promediar los percentiles de varios servidores?', 'a' => 'No. La media de dos p95 no es el p95 del tráfico combinado, porque ignora cuántas peticiones atendió cada servidor y cómo se repartían. Suma los recuentos de los histogramas, bucket a bucket, y lee el percentil del total.'],
        ['q' => '¿Qué diferencia hay entre p50, p95 y p99?', 'a' => 'El p50 es la mediana: la mitad de los valores no lo supera. El p95 deja fuera el 5 % más lento y el p99, el 1 % más lento. En latencia, el p50 describe una petición típica, mientras que el p95 y el p99 describen las lentas, que las medias ocultan.'],
        ['q' => '¿Qué precisión tiene un percentil sacado de un histograma?', 'a' => 'Es tan preciso como estrecho sea el bucket en el que cae. El valor real está en algún punto entre los límites de ese bucket, y el número interpolado supone un reparto uniforme que las latencias reales rara vez tienen. Unos buckets estrechos alrededor de los valores que te importan reducen el error.'],
    ],
];
