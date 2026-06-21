Aurelia Luxury Fashion Webshop - Setup Anleitung
================================================

Beschreibung:
Aurelia ist ein fiktiver Luxus-Fashion-Webshop für Mode, Schuhe, Taschen und Accessoires.
Das Projekt nutzt eine klare Trennung zwischen Frontend und Backend. Die Kommunikation läuft über JSON.

Technologien:
- Frontend: HTML, CSS, Bootstrap, JavaScript, jQuery, AJAX
- Backend: PHP, Sessions, Cookies, PDO, MySQL
- Datenbank: MySQL über phpMyAdmin

Installation mit XAMPP:
1. ZIP-Datei entpacken.
2. Den entpackten Projektordner nach "xampp/htdocs" kopieren und in "aurelia" umbenennen.
3. In XAMPP Apache und MySQL starten.
4. Browser öffnen: http://localhost/phpmyadmin
5. Oben auf "SQL" klicken.
6. Den Inhalt aus folgender Datei kopieren und ausführen:
   database/SQL_BEFEHL_AURELIA_WEBSHOP.sql
   Alternativ kann die Datei database/aurelia_webshop.sql über "Importieren" geladen werden.
7. Projekt öffnen:
   http://localhost/aurelia/frontend/index.html

DB-Zugangsdaten:
Datei: backend/config/dbaccess.php
Standard XAMPP:
- Host: localhost
- Datenbank: aurelia_webshop
- User: root
- Passwort: leer

Admin Login:
Benutzername: admin
Passwort: admin123

Test-Kunde:
Benutzername: mia
Passwort: kunde123

Hinweis:
Die Produktbilder sind einfache SVG-Platzhalter. Eigene Bilder können im Adminbereich hochgeladen werden.
