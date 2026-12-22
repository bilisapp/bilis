---
title: La ingesta nunca culpa al cliente
description: Por qué los endpoints de ingesta de Bilis aceptan lo que pueden y cuentan el resto en lugar de rechazar tu lote, y qué nos cuesta hacerlo así.
date: 2026-08-29
author: Samuel Vrablik
updated: 2026-12-21
answer: Bilis nunca responde con un 400 a un envío de logs mal formado. Guarda los registros que puede leer, omite el resto y devuelve los recuentos, porque los clientes OTLP descartan el lote con la mayoría de los códigos 4xx. Un fallo de almacenamiento responde 503 con Retry-After, y el cliente conserva el lote y lo reenvía. Éxito significa que las filas se escribieron.
faq:
  - q: ¿Por qué un endpoint de ingesta de logs no debería devolver 400?
    a: Porque la especificación OTLP dice que un 400 no se debe reintentar, así que el cliente descarta el lote entero, incluidos los registros que estaban bien. El proceso que produjo el campo incorrecto normalmente ya ha terminado. Guardar los registros buenos e informar de cuántos se omitieron pierde mucho menos.
  - q: ¿Qué códigos de estado HTTP reintenta un cliente OTLP?
    a: La especificación OTLP/HTTP indica que 408, 429, 502, 503 y 504 admiten reintento. Los demás códigos 4xx y 5xx no se deben reintentar. Por eso Bilis comunica un fallo de almacenamiento como un 503 con una cabecera Retry-After y no como un 500 o un error del cliente.
  - q: ¿Un 202 de Bilis significa que los logs están guardados?
    a: Sí, por defecto. La petición espera a que ClickHouse escriba el lote, y una escritura fallida responde 503. No significa replicado ni con copia de seguridad: Bilis funciona en un solo nodo. Quien autoaloja y desactiva las inserciones duraderas recibe la confirmación del búfer.
---

Un pipeline de logs tiene una sola tarea en el borde: no perder la línea. Todo lo
demás (el esquema, la búsqueda, la retención) ocurre cuando los bytes ya están a
salvo en algún sitio. Así que la primera regla que escribimos para Bilis fue que la
ingesta nunca devuelve `400`.

## Qué significa eso en la práctica

Envía un lote de mil registros en el que tres están mal formados y Bilis se queda con
los novecientos noventa y siete. La respuesta es `202 Accepted` con los recuentos:

```json
{
    "accepted": 997,
    "skipped": 3
}
```

Ese es el endpoint JSON sencillo. Los endpoints [OTLP](/glossary/otlp) responden
`200` y llevan el mismo recuento en `partialSuccess`.

No es un error. No es un fallo parcial que tu agente de envío tenga que interpretar.
Es un número que puedes poner en un gráfico.

El contrato completo, por condición:

| Condición                                  | `/api/v1/ingest`                       | Endpoints OTLP             |
| ------------------------------------------ | -------------------------------------- | -------------------------- |
| Todos los registros guardados              | `202` con recuentos                    | `200`                      |
| Algunos registros mal formados             | `202`, y esos se cuentan como omitidos | `200` con `partialSuccess` |
| El cuerpo no se puede leer en absoluto     | `202`, uno omitido                     | `200` con `partialSuccess` |
| API key ausente o desconocida              | `401`                                  | `401`                      |
| Compresión distinta de gzip o deflate      | `415`                                  | `415`                      |
| Protobuf en una instancia que lo desactivó | —                                      | `415`                      |
| Demasiadas peticiones                      | `429` con `Retry-After`                | `429` con `Retry-After`    |
| ClickHouse no puede aceptar la escritura   | `503` con `Retry-After`                | `503` con `Retry-After`    |

Las filas `4xx` se refieren a la petición, nunca a un registro que va dentro.

## ¿Por qué no rechazarlo sin más?

Porque quien envía casi nunca está en condiciones de arreglarlo. Cuando un registro de
log llega a un endpoint de ingesta, normalmente ya ha pasado por un SDK, un collector,
una cola y un reintento, y el proceso que produjo el campo incorrecto terminó hace
tiempo. Rechazar el lote no repara el registro. Solo traslada un incendio de nuestro
lado del cable al tuyo, justo en el momento en que ya estás mirando un incendio, que es
la razón por la que estás leyendo logs.

## Qué cuesta

> **Actualización, 21 de diciembre de 2026:** el párrafo siguiente describe cómo
> funcionaba Bilis cuando se publicó este artículo. Desde noviembre de 2026 las
> inserciones usan `wait_for_async_insert=1` por defecto, así que un éxito significa
> que las filas se escribieron, y una escritura fallida es un `503` que puedes
> reintentar. El comportamiento anterior está disponible con
> `CLICKHOUSE_DURABLE_INSERTS=false`. Escrito sigue sin significar replicado ni con
> copia de seguridad. Consulta
> [Límites y comportamiento](/docs/reference/limits-and-behavior).

Seamos honestos sobre lo que significa “éxito”. Un `202` de Bilis significa _en cola_, no
_duradero_: las escrituras van a ClickHouse con `async_insert=1` y
`wait_for_async_insert=0`, así que las filas se aceptan en un búfer y no quedan
confirmadas en disco. Preferimos decirlo claramente a dejar que un `200` insinúe una
garantía que no estamos dando.

Lo único que sí falla haciendo ruido somos nosotros. Si no se puede llegar a ClickHouse,
el endpoint responde `503` con una cabecera `Retry-After`, porque esa es una condición
ante la que tu agente de envío sí puede hacer algo: conservar el lote y volver a
intentarlo.
