---
term: Logging estructurado
title: ¿Qué es el logging estructurado (logs estructurados)?
description: El logging estructurado escribe cada evento como campos con nombre y no como una frase. Un mismo evento en texto, logfmt y JSON, y cómo nombrar los campos.
answer: El logging estructurado (structured logging) consiste en escribir cada evento de log como un conjunto de campos con nombre, normalmente en JSON, en lugar de una frase libre. Así un programa puede filtrar, agrupar y contar por cualquier campo sin parsear texto. El mensaje es corto y constante, y los valores que cambian van en sus propios campos.
updated: 2026-12-21
related: opentelemetry-logs, log-aggregation, metric-cardinality
resources: /tools/log-levels, /docs/reference/log-search, /docs/ingestion/shippers
faq:
    - q: ¿Es lo mismo logging estructurado que logs en JSON?
      a: No. JSON es la codificación más común de los logs estructurados, pero la idea son los campos con nombre y no la sintaxis. Los pares de clave y valor al estilo logfmt, los datos estructurados de syslog y los registros de log de OpenTelemetry también son estructurados. Un objeto JSON con una sola frase larga en un único campo de mensaje es JSON, pero apenas es estructurado.
    - q: ¿Qué campos debe tener cada línea de log?
      a: Un timestamp con zona horaria, un nivel de severidad, el nombre del servicio y un mensaje corto son el mínimo. Añade el trace ID y el span ID cuando se esté trazando una petición, y los identificadores por los que buscarías, como un ID de pedido o de trabajo. En los errores, incluye el tipo de excepción y el stack trace.
    - q: ¿El logging estructurado hace que los logs ocupen más?
      a: Sin comprimir, normalmente sí, porque los nombres de los campos se repiten en cada línea. Esa repetición también se comprime bien, sobre todo en almacenes que guardan cada campo en su propia columna. El riesgo mayor es añadir muchos campos que nadie usa, así que mide tu propio volumen antes y después en lugar de fiarte de una cifra general.
---

La diferencia se ve mejor con un mismo evento escrito de tres formas.

**Texto plano:**

```text
2026-12-21 10:00:02 ERROR Card declined for order 41902 after 3 attempts (2009ms)
```

**logfmt**, una línea de pares de clave y valor:

```text
ts=2026-12-21T10:00:02.140Z level=error msg="Card declined" order_id=41902 attempts=3 duration_ms=2009
```

**JSON**, un objeto por línea:

```json
{
    "timestamp": "2026-12-21T10:00:02.140Z",
    "level": "error",
    "message": "Card declined",
    "service": "checkout",
    "order_id": "41902",
    "attempts": 3,
    "duration_ms": 2009,
    "trace_id": "4bf92f3577b34da6a3ce929d0e0e4736",
    "span_id": "00f067aa0ba902b7"
}
```

Una persona puede leer las tres. Ahora haz una pregunta: _¿cuántos rechazos tardaron más de dos segundos?_ Con la primera línea escribes una expresión regular que se rompe en cuanto alguien cambia la redacción del mensaje. Con las otras dos, comparas un número.

## Qué cambia en la práctica

|                                    | Sin estructura                                                 | Estructurado                      |
| ---------------------------------- | -------------------------------------------------------------- | --------------------------------- |
| Encontrar un pedido                | Búsqueda de texto, que también encuentra 41902 en otros sitios | `order_id` igual a 41902          |
| Contar por causa                   | Una expresión regular por mensaje                              | Agrupar por un campo              |
| Cambiar la redacción de un mensaje | Puede romper búsquedas y alertas                               | Los campos no se ven afectados    |
| Stack trace de varias líneas       | A menudo partido en eventos separados                          | Un campo en un evento             |
| Leer en un terminal                | Cómodo                                                         | Necesita un formateador como `jq` |

La última fila es un coste real. Muchos equipos imprimen texto legible en desarrollo y JSON en producción, desde las mismas llamadas al logger.

## Mantén constante el mensaje

Este es el hábito que más diferencia marca. Compara dos llamadas:

```python
logger.error(f"Card declined for order {order_id}")              # a new message every time
logger.error("Card declined", extra={"order_id": order_id})      # one message, one field
```

La primera produce tantos mensajes distintos como pedidos hay. La segunda produce uno solo, así que contarlo, agruparlo o alertar sobre él no exige parsear nada.

## Cómo nombrar los campos

- **Elige un nombre por dato.** `user_id`, `userId` y `uid` en tres servicios son tres campos distintos.
- **Pon la unidad en el nombre** cuando el tipo no la muestre: `duration_ms`, no `duration`.
- **Mantén estables los tipos.** Si `status` es un número en un servicio y una cadena en otro, las comparaciones fallan en uno de los dos.
- **Toma nombres prestados cuando existan.** Las convenciones semánticas de OpenTelemetry definen muchos, como `http.route`. Para el contexto de traza en logs JSON, su especificación recomienda `trace_id` y `span_id` en el nivel superior.
- **Deja fuera los secretos.** Registrar un objeto de petición completo es la forma habitual en que las contraseñas y los tokens acaban en un almacén de logs.

Aquí los valores de alta cardinalidad son bienvenidos. Un ID de pedido debe estar en una línea de log aunque sería un error como etiqueta de una métrica, por las razones que se explican en [cardinalidad de métricas](/glossary/metric-cardinality).

## Una idea más antigua que OpenTelemetry

Syslog lo tiene desde 2009. La RFC 5424 define una parte `STRUCTURED-DATA`, para que un mensaje pueda llevar `[exampleSDID@32473 iut="3" eventID="1011"]` junto a su texto. Los [logs de OpenTelemetry](/glossary/opentelemetry-logs) son el modelo común actual, con atributos tipados y números de severidad.

## Cómo lo resuelve Bilis

Los campos enviados como atributos OTLP, o en `context` en el endpoint JSON sencillo, se guardan como atributos y se pueden filtrar con `@order_id:41902` o `@duration_ms:>2000`. Los valores de los atributos se guardan como texto y se comparan como números cuando usas `>` o `<`. El JSON enviado como cadena dentro del mensaje se conserva como texto y no se desempaqueta, así que asigna los campos antes de enviar. La [referencia de búsqueda](/docs/reference/log-search) enumera los operadores.

## Fuentes

- [RFC 8259](https://www.rfc-editor.org/rfc/rfc8259), IETF (en inglés): el formato de intercambio de datos JSON.
- [RFC 5424](https://www.rfc-editor.org/rfc/rfc5424), IETF (en inglés): el protocolo syslog y `STRUCTURED-DATA`.
- [Trace context in non-OTLP log formats](https://opentelemetry.io/docs/specs/otel/compatibility/logging_trace_context/), especificación de OpenTelemetry (en inglés): los nombres de campo `trace_id` y `span_id`.
- [logfmt](https://brandur.org/logfmt), brandur.org (en inglés): el formato de clave y valor y su origen en Heroku.
