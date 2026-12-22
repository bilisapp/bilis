---
title: Apuntar Bilis a sí mismo destapó cuatro bugs en una tarde
description: Instrumentamos Bilis con OpenTelemetry para que guarde sus propias trazas, y salieron bugs que solo se ven cuando el backend de trazas también se traza.
date: 2026-08-31
author: Samuel Vrablik
updated: 2026-12-21
answer: Bilis es una aplicación Laravel que guarda trazas de OpenTelemetry y ahora se envía a sí misma sus propios spans. Eso destapó cuatro problemas en una tarde: una cabecera de autorización que el SDK de PHP nunca decodifica, exportaciones protobuf respondidas en JSON, workers bloqueados entre sí por exportaciones síncronas y una aplicación que aparecía como dos servicios.
faq:
  - q: ¿Cómo añado trazas de OpenTelemetry a Laravel sin una extensión PECL?
    a: Usa keepsuit/laravel-opentelemetry. Instrumenta mediante los eventos y el contenedor del propio Laravel, así que no necesita ext-opentelemetry, y reconoce Octane, Horizon y los workers de colas. El paquete oficial open-telemetry/opentelemetry-auto-laravel sí requiere la extensión.
  - q: ¿Por qué mi exportador OpenTelemetry de PHP recibe un 401 con una clave correcta?
    a: Probablemente por la codificación de la cabecera. OTEL_EXPORTER_OTLP_HEADERS debe ir codificada como URL, pero el SDK de PHP no decodificaba %20 cuando lo probamos, así que el servidor recibía Bearer%20 y lo rechazaba. Con Bilis, envía la clave como x-bilis-key, cuyo valor no contiene espacios.
  - q: ¿Cómo evito que un backend de trazas trace sus propias peticiones de ingesta?
    a: Excluye de la instrumentación del servidor HTTP la ruta en la que escribe el exportador. Si no, cada exportación crea spans, que se exportan y crean más spans. Bilis excluye api/v1/traces por ese motivo, y sus demás rutas de ingesta y el health check para evitar ruido.
---

> **Actualización, 21 de diciembre de 2026:** este artículo dice que las métricas
> quedan fuera del alcance de Bilis y que nunca estarán en él. Resultó no ser
> cierto: desde septiembre de 2026 Bilis también guarda
> [métricas OTLP](/docs/ingestion/metrics). Sigue sin exportarse a sí mismo sus
> propias métricas por defecto, lo que ahora es una elección y no una limitación.

Bilis guarda [trazas](/glossary/distributed-tracing). Bilis es una aplicación Laravel. Lo obvio es
hacer que se envíe a sí mismo sus propios spans, y hasta esta semana no lo hacía.

La configuración llevó unos veinte minutos. El resto de la tarde se fue en cuatro
problemas con los que una aplicación Laravel normal nunca se encontraría, porque
una aplicación Laravel normal no es también quien recibe los spans. Dos de ellos
resultaron ser bugs de Bilis que llevaban semanas publicados, y uno tumbó un rato
el sitio local.

## Qué biblioteca

Para Laravel hay dos opciones reales, y la pregunta que decide es si puedes
instalar una extensión PECL.

La oficial, `open-telemetry/opentelemetry-auto-laravel`, requiere
`ext-opentelemetry`. Eso está bien en una máquina que controlas y resulta incómodo en un
contenedor: mete un paso de compilación en el Dockerfile y convierte una
actualización de PHP en una reconstrucción. Es la misma objeción que
[dejó fuera de la ingesta una biblioteca de protobuf](/blog/no-protobuf-library).

`keepsuit/laravel-opentelemetry` no necesita extensión. Instrumenta mediante los
eventos y el contenedor del propio Laravel, cubre más terreno (Livewire, vistas,
comandos de consola, una API de spans manuales de verdad) y, lo que realmente lo
decide, detecta Octane, Horizon y los workers de colas, que es lo que determina
si los spans de un proceso de larga duración llegan a enviarse alguna vez. Bilis
se despliega con Octane/FrankenPHP. Es la elegida.

## Viene activado, y Bilis lo quiere desactivado

Lo primero que hizo el paquete después de `composer require` fue imprimir un stack
trace.

Y luego otro. Viene activado, con el exportador apuntando por defecto a
`localhost:4318` y el exportador de **métricas** en `otlp` por defecto. En el 4318
no escuchaba nada, así que el proveedor de métricas reintentaba tres veces en cada
petición y se apagaba haciendo ruido. Las métricas quedan explícitamente fuera del
alcance de Bilis; no tienen adónde ir y nunca lo tendrán.

