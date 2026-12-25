# Datenstrukturen

`tl_spielort` (Backend Menüpunkt "Spielorte")
* Marker; wird einer Mannschaft zugeordnet `tl_mannschaft.spielort`
* An einem Spielort können mehrere Mannschaften Spielen

`tl_aufsteller` (Backend Menüpunkt "Aufsteller")
* Marker; wird einem Spielort zugeordnet `tl_spielort.aufsteller`)

`tl_saison` (Backend Menüpunkt "Saisons")
* Marker; wird einer Liga zugeordnet) Hat einen `alias` der die Saison identifiziert und ein Label (`name`),
  das bei der Ausgabe im Frontend verwendet wird. Damit ist es möglich, verschiedene Saisons mit dem gleichen Label
    anzulegen. Damit ist es desweiteren möglich, einen Spieler im gleichen Jahr (Label der Saison) verschiedenen
    Mannschaften zuzuordnen, sofern diese in unterschiedlichen Saisons (`alias`) aktiv sind.
* Use Case: es soll 4er und 6er Teams geben. Ein Spieler soll in einem 4er und in einem 6er Team spielen können.
  Damit benötigen wir zwei Saisons: z.B. (`2024_4er`, "2024") und (`2024_6er`, "2024") denen die Mannschaften der
  4er bzw. 6er Teams zugeordnet werden. Dadurch, daß die Mannschaften in zwei (technisch) verschiedenen Saisons
  aktiv sind, gibt es keine Beschränkung bei der Speielerzuordnung. Innerhalb einer Saison gilt weiterhin: ein Spieler
  kann in einer Saison nicht in zwei verschiedenen Mannschaften aktv sein.

Hierarchische Daten
```
tl_verband (Backend Menüpunkt "Verbände/Ligen")
    |
    + tl_liga (tl_liga.pid=tl_verband.id)
                    hat als Attribut auch eine zugeordnete Saison: tl_liga.saison=tl_saison.id
        |
        + tl_begegnung (tl_begegnung.pid=tl_liga.id)
                       Spiel Mannschaft gegen Mannschaft
            |
            + tl_spiel (tl_spiel.pid=tl_begegnung.id)
                        Spiel Spieler gegen Spieler als Teil einer Begegnung


tl_mannschaft (Backend Menüpunkt "Mannschaften")
              hat als Attribut (u.A.) eine Liga, ist aber im Sinne der Contao DCA keine Kindtabelle von tl_liga!
    |
    + tl_spieler (tl_spieler.pid=tl_mannschaft.id)
                 Mapping-Tabelle, die einen Spieler in einer Mannschaft
                 Über die Mannschaft (`pid`) auch Zuordnung zur Liga (tl_mannschaft.liga)
                 Über die tl_spieler.member_id Abbildung auf dieStammdaten (Contao-Mitglied)
```

`tl_highlight`
* Dient der Erfassung von Highlights wie High-Finishes oder Shortlegs
* Zuordnung zur Begegnung: `tl_highlight.begegnung_id=tl_begegnung.id`

`tl_spielort`
* Verwaltung von Spielorten (Attribut einer Mannschart tl_mannschaft.spielort)
* (tl_spielort.id=tl_mannschaft.spielort)


Zuordnung eines Spielers in einer Mannschaft zum Mitglied (Stammdatenverwaltung)
* `tl_spieler.member_id=tl_member.id`
* Hintergrund: Einstellungen wie Name, Kontaktdaten etc. sollen zentral im Mitglied verwaltet werden.
  Use Case Ranking: ermittelt wird ein Ranking für Spieler von Mannschaften, die in einer angegebenen Saison spielen.
  Für die Ausgabe wird zum jeweiligen Spieler der Name etc. aus dem zugehörigen Mitglied bestimmt.
