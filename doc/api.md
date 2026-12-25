# API Endpunkte

## ICal

* `ligaverwaltung/spielplan/ical/<liga>/<mannschaft>` Spiele der angegebenen Mannschaft in der angegebenen Liga.
* `ligaverwaltung/spielplan/ical/<liga>/0` Spiele der aller Mannschaften in der angegebenen Liga.

## JSON

* `ligaverwaltung/spielplan/json/<liga>/<mannschaft>` Spiele der angegebenen Mannschaft in der angegebenen Liga.
* `ligaverwaltung/spielplan/json/<liga>/0` Spiele der aller Mannschaften in der angegebenen Liga.


Hinweis: die Angabe der Liga ist in den obigen URLs redundant, da dies über die Mannschaft bereits bestimmt ist.
Dies wird in zukünftigen Versionen der  Ligaverwaltung geändert.


### Beispiel

https://github.com/fiedsch/harlekin/blob/main/src/Command/FillCalendarCommand.php holt die Begegnungen bestimmter
Mannschaften um sie in einen Kalender als Events einzutragen. Verwendet dazu `ligaverwaltung/spielplan/json/<liga>/<mannschaft>`
mit den `id`s der jeweiligen Liga und Mannschaft.