Para una aplicación que la gente autoaloja, “activado por defecto y apuntando a un
collector que probablemente no tienes” es el planteamiento equivocado. Así que está
invertido:

```php
'disabled' => filter_var(
    env(Variables::OTEL_SDK_DISABLED, env(Variables::OTEL_EXPORTER_OTLP_ENDPOINT) === null),
    FILTER_VALIDATE_BOOLEAN
),
```

Sin endpoint no hay SDK. Es el mismo contrato que ya tenía el canal de logs
`bilis`: configurado o inerte, nunca a medias y quejándose. Tanto las métricas como
los logs OTLP usan por defecto el exportador `null`: los logs ya salen por el canal
de Monolog, y exportarlos dos veces guardaría cada línea con dos nombres de
servicio.

## El bucle que tienes que excluir

Este es el problema propio de instrumentar un backend de trazas.

El exportador envía los spans con un POST a `/api/v1/traces`. Ese POST es una
petición HTTP entrante como cualquier otra, así que la instrumentación del servidor
HTTP la traza. Eso produce spans. Esos spans se exportan con un POST a
`/api/v1/traces`.

No converge y no necesita tráfico para empezar: basta una petición como semilla.
Así que la ruta en la que escribe el exportador queda excluida de la
instrumentación que la trazaría:

```php
'excluded_paths' => [
    'api/v1/traces',   // recursion
    'api/v1/logs',     // volume
    'api/v1/ingest',
    '*/envelope',
    '*/store',
    'up',              // the healthcheck, forever, whether anyone is using this or not
],
```

Solo la primera línea evita un fallo. El resto está porque las
rutas de ingesta son el camino más transitado del producto y ahogarían la lista de
trazas en copias de sí mismas.

Conviene saberlo: excluir la ruta es suficiente, pero solo porque las demás
instrumentaciones comprueban `Tracer::traceStarted()` antes de registrar. La
instrumentación de consultas y de caché se engancha a una traza existente en lugar
de iniciar una. Si iniciaran sus propios spans raíz, excluir la ruta HTTP no habría
bastado, porque autenticar la API key de esa petición ejecuta una consulta.

## Bug uno: la cabecera codificada como URL, salvo cuando no lo está

Configurado, apuntando a la instancia local, y cada exportación volvía con un `401`.

`OTEL_EXPORTER_OTLP_HEADERS` está especificada como codificada en formato URL, y por
eso toda la documentación del planeta escribe el token bearer como
`Authorization=Bearer%20token`. El Collector lo decodifica. El SDK de Go lo
decodifica. El `MapParser` del SDK de PHP separa por `,` y `=`, recorta espacios y
devuelve el resultado, sin un `urldecode` en ninguna parte. Así que envía la cadena
literal `Bearer%20bilis_...`, que no es un token bearer, y el fallo se presenta como
una clave incorrecta.

La propia documentación de Bilis decía que se escribiera así.

La solución no es documentar la excepción. Es dejar de necesitar un carácter
codificado: Bilis acepta la clave en `X-Bilis-Key` además de en `Authorization`, y
ese valor no contiene espacios.

```bash
OTEL_EXPORTER_OTLP_HEADERS=x-bilis-key=bilis_your_key_here
```

Correcto en todos los SDK, decodifiquen o no, con comillas o sin ellas.

## Bug dos: responder a protobuf con JSON

Ya con autorización, cada exportación registraba ahora `Error occurred during parsing:
Unexpected wire type.`

Los spans estaban en ClickHouse. La inserción era correcta. Lo que estaba mal era la
_respuesta_: OTLP/HTTP es simétrico, y a una exportación protobuf hay que responderle
con un `ExportTraceServiceResponse` en protobuf. Bilis respondía en JSON a todas las
exportaciones, llegara lo que llegara. Los clientes interpretaban `{}` como un mensaje
protobuf e informaban de un error de formato después de cada lote enviado con éxito.

Llevaba semanas publicado y nada lo detectó, porque es invisible desde el lado del
servidor. Bilis guardaba los datos, devolvía 200 y no registraba nada. La queja solo
existe en el log del cliente, así que solo la encuentras si tú también eres el
cliente.

Arreglarlo requería un codificador, que suena peor de lo que es. El esquema de la
respuesta tiene solo dos campos y los _números_ de campo son los mismos para las
dos señales:

