---
term: Retención de logs
title: ¿Qué es la retención de logs?
description: La retención de logs es el tiempo que se conservan los registros antes de borrarlos. Cómo elegir el periodo, cuánto disco cuesta y qué dice el RGPD.
answer: La retención de logs (log retention) es el periodo durante el que se conservan los registros antes de borrarlos o archivarlos. La duración adecuada equilibra tres cosas, que son hasta dónde tienen que mirar atrás las investigaciones, qué exigen las normas legales o contractuales y cuánto cuesta el almacenamiento. Los logs con datos personales no deben guardarse más de lo necesario.
updated: 2026-12-21
related: log-aggregation, structured-logging, metric-cardinality
resources: /tools/log-cost-calculator, /docs/reference/limits-and-behavior
faq:
    - q: ¿Cuánto tiempo hay que conservar los logs de una aplicación?
      a: No hay una cifra universal. Parte de lo que tardas en detectar un problema y terminar de investigarlo, y añade un margen. Si los bugs se suelen comunicar en menos de dos semanas, 30 días dejan espacio para comparar con el comportamiento normal. Los logs de seguridad y de auditoría suelen necesitar más, y ciertas leyes o contratos pueden fijar un mínimo.
    - q: ¿Fija el RGPD un periodo máximo de retención de logs?
      a: No, no da un número de días. El artículo 5.1.e) dice que los datos personales deben mantenerse de forma que permitan identificar a los interesados durante no más tiempo del necesario para su finalidad. Tú decides el periodo, documentas el motivo y lo aplicas. Los logs con direcciones IP, correos o ID de usuario pueden contener datos personales, así que el principio puede aplicarse a ellos.
    - q: ¿Qué diferencia hay entre retención y rotación de logs?
      a: La rotación de logs cierra el archivo actual y empieza uno nuevo, por calendario o por tamaño, para que ningún archivo crezca sin límite. La retención de logs decide cuánto tiempo se conservan los datos resultantes. Las herramientas de rotación suelen hacer ambas cosas, porque borran los archivos más antiguos a partir de cierto número, pero los dos ajustes responden a preguntas distintas.
---

Cada línea de log se escribe una vez y se guarda durante todo el periodo de retención. Eso convierte la retención en un multiplicador: duplicarla duplica el disco, mientras que las veces que alguien lee la mitad más antigua siguen cerca de cero hasta el día en que importa.

## Lo que cuesta un periodo

Toma un servicio que escribe 200 líneas por segundo de 500 bytes cada una. Son 200 × 500 × 86.400 = 8,64 GB al día antes de comprimir.

| Retención | Volumen en bruto guardado | Con compresión 10:1 |
| --------- | ------------------------- | ------------------- |
| 7 días    | 60,5 GB                   | 6,0 GB              |
| 14 días   | 121,0 GB                  | 12,1 GB             |
| 30 días   | 259,2 GB                  | 25,9 GB             |
| 90 días   | 777,6 GB                  | 77,8 GB             |
| 365 días  | 3153,6 GB                 | 315,4 GB            |

El ratio 10:1 es una suposición para el ejemplo, y son tus datos los que deciden el real. Pon tu propio ritmo y tamaño en la [calculadora de coste de logs](/tools/log-cost-calculator).

Una vez transcurrido el primer periodo completo, el volumen deja de crecer, porque lo que se borra cada día compensa lo que llega. A partir de ahí, el uso de disco sigue a tu _ritmo_ de logs, y una versión ruidosa se nota directamente.

## Cómo elegir un periodo

Cada tipo de log merece una respuesta distinta:

| Tipo de log                          | Pregunta que responde           | Qué fija el periodo                                      |
| ------------------------------------ | ------------------------------- | -------------------------------------------------------- |
| Salida de depuración                 | ¿Qué está haciendo este código? | Días: lo que dura una sesión de depuración               |
| Logs de aplicación y de peticiones   | ¿Por qué falló esto?            | Semanas: tiempo de detección más tiempo de investigación |
| Eventos de seguridad                 | ¿Quién entró y cuándo?          | Meses: las intrusiones pueden descubrirse tarde          |
| Registros de auditoría y financieros | ¿Podemos demostrarlo?           | La ley o el contrato que se te aplique                   |

Hay dos errores frecuentes. Uno es un único periodo largo para todo, que paga por guardar un año la salida de depuración. El otro es un único periodo corto, que borra el registro de auditoría junto con el ruido. Si tu almacén solo admite un periodo, envía a otro sitio los registros con un requisito legal.

## Datos personales

El principio de limitación del plazo de conservación del RGPD dice que los datos personales deben mantenerse de forma que identifique a las personas durante no más tiempo del necesario para su finalidad. El considerando 39 añade que los responsables deben establecer plazos para su supresión o revisión periódica. No se da ningún número, así que “nunca llegamos a borrarlos” no es un motivo, y un periodo documentado que aplica el software es mucho más fácil de defender. Esto es información general y no asesoramiento jurídico.

La forma más sencilla de necesitar menos política de retención es registrar menos datos personales desde el principio.

## Retención, preservación y archivado

La guía de gestión de logs del NIST separa términos que se suelen mezclar:

- El **archivado** (archival) es conservar los logs durante un periodo prolongado, normalmente en un almacenamiento aparte.
- La **retención** (retention) es archivar de forma regular, como parte de las operaciones habituales.
- La **preservación** (preservation) es conservar logs que normalmente se descartarían, porque registran actividad de especial interés, como un incidente.

Merece la pena planificar esta última. Una investigación de cinco semanas durará más que una ventana de 30 días, así que exporta las líneas relevantes al principio.

## Cómo lo resuelve Bilis

Los logs, los spans y los puntos de datos de métricas se conservan 30 días por defecto y caducan automáticamente según la hora del evento. En una instalación autoalojada cambias el periodo con un `ALTER TABLE` por tabla. Es una propiedad de la tabla, así que no se puede fijar por proyecto ni por severidad, y no hay un nivel de archivado. Las sentencias están en [límites y comportamiento](/docs/reference/limits-and-behavior#changing-retention).

## Fuentes

- [Guide to Computer Security Log Management, SP 800-92](https://nvlpubs.nist.gov/nistpubs/Legacy/SP/nistspecialpublication800-92.pdf), NIST (en inglés): archivado, retención, preservación y rotación.
- [Regulation (EU) 2016/679](https://eur-lex.europa.eu/eli/reg/2016/679/oj), EUR-Lex: artículo 5.1.e) y considerando 39 del RGPD.
