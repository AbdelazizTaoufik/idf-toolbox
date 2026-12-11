# Kummerkasten-Zusammenarbeit (`/admin/submissions`) — Design

## Intent & Warum

`/admin/submissions` wird aktuell von genau einer Person genutzt und bietet nur
"Lesen" und "Löschen". Perspektivisch sollen mehrere Admins gleichzeitig mit
der Seite arbeiten. Ohne jede Übersicht, wer sich um welchen Kummerkasten-
Eintrag bereits kümmert, entsteht doppelte Arbeit und niemand sieht den
Bearbeitungsstand. Ziel dieses Konzepts ist es, eine leichtgewichtige,
Social-Media-artige Koordination einzuführen: Markieren ("ich kümmere mich
gerade drum") und ein Kommentarbereich pro Eintrag — ohne ein vollwertiges
Ticket-/Assignment-System zu bauen.

## Goals

- Sichtbar machen, wer sich *gerade* um welchen Eintrag kümmert.
- Austausch zwischen mehreren Bearbeitern über einen Kommentarbereich pro
  Eintrag ermöglichen.
- Die bestehenden Aktionen "Lesen" und "Löschen" erhalten bleiben.
- Die Seite funktioniert auf dem Handy mindestens so gut wie am Desktop —
  ein Großteil der Nutzung ist mobil.

## Non-Goals

- Kein Zuweisungs-/Ticketsystem (kein "Person X ist fest zuständig", keine
  Status-Workflows wie "offen/in Arbeit/erledigt").
- Keine Historie-*Ansicht* in dieser Iteration (Daten werden gesammelt, aber
  nicht angezeigt — siehe unten).
- Keine Benachrichtigungen (E-Mail/Push) bei neuen Kommentaren oder
  Markierungen.
- Keine Bearbeitung von Kommentaren nach dem Absenden.
- Kein Entfernen fremder Kommentare durch andere Admins (auch nicht durch
  einen "Super-Admin").

## Anti-Goals

Dinge, die dieses Feature *nicht* werden soll, selbst wenn es technisch
funktioniert:

- Ein System, bei dem Markieren wie eine verbindliche Zuweisung wirkt
  (mehrere Personen dürfen parallel markieren — Koordination läuft bewusst
  über die Kommentare, nicht über exklusive Zuständigkeit).
- Eine Tabelle, die auf dem Handy nur gequetscht oder horizontal scrollend
  nutzbar ist.

## Konzept im Überblick

### Markieren ("ich kümmere mich gerade drum")

- Ein Flaggen-Icon pro Eintrag, das jede Person unabhängig für sich selbst
  an- und ausschalten kann (Toggle, kein Zuweisungssystem).
- **Sofort wirksam, ohne Bestätigungsdialog** — fühlt sich wie ein
  Like-Button an.
- Ein Eintrag kann von mehreren Personen gleichzeitig markiert sein.
- Wer markiert hat, wird als überlappender Avatar-Stapel auf der Karte
  angezeigt:
  - Bis zu 3 Markierer: Antippen des Stapels morpht die Avatare in eine
    Reihe auseinander, rechts neben jedem Avatar blendet der volle Name ein
    (Fade/Slide-Transition). Erneutes Antippen klappt es wieder ein.
  - Ab 4 Markierern: Der Stapel zeigt nur die ersten 3 Avatare plus einen
    "+N"-Kreis. Antippen klappt statt einer Reihe eine kurze, nach unten
    wachsende Liste auf (Avatar + Name + "seit wann markiert" pro Zeile).
- Entmarkieren nimmt die eigene Markierung aus der aktuellen Ansicht raus.
  Im Hintergrund wird **jedes** Markieren/Entmarkieren mit Person und
  Zeitstempel protokolliert, auch nach dem Entmarkieren — reine
  Datensammlung für eine spätere Historie-Ansicht, die in dieser Iteration
  nicht gebaut wird.
- Zwei kombinierbare Filter oberhalb der Liste (zusätzlich zu Suche und
  Sitzungsgruppen-Filter): "Alle markierten" (von irgendjemandem markiert)
  und "Meine markierten" (nur eigene Markierungen).
- Die Marker-Avatare werden konsistent auch in der bestehenden
  "Lesen"-Detailansicht angezeigt.

### Kommentare

- Eigener Button pro Eintrag öffnet einen **vollflächigen Kommentar-Screen**
  (kein kleines Modal), damit auf dem Handy Platz für Verlauf und Tastatur
  bleibt.
- Darstellung wie ein Chat-/Social-Media-Kommentarbereich: pro Kommentar
  Profilbild, Name, **Datum + Uhrzeit**, Text — chronologisch alt → neu.
- Eingabefeld unten fixiert, direkt über der Tastatur.
- Ungelesene Kommentare (seit dem letzten Besuch der Person) werden durch
  eine "Neue Kommentare"-Trennlinie im Verlauf abgesetzt.
- Jede Person darf **nur ihre eigenen** Kommentare löschen — kein Bearbeiten,
  kein Löschen fremder Kommentare, auch nicht durch andere Admins.
- Der Kommentar-Button zeigt die Gesamtanzahl der Kommentare an.

### Layout

- Die Liste wechselt von der jetzigen `<table>` auf ein **einheitliches
  Karten-Layout für Desktop und Mobil** (eine Codebasis statt zweier
  Layouts), wie in den gemeinsam durchgesprochenen Mockups.
- Jede Karte zeigt: Titel, Sitzungsgruppen-Chip, Erstellungsdatum,
  Marker-Avatar-Stapel, und die vier Aktionen Lesen / Markieren /
  Kommentare / Löschen.
- Alle Icons (Lesen, Markieren, Kommentare, Löschen, Avatare im
  Stapel-Overflow) sind **SVG-Icons im bestehenden App-Stil**
  (inline `<svg>` mit `stroke="currentColor"`, wie in den übrigen Admin-
  Seiten), keine Emoji-Platzhalter wie in den Mockups.

## Technischer Rahmen (wichtig für die Umsetzung)

- Die Seite bleibt bei **normalen Server-Reloads** (klassisches Blade +
  `fetch()`/Formular-Submit wie heute schon beim Löschen) — kein Websocket-/
  Broadcasting-Unterbau. Markierungen und Kommentare einer anderen Person
  werden sichtbar, sobald man die Seite neu lädt, filtert oder den
  Kommentar-Screen neu öffnet — **nicht** live ohne eigenes Zutun. Das
  passt zur aktuellen App (Broadcasting ist im Code deaktiviert, keine
  Echo/Pusher-Abhängigkeiten vorhanden) und hält den Aufwand klein.
- Markierungen laufen **nicht** automatisch ab. Sie bleiben bestehen, bis
  die Person sie aktiv wieder entfernt — kein Hintergrund-Job nötig.

## Entschiedene Details (vom Nutzer)

- Markieren = "ich kümmere mich gerade drum", nicht "schon geprüft, aber
  noch offen".
- Entfernbar pro Person, aber Rohdaten (wer/wann markiert & entmarkiert)
  werden weiter gesammelt, auch ohne Anzeige.
- Kommentare nur vom Verfasser löschbar, sonst von niemandem.
- Filter sowohl "alle markiert" als auch "nur meine markiert", beide
  wählbar.
- Markieren ist sofort wirksam, keine Bestätigung nötig.
- Ungelesene Kommentare brauchen einen sichtbaren Hinweis.
- Avatar-Stapel morpht bei ≤3 Personen in eine Reihe mit Namen; bei mehr
  Personen klappt eine Liste nach unten auf statt in die Breite zu gehen.
- Einheitliches Karten-Layout für alle Bildschirmgrößen statt
  Tabelle+Karten nebeneinander.
- Kommentare zeigen Datum **und** Uhrzeit.
- Finale Icons sind SVG, keine Emojis (Emojis waren nur Mockup-Platzhalter).

## Meine Entscheidungen (Builder-Calls, vom Nutzer nicht explizit verlangt)

- Die Marker-Avatare werden auch in der bestehenden "Lesen"-Detailansicht
  mit angezeigt, damit die Information an beiden Stellen konsistent ist.
- Wird ein Eintrag gelöscht, werden seine Markierungen (inkl. historischer
  Einträge) und Kommentare mit gelöscht (kaskadierend) — es gibt keinen
  Grund, verwaiste Datensätze zu einer nicht mehr existierenden Einsendung
  zu behalten.
- Die Filter "Alle markiert" / "Meine markiert" werden als kleine
  Pillen-/Chip-Leiste oberhalb der Liste umgesetzt, kombinierbar mit Suche
  und Sitzungsgruppen-Filter (UND-Verknüpfung).
- Marker-Avatare nutzen die bestehende `<x-avatar>`-Komponente (echtes
  Profilbild bzw. Fallback-Icon), nicht reine Text-Initialen wie in den
  Mockups.
- Jede Person mit Zugriff auf das `submissions`-Admin-Modul darf markieren
  und kommentieren — keine zusätzliche Berechtigungsstufe.
- Ein Kommentar-/Marker-Verlauf gilt für eine Person als "gelesen", sobald
  sie den Kommentar-Screen des jeweiligen Eintrags öffnet (nicht erst nach
  Durchscrollen oder Schließen).
- Wird ein Nutzerkonto gelöscht, bleiben dessen vorhandene Markierungen und
  Kommentare inhaltlich erhalten (Löschen eines Nutzers blockiert nicht,
  kaskadiert aber auch nicht auf Markierungen/Kommentare). Die Zuordnung
  wird auf "Ehemaliger Nutzer" gesetzt, damit die History-Rohdaten und
  bestehende Kommentartexte nicht verwaist oder unverständlich werden.

## Was dem Builder überlassen bleibt

- Konkrete Datenmodellierung für Markierungen (z. B. eine Tabelle mit
  `submission_id`, `user_id`, `marked_at`, `unmarked_at` — aktueller Zustand
  = Zeilen ohne `unmarked_at`, History = alle Zeilen) und für Kommentare
  (`submission_id`, `user_id`, `body`, Timestamps).
- Wie der "ungelesen"-Zustand pro Nutzer technisch getrackt wird (z. B. ein
  `last_viewed_at` pro Nutzer+Eintrag).
- Ob das neue Karten-Layout die bestehenden Flowbite-Modals
  (`x-modals.information`, `x-modals.delete-item`) weiterverwendet oder auf
  die Alpine-`<x-modal>`-Komponente (wie beim Profil-Modal) umgestellt wird;
  der neue Kommentar-Screen sollte so oder so als eigene, vollflächige
  Ansicht/Modal-Variante umgesetzt werden, nicht als kleines zentriertes
  Modal.
- Exakte Icon-Auswahl (welche SVG-Pfade für Flaggen-/Kommentar-Icon),
  solange sie zum bestehenden Stroke-Icon-Stil der App passen.
- Paginierung/Performance-Details bei vielen Einträgen bleiben wie bisher
  (10 pro Seite).

## Offene Mockups

Die im Gespräch gezeigten Mockups (Avatar-Stapel-Morph, Overflow-Liste,
Kommentar-Sheet) liegen unter `.superpowers/brainstorm/` und sind nicht
Teil des Repos (gitignored) — sie dienen nur als visuelle Referenz für die
Umsetzung, nicht als Pixel-Vorgabe.
