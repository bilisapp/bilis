---
term: Cardinalidad de métricas
title: ¿Qué es la cardinalidad de una métrica?
description: La cardinalidad es el número de series temporales que crea una métrica. Cómo calcularla, por qué una etiqueta la multiplica por 10.000 y cómo reducirla.
answer: La cardinalidad de una métrica (metric cardinality) es el número de series temporales únicas que produce, una por cada combinación distinta de los valores de sus etiquetas o atributos. El límite superior es el producto del número de valores que puede tomar cada etiqueta. Una cardinalidad alta eleva el coste de memoria, almacenamiento y consulta, sea cual sea el tráfico.
updated: 2026-12-21
related: metric-temporality, percentile-latency, structured-logging
resources: /docs/ingestion/metrics
faq:
    - q: ¿Qué se considera cardinalidad alta en una métrica?
      a: Depende del sistema, pero Prometheus publica una orientación. Sugiere mantener la cardinalidad de una métrica por debajo de 10 cuando sea posible, limitar a unas pocas las métricas que la superen y buscar otra solución cuando una pase de 100 o pueda llegar a crecer tanto. La señal de alarma más clara es una etiqueta sin un límite superior de valores.
    - q: ¿Por qué los ID de usuario no deben ser etiquetas de métricas?
      a: Cada usuario crearía una serie temporal nueva por cada combinación de las demás etiquetas, y el número crece mientras ganes usuarios. Diez mil usuarios multiplican por diez mil el peor caso de una métrica. Registra el ID de usuario en una línea de log o en un span, donde un valor distinto más no cuesta casi nada.
    - q: ¿Aumenta la cardinalidad de una métrica con más tráfico?
      a: No directamente. Un contador que se incrementa un millón de veces por minuto sigue siendo una sola serie temporal y exporta un punto de datos por intervalo. La cardinalidad crece cuando aparecen valores nuevos en las etiquetas, por ejemplo rutas, hosts o clientes nuevos. El tráfico solo importa cuando trae valores que no se habían visto antes.
---

Una métrica parece una sola cosa en un gráfico, pero se guarda como muchas. `http.server.requests` con una etiqueta `method` es una serie para `GET`, otra para `POST`, y así sucesivamente. La cardinalidad es el número de esas series.

## Cómo calcularla

Multiplica el número de valores que puede tomar cada etiqueta:

| Etiqueta      | Valores distintos | Producto acumulado |
| ------------- | ----------------- | ------------------ |
| `method`      | 4                 | 4                  |
| `route`       | 30                | 120                |
| `status_code` | 6                 | 720                |
| `instance`    | 10                | 7200               |
| `user_id`     | 10.000            | 72.000.000         |

Las cuatro primeras etiquetas dan como máximo 7200 series. Con una exportación por minuto son 7200 × 1440 = 10.368.000 puntos de datos al día, algo manejable. Añadir `user_id` sube el límite a 72 millones de series.

Este es el peor caso. Los números reales son menores, porque no todos los usuarios llaman a todas las rutas en todas las instancias. Aun así, el crecimiento lo fija el producto, y por eso una sola etiqueta puede tumbar un almacén de métricas que el día anterior estaba sano.

Los histogramas cuestan todavía más. En el formato clásico de Prometheus cada bucket es una serie propia, más una para la suma y otra para el recuento, así que un histograma con 12 buckets, incluido `+Inf`, son 14 series por combinación de etiquetas.

## Qué etiquetas son seguras

| Normalmente seguras               | Normalmente no                   |
| --------------------------------- | -------------------------------- |
| Método HTTP                       | ID de usuario, pedido o petición |
| Plantilla de ruta: `/orders/{id}` | Ruta literal: `/orders/41902`    |
| Código o clase de estado          | Texto del mensaje de error       |
| Región o zona de disponibilidad   | Dirección IP del cliente         |
| Nombre de la cola                 | Sentencia SQL completa           |

La prueba es si puedes escribir hoy todos los valores posibles. Si los usuarios, los clientes o los atacantes pueden inventarse otros nuevos, la etiqueta no tiene límite. La ruta literal es la trampa en la que más se cae, porque parece acotada hasta que un crawler pide miles de URL que no existen.

## Qué pasa en el límite

Los SDK de OpenTelemetry tienen una válvula de seguridad. La especificación fija un límite predeterminado de 2000 combinaciones de atributos por métrica. Las mediciones que lo superan no se pierden, pero se combinan todas en una sola serie que lleva `otel.metric.overflow = true`. El total sigue siendo correcto; el desglose, no. Si ves ese atributo en tus datos, una etiqueta está fuera de control.

El límite se aplica dentro de cada instancia del SDK. Cien procesos con 2000 series cada uno siguen enviando 200.000 al backend.

## Cómo reducirla

1. **Quita la etiqueta en el origen.** Una vista (view) de OpenTelemetry puede conservar solo los atributos que indiques.
2. **Sustituye los valores por grupos.** Usa la plantilla de ruta en lugar de la ruta, o `5xx` en lugar de cada código.
3. **Lleva el detalle a otra señal.** Pon el ID de usuario en el [span](/glossary/span) o en una línea de [log estructurado](/glossary/structured-logging). Ambos registran eventos individuales, así que ahí se esperan valores distintos.

Lo que no debes hacer es quitar una etiqueta sobre la que alertas. Si la pregunta es “¿qué región está fallando?”, `region` tiene que quedarse.

## Cómo lo resuelve Bilis

Bilis guarda una fila por punto de datos y no impone un límite de cardinalidad en la ingesta, así que el coste de una etiqueta descontrolada es espacio en disco y gráficos más lentos. Un gráfico lee como máximo 500 series y dibuja como máximo 10 grupos, e indica cuántos ha dejado fuera. La [guía de métricas](/docs/ingestion/metrics) tiene un apartado de dimensionamiento basado en el número de series y el intervalo de exportación.

## Fuentes

- [Metric and label naming](https://prometheus.io/docs/practices/naming/) e [Instrumentation](https://prometheus.io/docs/practices/instrumentation/), documentación de Prometheus (en inglés): etiquetas sin límite y las cifras orientativas.
- [Metric types](https://prometheus.io/docs/concepts/metric_types/), documentación de Prometheus (en inglés): las series que hay detrás de un histograma clásico.
- [Metrics SDK](https://opentelemetry.io/docs/specs/otel/metrics/sdk/), especificación de OpenTelemetry (en inglés): el límite de cardinalidad predeterminado y el atributo de desbordamiento.
