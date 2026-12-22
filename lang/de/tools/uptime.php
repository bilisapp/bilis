<?php

return [
    'title' => 'Uptime-Rechner: SLA, Ausfallzeit und Fehlerbudget',
    'description' => 'Rechne ein Uptime- oder SLA-Prozent in erlaubte Ausfallzeit pro Tag, Woche, 30 Tage und Jahr um, samt Fehlerbudget, Burn Rate und Zeit bis zur Erschöpfung.',
    'heading' => 'Uptime-Rechner: erlaubte Ausfallzeit und Fehlerbudget',
    'answer' => 'Ein Uptime-Ziel von 99,9 % erlaubt in 30 Tagen 43 Minuten 12 Sekunden Ausfallzeit, in einem Jahr mit 365 Tagen 8 Stunden 45 Minuten 36 Sekunden. Gib dein eigenes Ziel ein und erfahre die erlaubte Ausfallzeit, das zugehörige Fehlerbudget (Error Budget) und, anhand der aktuellen Fehlerquote, wie schnell es aufgebraucht ist.',

    'fields' => [
        'slo' => ['label' => 'Uptime-Ziel, SLA oder SLO (%)', 'hint' => 'Der Anteil an Zeit oder Requests, der erfolgreich sein muss.'],
        'window' => ['label' => 'Zeitraum (Tage)', 'hint' => 'Der Zeitraum, über den das Ziel gemessen wird.'],
        'errors' => ['label' => 'Fehler im Moment (%)', 'hint' => 'Der Anteil fehlschlagender Requests. 100 ist ein Totalausfall.'],
    ],
    'submit' => 'Berechnen',

    'result' => [
        'allowed' => '{1} Erlaubte Ausfallzeit bei :target % über :count Tag|[2,*] Erlaubte Ausfallzeit bei :target % über :count Tage',
        'budget' => 'Das Fehlerbudget beträgt :budget % des Zeitraums.',
        'no_budget' => 'Ein Ziel von 100 % lässt kein Fehlerbudget: Jeder Ausfall verletzt es.',
        'day' => 'Pro Tag',
        'week' => 'Pro Woche',
        'month' => '30 Tage',
        'year' => 'Pro Jahr',
        'burn' => 'Burn Rate bei :errors % Fehlern',
        'burn_undefined' => 'Kein Budget zum Verbrauchen',
        'burn_none' => 'Keine Fehler, das Budget wird also nicht verbraucht.',
        'exhausted' => 'Ein volles Budget ist nach :duration aufgebraucht (:hours Stunden).',
        'lasts' => 'Ein volles Budget reicht :duration und ist damit nicht vor Ende des Zeitraums aufgebraucht.',
    ],

    'explainer' => [
        ['h2' => 'Erlaubte Ausfallzeit von 99 % bis 99,999 %'],
        ['head' => ['Uptime', 'Pro Tag', 'Pro Woche', '30 Tage', 'Pro Jahr (365 Tage)'], 'table' => 'targets'],
        ['p' => 'Die erlaubte Ausfallzeit ist die Länge des Zeitraums × (100 % − Ziel). Jede weitere Neun teilt sie durch zehn. Verträge messen oft einen Kalendermonat statt 30 Tage, und viele nehmen geplante Wartung aus. Lies also die Definition, bevor du zwei Zahlen vergleichst.'],
        ['h2' => 'Fehlerbudget und Burn Rate'],
        ['p' => 'Das Fehlerbudget ist das, was das Ziel übrig lässt: Bei einem Ziel von 99,9 % dürfen 0,1 % der Zeit schiefgehen. Die Burn Rate sagt, wie schnell du es ausgibst. Sie ist die beobachtete Fehlerquote geteilt durch das Budget; bei einer Burn Rate von 1 ist das Budget also genau am Ende des Zeitraums aufgebraucht.'],
        ['code' => 'formula'],
        ['p' => 'Bei 99,9 % über 30 Tage verbrauchen 5 % Fehler das Budget 50-mal zu schnell, und ein volles Budget ist nach 14,4 Stunden weg. <a href="https://sre.google/workbook/alerting-on-slos/">Googles SRE Workbook</a> schlägt vor, bei einer Burn Rate von 14,4 über eine Stunde jemanden zu alarmieren, was 2 % eines 30-Tage-Budgets kostet, und bei 6 über sechs Stunden, was 5 % kostet.'],
        ['h2' => 'Was deine Checks tatsächlich messen können'],
        ['p' => 'Ein Uptime-Check weiß nur, was er bei jedem Lauf gesehen hat. Muss ein Check zweimal hintereinander fehlschlagen, bevor er als ausgefallen gilt, kann ein Ausfall, der kürzer ist als der Abstand zwischen zwei Läufen, nie erfasst werden, und sicher erfasst wird erst einer, der zwei Intervalle dauert.'],
        ['head' => ['Prüfintervall', 'Kürzester Ausfall, der zählen kann', 'Sicher erkannt ab', 'Höchstes 30-Tage-Ziel, das sich beurteilen lässt'], 'table' => 'resolutions'],
        ['p' => 'Die letzte Spalte ist das höchste Ziel, in dessen 30-Tage-Budget noch ein Ausfall passt, den der Check sicher erkennt. Darüber kannst du das Ziel verfehlen, ohne dass der Check es bemerkt. Miss solche Ziele stattdessen an den Requests: Der Anteil fehlgeschlagener Spans oder Logzeilen erfasst jeden Request, nicht nur einen pro Minute.'],
        ['p' => ':quorum <a href=":uptime">So beurteilt Bilis einen Uptime-Check</a>.'],
    ],
    'quorum' => '{1} In diesen Intervallen führt <a href=":home">Bilis</a> seine eigenen Checks aus. Eine Website gilt als ausgefallen, wenn in mindestens :count Region die letzten beiden Läufe fehlgeschlagen sind.|[2,*] In diesen Intervallen führt <a href=":home">Bilis</a> seine eigenen Checks aus. Eine Website gilt als ausgefallen, wenn in mindestens :count Regionen jeweils die letzten beiden Läufe fehlgeschlagen sind, damit eine Netzwerkstörung in der Nähe einer Probe nicht als dein Ausfall zählt. Meldet sich bei einer selbst gehosteten Installation nur eine Region, entscheidet diese allein.',

    'faq' => [
        ['q' => 'Wie viel Ausfallzeit erlauben 99,9 % Uptime?', 'a' => '99,9 % Uptime erlauben 1 Minute 26 Sekunden Ausfallzeit pro Tag, 10 Minuten 5 Sekunden pro Woche, 43 Minuten 12 Sekunden in 30 Tagen und 8 Stunden 45 Minuten 36 Sekunden in einem Jahr mit 365 Tagen.'],
        ['q' => 'Was ist der Unterschied zwischen 99,9 % und 99,99 % Uptime?', 'a' => 'Der Faktor zehn. Über 30 Tage erlauben 99,9 % 43 Minuten 12 Sekunden Ausfallzeit und 99,99 % 4 Minuten 19 Sekunden. Bei 99,99 % verbraucht ein einziger Vorfall, für den jemand aufstehen muss, meist das Budget des ganzen Monats.'],
        ['q' => 'Was ist ein Fehlerbudget (Error Budget)?', 'a' => 'Ein Fehlerbudget ist die Menge an Fehlern, die ein Service Level Objective zulässt: 100 % minus Ziel. Ein Ziel von 99,9 % hat ein Budget von 0,1 %, das sind über 30 Tage 43 Minuten Totalausfall oder ein fehlgeschlagener Request von tausend.'],
        ['q' => 'Wie berechne ich die Burn Rate?', 'a' => 'Teile die beobachtete Fehlerquote durch das Fehlerbudget. Bei einem Ziel von 99,9 % beträgt das Budget 0,1 %, 5 % Fehler sind also eine Burn Rate von 50. Teile den Zeitraum durch die Burn Rate, um zu sehen, wie lange ein volles Budget reicht: 30 Tage geteilt durch 50 sind 14,4 Stunden.'],
        ['q' => 'Was ist der Unterschied zwischen SLA und SLO?', 'a' => 'Ein SLO ist ein Ziel, das du dir selbst setzt, etwa dass über 30 Tage 99,9 % der Requests erfolgreich sind. Ein SLA ist ein Versprechen an einen Kunden, an dem eine Folge hängt, meist eine Gutschrift. Teams setzen das SLO strenger an als das SLA, damit sie es vor dem Kunden merken.'],
    ],
];
