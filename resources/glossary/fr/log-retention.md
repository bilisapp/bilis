---
term: Rétention des logs
title: Qu'est-ce que la rétention des logs ?
description: La rétention des logs est la durée pendant laquelle ils sont conservés avant suppression. Comment la choisir, ce qu'elle coûte en disque et ce que dit le RGPD.
answer: La rétention des logs (log retention) est la durée pendant laquelle les logs sont conservés avant d'être supprimés ou archivés. La bonne durée équilibre trois choses, à savoir jusqu'où les enquêtes doivent pouvoir remonter, ce qu'exigent la loi ou les contrats et ce que coûte le stockage. Les logs contenant des données personnelles ne doivent pas être conservés plus longtemps que nécessaire.
updated: 2026-12-21
related: log-aggregation, structured-logging, metric-cardinality
resources: /tools/log-cost-calculator, /docs/reference/limits-and-behavior
faq:
    - q: Combien de temps faut-il conserver les logs applicatifs ?
      a: Il n'existe pas de chiffre universel. Partez du temps qu'il vous faut pour remarquer un problème et finir de l'analyser, puis ajoutez une marge. Si les bugs sont généralement signalés sous deux semaines, 30 jours laissent de quoi comparer avec un comportement normal. Les logs de sécurité et d'audit exigent souvent plus, et des lois ou des contrats particuliers peuvent fixer un minimum.
    - q: Le RGPD fixe-t-il une durée maximale de conservation des logs ?
      a: Non, il ne donne aucun nombre de jours. L'article 5, paragraphe 1, point e), prévoit que les données personnelles ne sont conservées sous une forme identifiante que le temps nécessaire à leur finalité. Vous décidez de la durée, documentez la raison et l'appliquez. Des logs contenant des adresses IP, des e-mails ou des identifiants d'utilisateur peuvent comporter des données personnelles, et le principe peut donc s'y appliquer.
    - q: Quelle est la différence entre rétention et rotation des logs ?
      a: La rotation des logs ferme le fichier courant et en ouvre un nouveau, selon un calendrier ou une taille, pour qu'aucun fichier ne grossisse sans limite. La rétention décide combien de temps les données produites sont conservées. Les outils de rotation font souvent les deux, car ils suppriment les fichiers les plus anciens au-delà d'un certain nombre, mais les deux réglages répondent à des questions différentes.
---

Chaque ligne de log est écrite une fois et stockée pendant toute la durée de rétention. La rétention est donc un multiplicateur : la doubler double le disque, alors que le nombre de lectures de la moitié la plus ancienne reste proche de zéro, jusqu'au jour où elle compte.

## Ce que coûte une durée

Prenons un service qui écrit 200 lignes par seconde de 500 octets chacune. Cela fait 200 × 500 × 86 400 = 8,64 GB par jour avant compression.

| Rétention | Volume brut conservé | Avec une compression de 10:1 |
| --------- | -------------------- | ---------------------------- |
| 7 jours   | 60,5 GB              | 6,0 GB                       |
| 14 jours  | 121,0 GB             | 12,1 GB                      |
| 30 jours  | 259,2 GB             | 25,9 GB                      |
| 90 jours  | 777,6 GB             | 77,8 GB                      |
| 365 jours | 3 153,6 GB           | 315,4 GB                     |

Le rapport 10:1 est une hypothèse pour l'exemple, et ce sont vos données qui déterminent le vrai. Saisissez votre propre débit et votre propre taille dans le [calculateur de coût des logs](/tools/log-cost-calculator).

Une fois la première période complète écoulée, le volume cesse de croître, car les suppressions de chaque jour compensent les arrivées. Ensuite, l'occupation du disque suit le _débit_ de vos logs, et une version trop bavarde se voit immédiatement.

## Choisir une durée

Des logs différents appellent des réponses différentes :

| Type de log                            | Question à laquelle il répond | Ce qui fixe la durée                                        |
| -------------------------------------- | ----------------------------- | ----------------------------------------------------------- |
| Sortie de debug                        | Que fait ce code ?            | Des jours : la durée d'une session de débogage              |
| Logs d'application et de requêtes      | Pourquoi cela a-t-il échoué ? | Des semaines : le temps de remarquer, plus celui d'enquêter |
| Événements de sécurité                 | Qui est entré, et quand ?     | Des mois : une intrusion peut être découverte tard          |
| Données d'audit et données financières | Pouvons-nous le prouver ?     | La loi ou le contrat qui s'applique à vous                  |

Deux erreurs sont courantes. La première est une seule durée longue pour tout, qui revient à payer un an de stockage de debug. La seconde est une seule durée courte, qui supprime la piste d'audit avec le bruit. Si votre stockage n'accepte qu'une durée, envoyez ailleurs les données soumises à une obligation légale.

## Les données personnelles

Le principe de limitation de la conservation du RGPD prévoit que les données personnelles sont conservées sous une forme permettant d'identifier les personnes pendant une durée n'excédant pas celle nécessaire à leur finalité. Le considérant 39 ajoute que le responsable du traitement devrait fixer des délais pour l'effacement ou un examen périodique. Aucun chiffre n'est donné : « nous n'avons jamais pris le temps de les supprimer » n'est donc pas une raison, et une durée documentée et appliquée par un logiciel est bien plus facile à défendre. Ces informations sont générales et ne constituent pas un conseil juridique.

La façon la plus simple d'avoir moins besoin d'une politique de rétention est d'inscrire d'emblée moins de données personnelles dans les logs.

## Rétention, préservation et archivage

Le guide de gestion des logs du NIST distingue des termes souvent confondus :

- **L'archivage** (archival) consiste à garder des logs pendant une période prolongée, en général sur un stockage séparé.
- **La rétention** (retention) consiste à archiver régulièrement, dans le cadre des opérations courantes.
- **La préservation** (preservation) consiste à garder des logs qui seraient normalement éliminés, parce qu'ils consignent une activité d'un intérêt particulier, comme un incident.

Cette dernière mérite d'être prévue. Une enquête de cinq semaines dépassera une fenêtre de 30 jours : exportez donc les lignes utiles dès le début.

## Dans Bilis

Les logs, les spans et les points de données de métriques sont conservés 30 jours par défaut et expirent automatiquement selon l'heure de l'événement. Sur une installation auto-hébergée, vous modifiez la durée avec un `ALTER TABLE` par table. C'est une propriété de la table : vous ne pouvez pas la régler par projet ni par sévérité, et il n'y a pas de niveau d'archivage. Les instructions figurent dans [limites et comportement](/docs/reference/limits-and-behavior#changing-retention).

## Sources

- [Guide to Computer Security Log Management, SP 800-92](https://nvlpubs.nist.gov/nistpubs/Legacy/SP/nistspecialpublication800-92.pdf), NIST (en anglais) : archivage, rétention, préservation et rotation.
- [Règlement (UE) 2016/679](https://eur-lex.europa.eu/eli/reg/2016/679/oj), EUR-Lex : article 5, paragraphe 1, point e), et considérant 39 du RGPD.
