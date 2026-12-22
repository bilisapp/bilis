---
term: Logs de OpenTelemetry
title: ¿Qué son los logs de OpenTelemetry?
description: Los logs de OpenTelemetry son registros con un modelo de datos común. Sus campos, cómo encajan los loggers que ya usas y qué cambia frente a una línea de log.
answer: Los logs de OpenTelemetry (OpenTelemetry logs) son registros que siguen su modelo de datos de logs, un conjunto fijo de campos con timestamp, número de severidad, cuerpo, atributos, recurso y contexto de traza. Las bibliotecas de logging actuales siguen funcionando. Un puente o un collector traduce lo que escriben al modelo, y los logs de todos los servicios comparten una misma forma.
updated: 2026-12-21
related: structured-logging, otlp, distributed-tracing
resources: /tools/log-levels, /docs/ingestion/severity, /docs/ingestion/shippers
faq:
    - q: ¿Tengo que cambiar mi biblioteca de logging para usar los logs de OpenTelemetry?
      a: No. OpenTelemetry se diseñó para funcionar con las bibliotecas de logging existentes. Añades un appender de logs, también llamado puente (bridge), que convierte cada llamada a tu logger actual en un registro de log de OpenTelemetry, o sigues escribiendo archivos y dejas que el OpenTelemetry Collector los lea, los parsee y los traduzca.
    - q: ¿Qué diferencia hay entre Timestamp y ObservedTimestamp?
      a: Timestamp es cuándo ocurrió el evento, medido por el reloj del origen, y es opcional. ObservedTimestamp es cuándo vio el evento por primera vez el sistema de recogida. En un log leído de un archivo con una hora de retraso, los dos difieren en una hora. Un software que admita solo uno debería usar Timestamp y, si falta, recurrir a ObservedTimestamp.
    - q: ¿Cómo se enlazan los logs de OpenTelemetry con las trazas?
      a: Cada registro de log tiene los campos opcionales TraceId, SpanId y TraceFlags. Cuando se escribe una línea mientras hay un span activo, el SDK o el puente de logging pueden rellenarlos. Así un backend puede mostrar todas las líneas de log de una petición o saltar de una línea de error a la traza a la que pertenece.
---

OpenTelemetry siguió con los logs un camino distinto que con las trazas y las métricas. Para estas diseñó API nuevas. Con los logs aceptó que todos los lenguajes tienen ya loggers que la gente usa, y estandarizó el **registro** en lugar del logger.

Esta página trata de ese registro. Cómo viajan los registros por la red es otro tema, que se explica en [OTLP](/glossary/otlp).

## Los campos de un registro de log

| Campo                             | Qué contiene                                 | Ejemplo                        |
| --------------------------------- | -------------------------------------------- | ------------------------------ |
| `Timestamp`                       | Cuándo ocurrió el evento, en el origen       | `2026-12-21T10:00:00.123Z`     |
| `ObservedTimestamp`               | Cuándo lo vio el sistema de recogida         | `2026-12-21T10:00:02.480Z`     |
| `SeverityNumber`                  | La severidad como número, del 1 al 24        | `17`                           |
| `SeverityText`                    | El nivel tal como lo escribió el origen      | `ERROR`                        |
| `Body`                            | El mensaje, como texto o datos estructurados | `Card declined`                |
| `Attributes`                      | Datos sobre este evento concreto             | `order.id = 41902`             |
| `Resource`                        | Qué lo produjo, igual en todos los registros | `service.name = checkout`      |
| `InstrumentationScope`            | El logger o la biblioteca que lo emitió      | `checkout.payments`            |
| `TraceId`, `SpanId`, `TraceFlags` | La petición dentro de la que ocurrió         | `4bf92f35…`, `00f067aa…`, `01` |
| `EventName`                       | La clase de evento, si la tiene              | `payment.declined`             |

Dos distinciones hacen la mayor parte del trabajo. **Recurso y atributos** distinguen entre quién habla y qué ocurrió: el nombre del host va en el recurso; el número de pedido, en los atributos. **Número y texto de severidad** distinguen entre comparar y mostrar. El `CRITICAL` de Python y el `FATAL` de Log4j son palabras distintas, y un número permite que un solo filtro los trate de forma coherente. La [tabla de niveles de log](/tools/log-levels) recoge las equivalencias.

## De una llamada al logger a un registro

Toma una llamada corriente de Python:

```python
logger.error("Card declined", extra={"order.id": "41902"})
```

Con un manejador de logging de OpenTelemetry instalado y un span activo, la misma llamada produce un registro como este, mostrado en la forma JSON que se usa para exportar:

```json
{
    "timeUnixNano": "1797847200123000000",
    "observedTimeUnixNano": "1797847200123000000",
    "severityNumber": 17,
    "severityText": "ERROR",
    "body": { "stringValue": "Card declined" },
    "attributes": [{ "key": "order.id", "value": { "stringValue": "41902" } }],
    "traceId": "4bf92f3577b34da6a3ce929d0e0e4736",
    "spanId": "00f067aa0ba902b7",
    "flags": 1
}
```

Nadie pasó el trace ID. Salió del contexto activo, y es la principal ventaja práctica frente a una línea de log normal: el registro ya sabe a qué petición pertenece.

## Tres formas de llegar ahí

1. **Tender un puente desde el logger.** Un appender de logs dentro de la aplicación emite los registros directamente. Sin archivos, sin parsear y con el contexto de traza incluido.
2. **Leer archivos o stdout.** El receptor filelog del Collector los sigue y los parsea. La aplicación apenas cambia, pero el parseo depende de que el formato esté bien definido.
3. **Llamar a la Logs API.** Útil para emitir eventos con nombre cuando la biblioteca de logging no puede llevar datos estructurados.

La primera da los mejores registros. La segunda es la opción realista para el software que no controlas, como una base de datos o un proxy.

## Cómo lo resuelve Bilis

Bilis guarda los logs en una tabla cuyas columnas siguen el exportador de ClickHouse del OpenTelemetry Collector: número y texto de severidad, cuerpo, atributos, recurso, ámbito y contexto de traza. Conserva una sola hora por registro: usa primero `Timestamp`, y `ObservedTimestamp` solo cuando falta el primero. Los logs que no vienen de OpenTelemetry se llevan a las mismas columnas, como se describe en [severidad](/docs/ingestion/severity) y [envío de logs](/docs/ingestion/shippers).

## Fuentes

- [Logs data model](https://opentelemetry.io/docs/specs/otel/logs/data-model/), especificación de OpenTelemetry (en inglés): campos, rangos de severidad y alternativa cuando falta el timestamp.
- [OpenTelemetry logging](https://opentelemetry.io/docs/specs/otel/logs/), especificación de OpenTelemetry (en inglés): enfoque de diseño, puentes y recogida de archivos.
- [Logs API](https://opentelemetry.io/docs/specs/otel/logs/api/), especificación de OpenTelemetry (en inglés).
