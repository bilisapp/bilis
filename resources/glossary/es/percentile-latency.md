---
term: Latencia por percentiles
title: ¿Qué es la latencia por percentiles (p50, p95, p99)?
description: La latencia por percentiles es el tiempo de respuesta que no supera una parte de las peticiones. Cómo calcular p50, p95 y p99 y por qué no se promedian.
answer: La latencia por percentiles (percentile latency) es el tiempo de respuesta que no superó una parte determinada de las peticiones. Un p95 de 300 ms significa que el 95 % terminó en 300 ms o menos y el 5 % tardó más. El p50 describe una petición típica, mientras que el p95 y el p99 describen la cola lenta que una media oculta.
updated: 2026-12-21
related: distributed-tracing, metric-cardinality, metric-temporality
resources: /tools/percentile-calculator, /tools/uptime-calculator, /docs/ingestion/metrics
faq:
    - q: ¿Qué diferencia hay entre la latencia p95 y la p99?
      a: El p95 es el tiempo que no supera el 95 % de las peticiones, así que 1 de cada 20 es más lenta. El p99 deja fuera solo 1 de cada 100. El p99 muestra problemas menos frecuentes, pero necesita más tráfico para significar algo, porque con 100 peticiones depende de una o dos. Muchos equipos vigilan ambos.
    - q: ¿Se pueden promediar los p99 de varios servidores?
      a: No. Una media de percentiles no es el percentil de las peticiones combinadas, porque ignora cuántas atendió cada servidor y cómo se repartían. Combina los datos de partida, ya sean las duraciones originales o buckets de histograma con los mismos límites, y calcula el percentil sobre el resultado.
    - q: ¿Por qué mi latencia media es mayor que la mediana?
      a: La latencia suele ser asimétrica. Ninguna petición puede tardar menos de cero, pero unas pocas pueden tardar mucho, y esas suben la media sin mover la mediana. Una media muy por encima del p50 es señal de una cola lenta, así que mira después el p95 y el p99.
---

Diez peticiones, ordenadas por duración en milisegundos:

```text
42  45  47  48  50  52  55  60  95  1900
```

La media es 239,4 ms. Ninguna petición tardó nada parecido: nueve terminaron en menos de 100 ms y una tardó casi dos segundos. Los percentiles describen los mismos datos sin inventarse un valor.

## Cómo calcular uno

El método del rango más cercano (nearest-rank) es el más sencillo. Ordena los valores, multiplica el recuento por el percentil, redondea hacia arriba y toma el valor de esa posición.

| Percentil     | Posición entre 10 valores | Resultado | Significado                                        |
| ------------- | ------------------------- | --------- | -------------------------------------------------- |
| p50 (mediana) | 5.ª                       | 50 ms     | La mitad de las peticiones fue así de rápida o más |
| p90           | 9.ª                       | 95 ms     | 1 de cada 10 fue más lenta                         |
| p95           | 9,5, redondeado a la 10.ª | 1900 ms   | La cola se hace visible                            |
| p99           | 9,9, redondeado a la 10.ª | 1900 ms   | Otra vez la misma petición                         |

Las dos últimas filas muestran una limitación. Con diez muestras, el p95 y el p99 son simplemente el máximo. Un p99 necesita bastante más de cien peticiones en la ventana para decir algo que el máximo no diga. Otros métodos interpolan entre valores vecinos, así que dos herramientas pueden dar números algo distintos con los mismos datos. Puedes probar con tus propios valores en la [calculadora de percentiles](/tools/percentile-calculator).

## Por qué no se pueden promediar los percentiles

Dos servidores, uno con p99 = 20 ms y otro con p99 = 2000 ms. La media es 1010 ms. Esto es lo que puede valer el p99 combinado real, suponiendo que todas las peticiones de un servidor tardaran lo mismo:

| Peticiones en el servidor rápido | Peticiones en el servidor lento | Media de los dos p99 | p99 real |
| -------------------------------- | ------------------------------- | -------------------- | -------- |
| 9950                             | 50                              | 1010 ms              | 20 ms    |
| 9800                             | 200                             | 1010 ms              | 2000 ms  |

El número promediado es idéntico en las dos filas y erróneo en ambas. Lo mismo ocurre al promediar en el tiempo el p99 de un solo servidor.

## Percentiles a partir de histogramas

Guardar cada duración es caro, así que los sistemas de métricas cuentan las peticiones en buckets, y los buckets sí se pueden sumar. Toma 1000 peticiones:

| Bucket           | Peticiones | Total acumulado |
| ---------------- | ---------- | --------------- |
| hasta 100 ms     | 900        | 900             |
| de 100 a 250 ms  | 80         | 980             |
| de 250 a 500 ms  | 15         | 995             |
| de 500 a 1000 ms | 5          | 1000            |

El p95 es la petición número 950, que es la 50.ª de las 80 del segundo bucket. Suponiendo un reparto uniforme dentro de él, la estimación es 100 + 150 × 50/80 = 193,75 ms. El valor real podría estar en cualquier punto entre 100 y 250 ms. Los límites de los buckets deciden la precisión, así que coloca uno en el umbral que te importa.

## Porcentajes pequeños, muchos usuarios

La cola llega a más gente de lo que sugiere su nombre. _The Tail at Scale_, de Google, pone el ejemplo de una página que espera a 100 servidores en paralelo, cada uno lento el 1 % de las veces. La probabilidad de que al menos uno sea lento es 1 − 0,99¹⁰⁰, es decir, el 63 %. Lo raro para un servidor es lo normal para el usuario.

Para averiguar _por qué_ es lenta la cola, abre una petición lenta con la [trazabilidad distribuida](/glossary/distributed-tracing). Separa también las peticiones fallidas, porque los errores rápidos hacen que la latencia parezca mejor de lo que es.

## Cómo lo resuelve Bilis

Bilis muestra el p50, el p95 y el p99 de las métricas de histograma combinando primero los buckets e interpolando como se explica arriba. Los cuantiles calculados por el cliente, como los de una métrica de tipo summary, no se pueden combinar con exactitud y se marcan como aproximados. En las trazas, calcula los percentiles a partir de las duraciones de los spans con un algoritmo aproximado. La [guía de métricas](/docs/ingestion/metrics) indica cómo se dibuja cada tipo de métrica.

## Fuentes

- [Service Level Objectives](https://sre.google/sre-book/service-level-objectives/) y [Monitoring Distributed Systems](https://sre.google/sre-book/monitoring-distributed-systems/), libro de SRE de Google (en inglés): percentiles en lugar de medias y separación de las peticiones fallidas.
- [The Tail at Scale](https://cacm.acm.org/research/the-tail-at-scale/), Communications of the ACM, 2013 (en inglés): el ejemplo de los 100 servidores.
- [Histograms and summaries](https://prometheus.io/docs/practices/histograms/), documentación de Prometheus (en inglés): agregación y errores de estimación.
