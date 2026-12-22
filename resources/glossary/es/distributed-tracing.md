---
term: Trazabilidad distribuida
title: ¿Qué es la trazabilidad distribuida (distributed tracing)?
description: La trazabilidad distribuida sigue una petición por todos los servicios que toca. Cómo funcionan la propagación del contexto y el muestreo, con un ejemplo.
answer: La trazabilidad distribuida (distributed tracing) es un método para seguir una sola petición mientras pasa por varios servicios. Cada servicio registra operaciones cronometradas y pasa un trace ID compartido al siguiente. Un backend de trazas une esos registros en una línea de tiempo que muestra qué servicio fue lento, cuál falló y cuál fue la causa.
updated: 2026-12-21
related: span, opentelemetry-logs, percentile-latency
resources: /tools/traceparent, /docs/ingestion/traces
faq:
    - q: ¿Qué diferencia hay entre la trazabilidad distribuida y los logs?
      a: Los logs registran eventos individuales, cada uno escrito por su cuenta. La trazabilidad distribuida registra operaciones con un inicio, un fin y un padre, todas ligadas a una petición por un trace ID. Las trazas muestran la estructura y los tiempos de una petición, mientras que los logs explican qué pasó en un momento dado. Poner el trace ID en cada línea de log los conecta.
    - q: ¿Necesito microservicios para aprovechar la trazabilidad distribuida?
      a: No. Una sola aplicación que llama a una base de datos, una caché y una API externa ya tiene suficientes piezas en movimiento. Una traza muestra qué parte de una petición lenta se llevó cada llamada y deja a la vista patrones como una consulta repetida en un bucle. Cada servicio adicional hace que las trazas sean más útiles.
    - q: ¿Por qué faltan servicios en algunas de mis trazas?
      a: La causa habitual es una propagación del contexto rota. Si un servicio, un proxy o una cola no reenvía la cabecera traceparent, el siguiente servicio inicia una traza nueva. Otras causas son un servicio sin instrumentar, servicios que toman decisiones de muestreo distintas y un exportador que falla antes de que termine el proceso.
---

Un stack trace muestra cómo llegó un proceso a un error. La trazabilidad distribuida hace lo mismo con una petición que cruza procesos, máquinas y colas, donde ningún proceso tiene la historia completa.

La unidad que registra es el [span](/glossary/span), una operación cronometrada. Esa página explica qué contiene un span. Esta explica cómo varios servicios separados acaban describiendo la misma petición y qué puedes leer en el resultado.

## Cómo leer una traza

Esta es una petición de checkout que tardó 840 ms, dibujada en cascada (waterfall):

```text
gateway    POST /checkout          |████████████████████████████| 840 ms
checkout     create order           |███████████████████████████| 810 ms
postgres       INSERT orders        |█|                            22 ms
payments       charge card            |████████████████████████|  730 ms
bank API         POST /authorize      |███████████████████████|   702 ms
```

Quien llama esperó 840 ms, y 702 ms de ellos, cerca del 84 %, se fueron en esperar a la API del banco. Ningún trabajo sobre la consulta a la base de datos habría ayudado: eliminarla por completo ahorra 22 ms. La latencia media por servicio no te lo habría dicho, porque todos los servicios por encima de la llamada al banco también parecen lentos.

## Cómo comparten los servicios una traza

La conexión se hace mediante la **propagación del contexto** (context propagation). Cuando el gateway llama a checkout, envía con la petición su trace ID y su propio span ID. Checkout reutiliza el trace ID y registra el span del gateway como padre del suyo.

En HTTP, el medio estándar es la cabecera `traceparent` del W3C. El [decodificador de traceparent](/tools/traceparent) la explica campo por campo. Los mismos valores tienen que viajar por las colas de mensajes y los trabajos en segundo plano, normalmente como metadatos del mensaje. Cualquier cosa que los pierda parte la traza en dos.

## Muestreo

Registrar todas las peticiones puede costar más de lo que vale, así que muchos sistemas conservan solo una parte. El artículo de Google sobre Dapper cuenta que conservar una traza de cada 1024 seguía dando datos suficientes en los servicios de mucho volumen, y que los servicios con poco tráfico podían perderse eventos importantes con esa tasa.

|                                       | Head sampling (al inicio)                       | Tail sampling (al final)                                     |
| ------------------------------------- | ----------------------------------------------- | ------------------------------------------------------------ |
| Cuándo decide                         | Lo antes posible, normalmente en el primer span | Cuando han llegado la mayoría de los spans o todos           |
| Puede conservar todos los errores     | No, el resultado aún no se conoce               | Sí                                                           |
| Puede conservar las peticiones lentas | No                                              | Sí                                                           |
| Estado necesario                      | Ninguno                                         | Tiene que retener los spans hasta decidir                    |
| Buena opción para                     | Un coste simple y predecible                    | Tasas de error bajas que no puedes permitirte pasar por alto |

Con head sampling, la decisión también viaja en la cabecera, de modo que los servicios posteriores conservan o descartan las mismas trazas. Si cada servicio decidiera por separado, la mayoría de las trazas conservadas estarían incompletas.

## Qué no hace la trazabilidad

Una traza explica una petición. No te dice a cuántos usuarios afectó, que es una pregunta para métricas como la [latencia por percentiles](/glossary/percentile-latency). Además, solo contiene lo que se instrumentó: el tiempo gastado en código sin instrumentar aparece como un hueco dentro del padre.

## Cómo lo resuelve Bilis

Bilis dibuja cada traza en cascada y enlaza en ambos sentidos un span con las líneas de log que llevan su trace ID. No hace muestreo en el servidor, así que cualquier muestreo ocurre en tu SDK o en el Collector. Por defecto, los spans se conservan 30 días y un resumen de una fila por traza, 90. La configuración de cada lenguaje está en la [guía de trazas](/docs/ingestion/traces).

## Fuentes

- [Trace Context](https://www.w3.org/TR/trace-context/), recomendación del W3C (en inglés): la cabecera `traceparent` y la definición de traza distribuida.
- [Context propagation](https://opentelemetry.io/docs/concepts/context-propagation/) y [Sampling](https://opentelemetry.io/docs/concepts/sampling/), documentación de OpenTelemetry (en inglés).
- [Dapper, a Large-Scale Distributed Systems Tracing Infrastructure](https://research.google.com/archive/papers/dapper-2010-1.pdf), Google, 2010 (en inglés).
