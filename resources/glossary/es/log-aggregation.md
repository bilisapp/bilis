---
term: Agregación de logs
title: ¿Qué es la agregación de logs?
description: La agregación de logs reúne los registros de todos los servidores y servicios en un sitio donde buscar. Sus etapas, un ejemplo y lo que cuesta no tenerla.
answer: La agregación de logs (log aggregation) consiste en reunir los registros de todos los servidores, contenedores y servicios en un almacén central, donde comparten formato y se pueden buscar juntos. Suele tener cuatro etapas, que son recoger, transportar, normalizar y almacenar. Evita tener que entrar en cada máquina a leer sus archivos.
updated: 2026-12-21
related: structured-logging, log-retention, opentelemetry-logs
resources: /tools/otel-collector-config, /tools/log-cost-calculator, /docs/ingestion/server-agent, /docs/ingestion/shippers
faq:
    - q: ¿Qué diferencia hay entre agregación de logs y gestión de logs?
      a: La agregación de logs es la parte que lleva los logs de muchas fuentes a un solo sitio y a un solo formato. La gestión de logs es la tarea más amplia, que también abarca cuánto tiempo se conservan, quién puede leerlos, cómo se analizan y cómo se eliminan. La agregación suele ser su primer paso.
    - q: ¿Necesito agregación de logs para un solo servidor?
      a: Para buscar, muchas veces no, porque journalctl o grep en una sola máquina son rápidos. Aun así ayuda en dos casos, que son cuando el propio servidor falla y se lleva consigo sus archivos de log, y cuando los contenedores se sustituyen en cada despliegue y su salida desaparece con ellos.
    - q: ¿Debe una aplicación enviar los logs directamente o escribirlos en stdout?
      a: Las dos opciones funcionan. Escribir en stdout mantiene la aplicación sencilla y deja que la plataforma dirija el flujo, que es lo que recomienda twelve-factor. Enviarlos directamente desde la biblioteca de logging conserva la estructura y los trace ID sin tener que parsear. Si los envías directamente, guarda una copia local para que un fallo de red no pierda líneas.
---

Una petición que toca tres servicios deja pruebas en tres sitios. La agregación de logs pone esas pruebas una al lado de la otra, en orden temporal, para que una sola búsqueda las encuentre.

## Cómo es en la práctica

Un cliente avisa de que el pedido 41902 ha fallado. Estas líneas están en tres hosts distintos:

```text
web-1      10:00:00.118 INFO  gateway   POST /checkout order=41902
app-3      10:00:00.131 WARN  payments  provider timeout, retry 1 order=41902
app-3      10:00:02.140 ERROR payments  provider timeout, giving up order=41902
worker-2   10:00:02.155 INFO  mailer    queued "payment failed" order=41902
```

Sin agregación necesitas saber qué hosts intervinieron, tener acceso a todos y combinar la salida a ojo. Con ella, buscar `41902` devuelve las cuatro líneas en este orden. De la primera a la última pasan 2,037 segundos, y el hueco entre las dos líneas de `payments` muestra dónde se fue casi todo ese tiempo.

## Las cuatro etapas

| Etapa              | Qué ocurre                                                                    | Qué sale mal                                            |
| ------------------ | ----------------------------------------------------------------------------- | ------------------------------------------------------- |
| Recoger            | Un agente sigue los archivos o el journal, o la aplicación envía directamente | Los contenedores terminan antes de que se lea su salida |
| Transportar        | Los lotes viajan por la red con reintentos                                    | Sin búfer en disco, una interrupción pierde líneas      |
| Normalizar         | Los timestamps, niveles y campos se llevan a una misma forma                  | Las horas locales sin zona se ordenan mal               |
| Almacenar y buscar | Los registros se indexan, se consultan y caducan                              | El volumen crece hasta llenar el disco                  |

Normalizar es la etapa que los equipos suelen saltarse y lamentar. Si un servicio escribe `WARNING`, otro `warn` y un tercero `4`, ningún filtro encuentra los tres. El [logging estructurado](/glossary/structured-logging) en el origen elimina la mayor parte de ese trabajo, y la [tabla de niveles de log](/tools/log-levels) cubre el resto.

## Comparada con leer los archivos en cada host

|                            | Archivos en cada host         | Logs agregados                            |
| -------------------------- | ----------------------------- | ----------------------------------------- |
| Buscar en varios servicios | Un host cada vez              | Una consulta                              |
| Tras perder un host        | Los logs se pierden con él    | Las líneas ya enviadas sobreviven         |
| Control de acceso          | Acceso por shell a producción | Acceso a la herramienta de logs           |
| Retraso                    | Ninguno                       | Normalmente, el intervalo entre lotes     |
| Coste adicional            | Ninguno                       | Almacenamiento, red y algo más que operar |

La columna de la derecha no es gratis. Un almacén central es otro sistema que puede fallar, así que conserva una copia local breve de los logs importantes.

## Una palabra con dos significados

En los documentos de seguridad, _agregación_ puede significar otra cosa. La guía de gestión de logs del NIST define la **agregación de eventos** como consolidar entradas similares en una sola entrada con un recuento, por ejemplo convertir en una sola las mil líneas de un escaneo de puertos. Eso reduce el volumen descartando detalle. La agregación de logs en el sentido de esta página conserva todas las líneas y solo cambia el lugar donde viven.

## Cómo lo resuelve Bilis

Bilis es un almacén central de este tipo. Recibe logs por [OTLP](/glossary/otlp), desde un endpoint JSON sencillo, desde un canal de logs de Laravel o desde un [agente para Linux](/docs/ingestion/server-agent) que lee el journal de systemd. Funciona en un solo nodo, sin replicación ni copias de seguridad integradas, así que su volumen necesita copias como cualquier otra base de datos. Para estimar el disco que necesitas, usa la [calculadora de volumen de logs](/tools/log-cost-calculator).

## Fuentes

- [Guide to Computer Security Log Management, SP 800-92](https://nvlpubs.nist.gov/nistpubs/Legacy/SP/nistspecialpublication800-92.pdf), NIST (en inglés): infraestructura de gestión de logs y definición de agregación de eventos.
- [The Twelve-Factor App: Logs](https://12factor.net/logs) (en inglés): los logs como flujos de eventos que dirige el entorno.
- [OpenTelemetry logging](https://opentelemetry.io/docs/specs/otel/logs/), especificación de OpenTelemetry (en inglés): recogida desde archivos y envío directo.
