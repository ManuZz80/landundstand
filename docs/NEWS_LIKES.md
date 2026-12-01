# Likes für Stand-Neuigkeiten

Likes sind von Sternebewertungen, Lieblingsständen und Stand-Followern getrennt. Sie lösen keine E-Mail aus.

Beim ersten Like erzeugt die Anwendung ein zufälliges, technisch notwendiges Browser-Token. Es wird als HttpOnly-Cookie mit `SameSite=Lax` für höchstens ein Jahr gespeichert. Serverseitig wird ausschließlich ein mit dem Anwendungsschlüssel gebildeter HMAC gespeichert; weder E-Mail-Adresse noch Name oder die IP-Adresse stehen im Like-Datensatz.

Die Kombination aus Neuigkeit und HMAC ist in der Datenbank eindeutig. Ein weiterer Klick desselben Browsers entfernt den Like. Zusätzlich schützen CSRF-Prüfung, IP-basierte Ratenbegrenzung, tokenbasierte Ratenbegrenzung und eine kurze Begrenzung je Neuigkeit vor automatisierten Wiederholungen. Die IP-Adresse wird dabei nur durch den bestehenden nicht rückrechenbaren Rate-Limit-Hash verarbeitet.

Ohne Anmeldung oder Identitätsprüfung kann eine Person durch Löschen ihrer Browserdaten oder durch einen anderen Browser erneut liken. Die Funktion begrenzt Mehrfach-Likes deshalb angemessen, kann eine natürliche Person aber nicht absolut eindeutig erkennen.