```
ExportTraceServiceResponse { partial_success = 1 }
ExportTracePartialSuccess  { rejected_spans = 1 (int64), error_message = 2 (string) }
```

Cien líneas escritas a mano, a juego con el decodificador que ya existía. El detalle
que merece la pena recordar: un éxito completo son **cero bytes**. Proto3 omite los
campos que tienen su valor por defecto, así que una respuesta sin éxito parcial es el
mensaje vacío. Esa es la forma en el protocolo, no un atajo: es lo que envía el
Collector.

## Bug tres, más o menos: el 502 que causé yo

Entonces el sitio local empezó a devolver 502, y el log de nginx se llenó de
conexiones rechazadas al socket de PHP.

No se había caído nada. El grupo de workers estaba en un interbloqueo, y la razón
merece decirse claramente, porque le afecta a cualquiera que exporte telemetría desde
PHP a algo que está en el mismo host:

> La exportación se ejecuta de forma síncrona al final de una petición y hace un POST
> a un endpoint que atiende el mismo grupo de workers. Así que una petición no puede
> liberar su worker hasta que un _segundo_ worker haya respondido a la exportación.
> Cada petición trazada ocupa dos.

Añade una lista de trazas que consulta cada cinco segundos, un grupo FPM pequeño y
una exportación lenta, y los workers se pasan el tiempo esperándose unos a otros. Los
valores por defecto del paquete (10 segundos de timeout y 3 reintentos) hacen que un
solo destino que falla pueda retener un worker treinta segundos. El síntoma es un 502
en una aplicación que no tiene ningún bug.

Los valores por defecto son ahora tres segundos y un reintento. Es el mismo criterio
que `BilisHandler` ya aplica a los logs, donde el timeout es de dos segundos y un lote
que no se puede entregar se descarta en lugar de quedarse en cola detrás de la
petición. La telemetría nunca vale la latencia de un usuario. Si puedes poner un
Collector delante, hazlo: así el salto que tiene que ser rápido es local.

## Bug cuatro: una aplicación, dos servicios

Todo funcionaba. El visor mostraba dos servicios: `Bilis` con los logs y `bilis` con
los spans, filtrados por separado y sin nada que los uniera.

El canal de logs recurría a `APP_NAME`; el SDK usaba `OTEL_SERVICE_NAME`. Una línea en
`config/logging.php` (`'service' => env('OTEL_SERVICE_NAME')`) y las dos señales
nombran lo mismo, con la alternativa del nombre de la aplicación intacta para una
instalación que envía logs y no trazas.

## La parte que ya estaba bien

Enlazar una línea de log con su span no necesitó nada nuevo, porque el componente de
envío ya estaba hecho para eso: `BilisHandler` saca `trace_id` y `span_id` del `extra`
de Monolog y los lleva a los campos de nivel superior que lee el endpoint de ingesta.

El paquete puede inyectar un trace ID en el contexto del log, pero comparte solo el
trace ID, y lo hace con `Log::shareContext()`, que es global y sobrevive al span. La
documentación de Bilis ya describía la versión mejor: un procesador de Monolog que
estampa los dos ID a partir del span activo cuando se escribió la línea, protegido con
`isValid()` para que las líneas escritas fuera de un span no reciban nada, en lugar de
un ID todo ceros que las uniría a todas las demás líneas en la misma situación.

Esa clase solo existía en la documentación. Ahora es `App\Logging\AddTraceContext`,
conectada al canal `bilis`, y la documentación y la aplicación comparten una sola
implementación.

## Una trampa más

`ConsoleInstrumentation` viene activada por defecto y su lista `commands` está vacía.
La lista es una **lista de permitidos**. Activada con una lista vacía no traza nada, lo
que tiene exactamente el mismo aspecto que una instrumentación rota. Bilis nombra los
comandos en los que una regresión se manifiesta como una programación que deja de dar
abasto en silencio y no como un error: `autofix:scan`, `autofix:verify` y los dos
comandos de ClickHouse.

## Para qué sirvió de verdad

Elegir la biblioteca llevó diez minutos y nunca estuvo realmente en duda. Todo lo que
vino después salió del mismo sitio: Bilis llevaba tiempo recibiendo la telemetría
correctamente y respondiendo a ella mal, y ninguna cantidad de pruebas del lado
receptor lo habría mostrado, porque el lado receptor estaba bien.

Dos bugs en el camino de la respuesta, un valor por defecto peligroso y un error de
documentación que le habría costado a cada usuario de PHP una hora con un `401`: todo
lo encontramos por ser el primer usuario de la herramienta.
