---
title: L'ingestion n'accuse jamais le client
description: Pourquoi les endpoints d'ingestion de Bilis prennent ce qu'ils peuvent et comptent le reste au lieu de rejeter votre lot, et ce que cela nous coûte.
date: 2026-08-29
author: Samuel Vrablik
updated: 2026-12-21
answer: Bilis ne répond jamais 400 à des logs mal formés. Il stocke les enregistrements qu'il peut lire, ignore les autres et renvoie les nombres, car les clients OTLP abandonnent un lot sur la plupart des codes 4xx. Une panne de stockage répond 503 avec Retry-After : le client garde donc le lot et le renvoie. Un succès signifie que les lignes ont été écrites.
faq:
  - q: Pourquoi un endpoint d'ingestion de logs ne devrait-il pas renvoyer 400 ?
    a: Parce que la spécification OTLP dit qu'un 400 ne doit pas être réessayé : le client abandonne donc tout le lot, y compris les enregistrements corrects. Le processus qui a produit le mauvais champ est en général déjà terminé. Stocker les bons enregistrements et indiquer combien ont été ignorés fait perdre bien moins de données.
  - q: Quels codes de statut HTTP un client OTLP réessaie-t-il ?
    a: La spécification OTLP/HTTP désigne 408, 429, 502, 503 et 504 comme réessayables. Tous les autres codes 4xx et 5xx ne doivent pas être réessayés. C'est pourquoi Bilis signale une panne de stockage par un 503 avec un en-tête Retry-After plutôt que par un 500 ou une erreur du client.
  - q: Un 202 de Bilis signifie-t-il que les logs sont stockés ?
    a: Oui, par défaut. La requête attend que ClickHouse écrive le lot, et une écriture en échec répond 503. Cela ne veut pas dire répliqué ni sauvegardé : Bilis fonctionne sur un seul nœud. Les instances auto-hébergées qui désactivent les insertions durables reçoivent à la place un accusé de réception du tampon.
---

Un pipeline de logs a une seule mission à son point d'entrée : ne pas perdre la
ligne. Tout le reste — le schéma, la recherche, la rétention — vient une fois que
les octets sont en lieu sûr. La première règle que nous avons écrite pour Bilis
est donc que l'ingestion ne renvoie jamais `400`.

## Ce que cela signifie en pratique

Envoyez un lot de mille enregistrements dont trois sont mal formés, et Bilis
prend les neuf cent quatre-vingt-dix-sept autres. La réponse est `202 Accepted`,
avec les nombres :

```json
{
    "accepted": 997,
    "skipped": 3
}
```

Il s'agit de l'endpoint JSON simple. Les endpoints [OTLP](/glossary/otlp)
répondent `200` et portent le même nombre dans `partialSuccess`.

Pas une erreur. Pas un échec partiel que votre shipper doit interpréter. Un
nombre que vous pouvez mettre en graphique.

Le contrat complet, par condition :

| Condition                                   | `/api/v1/ingest`                     | Endpoints OTLP              |
| ------------------------------------------- | ------------------------------------ | --------------------------- |
| Tous les enregistrements stockés            | `202` avec les nombres               | `200`                       |
| Certains enregistrements mal formés         | `202`, ceux-ci comptés comme ignorés | `200` avec `partialSuccess` |
| Corps totalement illisible                  | `202`, un ignoré                     | `200` avec `partialSuccess` |
| Clé d'API absente ou inconnue               | `401`                                | `401`                       |
| Compression autre que gzip ou deflate       | `415`                                | `415`                       |
| Protobuf sur une instance qui l'a désactivé | —                                    | `415`                       |
| Trop de requêtes                            | `429` avec `Retry-After`             | `429` avec `Retry-After`    |
| ClickHouse ne peut pas prendre l'écriture   | `503` avec `Retry-After`             | `503` avec `Retry-After`    |

Les lignes `4xx` concernent la requête, jamais un enregistrement qu'elle contient.

## Pourquoi ne pas simplement rejeter ?

Parce que l'expéditeur n'est presque jamais en mesure de corriger. Quand un log
atteint un endpoint d'ingestion, il est en général déjà passé par un SDK, un
collector, une file d'attente et une nouvelle tentative — et le processus qui a
produit le mauvais champ s'est terminé depuis un moment. Rejeter le lot ne répare
pas l'enregistrement. Cela déplace seulement un incendie de notre côté du câble
vers le vôtre, au moment précis où vous en regardez déjà un, puisque c'est pour
cela que vous lisez des logs.

## Ce que cela coûte

> **Mise à jour du 21 décembre 2026 :** le paragraphe ci-dessous décrit le
> fonctionnement de Bilis au moment de la publication. Depuis novembre 2026, les
> insertions utilisent `wait_for_async_insert=1` par défaut : un succès signifie
> donc que les lignes ont été écrites, et une écriture en échec est un `503` que
> vous pouvez réessayer. L'ancien comportement reste disponible avec
> `CLICKHOUSE_DURABLE_INSERTS=false`. Écrit ne veut toujours pas dire répliqué ni
> sauvegardé. Voir
> [Limites et comportement](/docs/reference/limits-and-behavior).

Soyons honnêtes sur ce que veut dire « succès ». Un `202` de Bilis signifie _mis
en file_, pas _durable_ : les écritures partent vers ClickHouse avec
`async_insert=1` et `wait_for_async_insert=0`, et les lignes sont donc acceptées
dans un tampon plutôt qu'écrites sur disque. Nous préférons le dire clairement
plutôt que de laisser un `200` suggérer une garantie que nous ne donnons pas.

La seule chose qui échoue bruyamment, c'est nous. Si ClickHouse est injoignable,
l'endpoint répond `503` avec un en-tête `Retry-After`, car c'est une situation
face à laquelle votre shipper peut réellement agir — en gardant le lot et en
réessayant.
