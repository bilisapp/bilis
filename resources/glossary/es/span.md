---
term: Span
title: ¿Qué es un span en una traza?
description: Un span es una operación cronometrada dentro de una traza. Sus campos, los cinco tipos, el estado, los eventos y los enlaces, con un span OTLP real.
answer: Un span es el registro de una operación dentro de una traza, como una petición HTTP, una consulta a la base de datos o una llamada a una función. Tiene un nombre, una hora de inicio y otra de fin, su propio ID, el trace ID al que pertenece y, salvo que sea la raíz, el ID de su span padre.
updated: 2026-12-21
related: distributed-tracing, otlp, percentile-latency
resources: /tools/traceparent, /tools/timestamp-converter, /docs/ingestion/traces
faq:
    - q: ¿Qué diferencia hay entre un span y una traza?
      a: Un span es una operación y una traza es el conjunto de spans que comparten un trace ID. En OpenTelemetry la traza no tiene un registro propio. Existe porque sus spans llevan el mismo trace ID de 16 bytes, y su forma surge de que cada span nombra a su padre.
    - q: ¿Qué es un span raíz?
      a: Un span raíz (root span) es un span sin padre, así que marca dónde empezó la traza. Suele ser la petición entrante en el primer servicio instrumentado o el inicio de un trabajo en segundo plano. Su duración suele acercarse al tiempo total de la traza, aunque el trabajo asíncrono puede continuar después de que el span raíz haya terminado.
    - q: ¿Cuántos atributos debe tener un span?
      a: Añade los datos por los que filtrarías o agruparías al investigar, como la ruta, el código de estado, la categoría del cliente o el nombre de la cola. Los valores de alta cardinalidad, como los ID de pedido, van bien en los spans, a diferencia de las métricas. Evita secretos, datos personales y cuerpos de petición completos. Los SDK también pueden limitar el número de atributos y descartar los que sobran.
---

Si la [trazabilidad distribuida](/glossary/distributed-tracing) es el método, el span es el dato del que está hecha. Esta página trata del registro en sí: qué contiene y en qué campos se equivoca la gente.

## Un span tal como se envía

Esta es una consulta a la base de datos en la codificación JSON de [OTLP](/glossary/otlp):

```json
{
    "traceId": "4bf92f3577b34da6a3ce929d0e0e4736",
    "spanId": "00f067aa0ba902b7",
    "parentSpanId": "b9c7c989f97918e1",
    "name": "INSERT orders",
    "kind": 3,
    "startTimeUnixNano": "1797847200120000000",
    "endTimeUnixNano": "1797847200142000000",
    "attributes": [
        { "key": "db.system.name", "value": { "stringValue": "postgresql" } }
    ],
    "status": { "code": 0 }
}
```

Un span no guarda la duración. Se obtiene restando: aquí, 142 − 120 = 22 ms. El trace ID son 16 bytes, escritos como 32 caracteres hexadecimales, y el span ID son 8 bytes, escritos como 16. Ninguno de los dos puede ser todo ceros.

## Tipo de span

El tipo (span kind) dice qué lado de una llamada describe el span. Permite que un backend distinga el tiempo que esperó quien llama del tiempo que trabajó el servidor.

| Tipo     | Valor OTLP | Dirección | Estilo               | Ejemplo                                |
| -------- | ---------- | --------- | -------------------- | -------------------------------------- |
| Internal | 1          | Ninguna   | Dentro del proceso   | Renderizar una plantilla               |
| Server   | 2          | Entrante  | Petición y respuesta | Atender `POST /checkout`               |
| Client   | 3          | Saliente  | Petición y respuesta | Llamar a una base de datos o a una API |
| Producer | 4          | Saliente  | Diferido             | Publicar un trabajo                    |
| Consumer | 5          | Entrante  | Diferido             | Procesar ese trabajo                   |

Por eso una llamada HTTP entre dos servicios instrumentados produce dos spans: un span client en quien llama y un span server, su hijo, en quien recibe. Si el span client duró 120 ms y el span server 90 ms, los 30 ms restantes se gastaron fuera del código que atiende la petición en el servidor, por ejemplo en la red o en una cola.

## Estado

El estado tiene tres valores, y el valor por defecto es el que sueles querer.

- **Unset** es el valor por defecto y significa que no se registró ningún error.
- **Error** significa que la operación falló. Puede llevar una descripción breve.
- **Ok** es la afirmación explícita de un desarrollador de que la operación fue bien, y prevalece sobre un estado de error.

Un error común es poner `Ok` en todos los spans que no lanzaron una excepción. No aporta nada e impide que algo posterior marque el span como fallido.

## Atributos, eventos y enlaces

- Los **atributos** (attributes) son pares de clave y valor que describen toda la operación, como la ruta o el nombre de la tabla.
- Los **eventos** (events) son momentos concretos dentro del span. Las excepciones registradas son el ejemplo más conocido.
- Los **enlaces** (links) conectan un span con otros que no son su padre, a menudo en otras trazas. Un trabajo por lotes que procesa 50 mensajes tiene como máximo un padre, pero puede enlazar con los 50 emisores.

## Qué merece un span

Crea un span para el trabajo que puede ser lento o fallar por su cuenta: llamadas de red, consultas, trabajos y cálculos costosos. Un span alrededor de cada función hace que la traza sea más difícil de leer y más cara de guardar. La instrumentación automática suele cubrir las llamadas de red, así que solo quedan unas pocas operaciones de negocio por añadir a mano.

## Cómo lo resuelve Bilis

Bilis guarda una fila por span, con sus eventos y enlaces incluidos. Un span con un trace ID o un span ID no válido se rechaza y se cuenta en la respuesta, porque nunca se podría volver a encontrar. Un span sin padre se trata como la raíz y da a la traza su nombre en la lista. La [guía de trazas](/docs/ingestion/traces) incluye un comando `curl` que envía uno a mano.

## Fuentes

- [Tracing API](https://opentelemetry.io/docs/specs/otel/trace/api/), especificación de OpenTelemetry (en inglés): campos del span, tamaños de los ID, tipos de span, reglas de estado y enlaces.
- [Traces](https://opentelemetry.io/docs/concepts/signals/traces/), documentación de OpenTelemetry (en inglés): spans raíz, eventos y enlaces.
- [OTLP specification](https://opentelemetry.io/docs/specs/otlp/), OpenTelemetry (en inglés): codificación JSON de los ID y los enums.
- [trace.proto](https://github.com/open-telemetry/opentelemetry-proto/blob/main/opentelemetry/proto/trace/v1/trace.proto), repositorio opentelemetry-proto (en inglés): valores numéricos de los tipos de span.
