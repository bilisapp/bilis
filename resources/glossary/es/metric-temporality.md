---
term: Temporalidad de métricas
title: ¿Qué es la temporalidad de una métrica?
description: La temporalidad dice si un contador envía un total acumulado o solo el cambio desde la última exportación. Cumulative y delta, comparadas con ejemplos.
answer: La temporalidad de una métrica (metric temporality) describe cómo un contador o un histograma informa de sus valores a lo largo del tiempo. La acumulada (cumulative) envía el total desde un inicio fijo, así que cada punto incluye todo lo anterior. La delta envía solo lo añadido desde la exportación anterior. Leer una como si fuera la otra produce tasas erróneas.
updated: 2026-12-21
related: metric-cardinality, otlp, percentile-latency
resources: /docs/ingestion/metrics, /tools/otel-collector-config
faq:
    - q: ¿Debo usar temporalidad acumulada o delta?
      a: Usa la que espere tu backend y, si acepta ambas, la acumulada. Es la predeterminada del exportador OTLP de OpenTelemetry, coincide con Prometheus y se recupera de una exportación perdida sin perder el total. Elige delta cuando el backend la exija o cuando mantener el estado de muchas series consuma demasiada memoria en la aplicación.
    - q: ¿Cómo cambio la temporalidad de las métricas en OpenTelemetry?
      a: Define la variable de entorno OTEL_EXPORTER_OTLP_METRICS_TEMPORALITY_PREFERENCE como cumulative, delta o lowmemory antes de que arranque la aplicación. El valor por defecto es cumulative. Con delta, los contadores que suben y bajan (up-down counters) siguen usando la acumulada, porque lo que suele interesar es su nivel actual. La mayoría de los SDK también permiten fijar la preferencia por código en el exportador.
    - q: ¿Tienen temporalidad los gauges?
      a: No. Un gauge informa de un valor actual, como una temperatura o la longitud de una cola, y no suma nada, así que no hay un total ni un cambio entre los que elegir. En OpenTelemetry, la temporalidad se aplica a las sumas, los histogramas y los histogramas exponenciales.
---

Supón que un servicio atiende 5 peticiones en el primer minuto, luego 3, luego ninguna y luego 7. Se reinicia y atiende 2 más. Las dos columnas siguientes describen exactamente eso:

| Minuto               | Peticiones atendidas | Valor acumulado | Valor delta |
| -------------------- | -------------------- | --------------- | ----------- |
| 1                    | 5                    | 5               | 5           |
| 2                    | 3                    | 8               | 3           |
| 3                    | 0                    | 8               | 0           |
| 4                    | 7                    | 15              | 7           |
| 5 (tras un reinicio) | 2                    | 2               | 2           |

Para obtener una tasa a partir de datos acumulados restas puntos vecinos: 15 − 8 = 7 peticiones en el minuto 4, unas 0,117 por segundo. Con datos delta la resta ya está hecha y divides entre el intervalo.

## Leerla mal

Si una herramienta trata la columna acumulada como deltas y la suma en los cuatro primeros minutos, informa de 5 + 8 + 8 + 15 = 36 peticiones en lugar de 15. En el sentido contrario, restar puntos delta vecinos da resultados absurdos, incluso tasas negativas. Un gráfico que sube sin parar, o uno con valores disparatadamente altos, suele ser una temporalidad mal interpretada.

## Reinicios

El minuto 5 muestra la parte difícil de los datos acumulados. El total cayó de 15 a 2, y una simple resta da −13. La lectura correcta es que el contador se reinició y desde entonces han llegado 2 peticiones.

OpenTelemetry lo hace explícito con dos timestamps en cada punto:

```json
{
    "name": "http.server.requests",
    "sum": {
        "aggregationTemporality": 2,
        "isMonotonic": true,
        "dataPoints": [
            {
                "startTimeUnixNano": "1797847200000000000",
                "timeUnixNano": "1797847440000000000",
                "asInt": "15"
            }
        ]
    }
}
```

`aggregationTemporality` es `1` para delta y `2` para acumulada. En una serie acumulada, la hora de inicio es la misma en todos los puntos hasta un reinicio. En una serie delta avanza, y cada punto empieza donde terminó el anterior.

## Comparación entre acumulada y delta

|                             | Acumulada (cumulative)                           | Delta                                   |
| --------------------------- | ------------------------------------------------ | --------------------------------------- |
| Cada punto contiene         | El total desde el inicio                         | El cambio desde la última exportación   |
| Se pierde una exportación   | El siguiente punto conserva el total completo    | El recuento de ese intervalo desaparece |
| Reinicio del proceso        | Hay que detectarlo como un reinicio del contador | Nada que detectar                       |
| Memoria en la aplicación    | Recuerda todas las series que ha visto           | Puede olvidar una serie tras exportarla |
| Sumar a lo largo del tiempo | Primero hay que restar                           | Se suman los puntos                     |
| Ejemplo conocido            | Prometheus                                       | StatsD                                  |

La segunda fila merece un ejemplo. Si se pierde la exportación del minuto 2, los datos acumulados dicen 5, luego 8, luego 15: el total sigue siendo 15 y solo falta el detalle dentro del hueco. Los datos delta dicen 5, 0, 7, que suman 12. Tres peticiones se han esfumado sin dejar rastro.

La fila de la memoria es el argumento a favor de delta. Una aplicación con muchas combinaciones de etiquetas tiene que recordarlas todas para informar de los totales, así que el coste depende de la [cardinalidad de las métricas](/glossary/metric-cardinality).

## Convertir una en otra

Pasar de acumulada a delta necesita el punto anterior de cada serie. Pasar de delta a acumulada necesita un total en curso, y todos los puntos de una serie deben llegar al mismo proceso y en orden. Eso lo complica detrás de un balanceador de carga con varios collectors. Elegir el ajuste correcto en el SDK es más sencillo que convertir después.

## Cómo lo resuelve Bilis

Bilis acepta ambas y guarda los puntos tal como llegan. Cuando dibuja un contador, convierte los datos acumulados en una tasa por serie, trata un valor menor o un cambio en la hora de inicio como un reinicio, y lee los datos delta directamente. Puedes dejar el SDK con su valor por defecto. La [guía de métricas](/docs/ingestion/metrics) muestra la configuración de cada lenguaje.

## Fuentes

- [Metrics data model](https://opentelemetry.io/docs/specs/otel/metrics/data-model/), especificación de OpenTelemetry (en inglés): temporalidad, reinicios y huecos, y conversión de delta a acumulada.
- [OTLP metrics exporter](https://opentelemetry.io/docs/specs/otel/metrics/sdk_exporters/otlp/), especificación de OpenTelemetry (en inglés): el valor por defecto y la variable de entorno.
- [metrics.proto](https://raw.githubusercontent.com/open-telemetry/opentelemetry-proto/main/opentelemetry/proto/metrics/v1/metrics.proto), repositorio opentelemetry-proto (en inglés): valores de los enums.
