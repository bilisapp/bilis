---
term: OTLP
title: ¿Qué es OTLP (OpenTelemetry Protocol)?
description: OTLP es el protocolo de OpenTelemetry que transporta logs, trazas y métricas. Puertos, rutas, codificaciones y reglas de reintento, con una petición real.
answer: OTLP, el protocolo de OpenTelemetry (OpenTelemetry Protocol), es la forma estándar de enviar logs, trazas y métricas desde una aplicación o un collector a un backend. Define el esquema de los mensajes en Protocol Buffers, dos transportes (gRPC y HTTP) y las reglas para confirmar, rechazar en parte y reintentar un lote de telemetría.
updated: 2026-12-21
related: opentelemetry-logs, span, metric-temporality
resources: /tools/otel-collector-config, /docs/ingestion/endpoints, /docs/ingestion/traces
faq:
    - q: ¿Qué diferencia hay entre los puertos 4317 y 4318 de OTLP?
      a: El puerto 4317 es el predeterminado para OTLP sobre gRPC y el 4318, para OTLP sobre HTTP. El esquema de los datos es el mismo en ambos. Un cliente que habla gRPC con el 4318, o HTTP con el 4317, no consigue conectarse bien salvo que el servidor acepte los dos transportes en un mismo puerto, algo que la especificación permite pero no exige.
    - q: ¿Es OTLP lo mismo que OpenTelemetry?
      a: No. OpenTelemetry es el proyecto completo, con las API, los SDK, las convenciones semánticas y el Collector. OTLP es solo el protocolo que esas partes usan para mover la telemetría. Un programa puede enviar OTLP sin usar un SDK de OpenTelemetry, y un SDK de OpenTelemetry puede exportar en formatos distintos de OTLP.
    - q: ¿Puedo enviar OTLP con curl?
      a: Sí, por HTTP con la codificación JSON. Envía una petición POST a la ruta de la señal, como /v1/logs, con la cabecera Content-Type en application/json y una petición de exportación como cuerpo. Los trace ID y span ID deben ser cadenas hexadecimales, y los enteros de 64 bits, como los timestamps, se escriben como cadenas decimales.
---

OTLP responde a una pregunta: ¿cómo llega la telemetría de aquí hasta allí? No dice qué _significa_ un registro de log o un span. Eso es tarea de los modelos de datos, como el que se describe en [logs de OpenTelemetry](/glossary/opentelemetry-logs). OTLP es el sobre y las reglas de entrega.

## Cómo funciona una exportación

El protocolo tiene una sola operación, `Export`. Un cliente envía un lote de una señal y el servidor le responde. Los clientes pueden ser SDK dentro de una aplicación o un OpenTelemetry Collector que reenvía los datos.

Cada lote se agrupa dos veces, para que los datos comunes se envíen una sola vez: primero por **recurso** (resource, qué servicio o host lo produjo) y después por **ámbito** (scope, qué biblioteca lo registró). Esta es una exportación de logs completa y válida:

```http
POST /v1/logs HTTP/1.1
Host: collector.example.com:4318
Content-Type: application/json

{
  "resourceLogs": [{
    "resource": {"attributes": [
      {"key": "service.name", "value": {"stringValue": "checkout"}}
    ]},
    "scopeLogs": [{
      "scope": {"name": "checkout.payments"},
      "logRecords": [{
        "timeUnixNano": "1797847200123456789",
        "severityNumber": 17,
        "severityText": "ERROR",
        "body": {"stringValue": "Card declined for order 41902"}
      }]
    }]
  }]
}
```

El timestamp está en nanosegundos y va entre comillas porque en esta codificación los enteros de 64 bits son cadenas. Puedes comprobar uno con el [conversor de timestamps](/tools/timestamp-converter).

## gRPC o HTTP

Los dos transportes llevan el mismo esquema Protobuf. Se diferencian en lo que tu red tiene que admitir.

|                       | OTLP/gRPC            | OTLP/HTTP                                     |
| --------------------- | -------------------- | --------------------------------------------- |
| Puerto predeterminado | 4317                 | 4318                                          |
| Codificación          | Protobuf binario     | Protobuf binario o JSON                       |
| Tipo de contenido     | El propio de gRPC    | `application/x-protobuf` o `application/json` |
| Se dirige por         | Servicio gRPC        | Ruta: `/v1/logs`, `/v1/traces`, `/v1/metrics` |
| Versión de HTTP       | HTTP/2               | HTTP/1.1 o HTTP/2                             |
| “Inténtalo más tarde” | Estado `UNAVAILABLE` | Estado 408, 429, 502, 503 o 504               |

HTTP suele ser la opción más fácil detrás de un proxy inverso o un balanceador de carga corriente, y se puede probar con `curl`. gRPC encaja en enlaces internos entre servicios que ya lo usan.

## Qué le dice el código de estado al cliente

Los códigos de respuesta deciden si los datos sobreviven, así que aquí importan más que en la mayoría de las API:

- **200** significa que el lote se aceptó. Si se rechazaron algunos registros, el cuerpo lleva `partialSuccess` con un recuento, y el cliente no debe reenviar.
- **408, 429, 502, 503 y 504** admiten reintento. El cliente debería respetar `Retry-After`, o esperar de forma exponencial cuando falta esa cabecera.
- **Cualquier otro 4xx o 5xx** es permanente. El cliente no debe reintentar, así que el lote se descarta.

La última regla causa pérdidas de datos silenciosas: un servidor que responde 400 porque un registro está mal formado le ha dicho al cliente que tire también los buenos. Un `500` tampoco está en la lista de los que se reintentan.

## Dos detalles de codificación que rompen clientes

El JSON de OTLP es la conversión estándar de Protobuf a JSON, con excepciones. `traceId` y `spanId` van en hexadecimal, no en base64. Los valores de los enums son enteros, así que un span de servidor tiene `"kind": 2` y no `"kind": "SPAN_KIND_SERVER"`. Un conversor genérico de Protobuf a JSON, con sus valores por defecto, falla en los dos.

## Cómo lo resuelve Bilis

Bilis acepta OTLP solo por HTTP, en JSON o en Protobuf binario. No hay un endpoint gRPC, así que un cliente gRPC necesita un Collector en medio. Las rutas cuelgan de `/api`, por ejemplo `/api/v1/logs`. Los registros mal formados se omiten y se cuentan en `partialSuccess`, y un fallo de almacenamiento responde 503 con `Retry-After`. La [referencia de endpoints](/docs/ingestion/endpoints) tiene los detalles, y el [generador de configuración del Collector](/tools/otel-collector-config) escribe el bloque del exportador.

## Fuentes

- [OTLP specification](https://opentelemetry.io/docs/specs/otlp/), OpenTelemetry (en inglés): transportes, puertos, rutas, codificación JSON, éxito parcial y códigos que admiten reintento.
- [OTLP JSON log example](https://raw.githubusercontent.com/open-telemetry/opentelemetry-proto/main/examples/logs.json), repositorio opentelemetry-proto (en inglés).
