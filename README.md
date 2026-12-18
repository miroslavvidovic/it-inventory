# IT inventar

Jednostavna evidencija IT sredstava: sredstva, zaposleni, reversi (PDF), istorija izmena.

- CakePHP 5.4, PHP 8.3, MySQL/MariaDB
- Dve uloge: **editor** (sve, uključujući brisanje i korisnike) i **viewer** (samo pregled, pretraga, export i PDF)
- Radi u Docker kontejneru na portu **83** servera `wwwsrv`, a baza je na `mysqlsrv` (192.168.26.41)

## Šta aplikacija ima

| Modul | Opis |
|---|---|
| Sredstva | Inventarni broj, kategorija, proizvođač, model, serijski broj, status, lokacija, zadužen, nabavka, garancija, napomena. Pretraga, filteri, export u CSV (Excel). |
| Reversi | Zaduženje i razduženje jednog ili više sredstava. Broj se dodeljuje automatski (`REV-2026-0001`). PDF za štampu i potpis. |
| Zaposleni | Ime, prezime, radno mesto, sektor, kontakt; pregled zaduženih sredstava i reversa. |
| Šifarnici | Kategorije, lokacije, sektori. |
| Istorija | Ko je, kada i šta promenio na kom sredstvu (i nakon brisanja sredstva). |
| Korisnici | Lokalni nalozi; samo editor upravlja korisnicima. Svako može da promeni svoju lozinku. |

## Instalacija

### 1. Baza na mysqlsrv (192.168.26.41)

Kao administrator baze na `mysqlsrv` (lozinku i IP adresu `wwwsrv`-a upišite sami):

```sql
CREATE DATABASE it_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'it_inventory'@'<IP wwwsrv-a>' IDENTIFIED BY '<jaka lozinka>';
GRANT ALL PRIVILEGES ON it_inventory.* TO 'it_inventory'@'<IP wwwsrv-a>';
FLUSH PRIVILEGES;
```

### 2. Docker na wwwsrv

```bash
sudo apt update
sudo apt install -y docker.io docker-compose git mysql-client
sudo systemctl enable --now docker
```

### 3. Kod i konfiguracija

```bash
sudo git clone <url ovog repozitorijuma> /opt/it-inventory
cd /opt/it-inventory
sudo cp .env.example .env
sudo nano .env        # popunite SECURITY_SALT, DB_PASS, COMPANY_NAME
```

`SECURITY_SALT` napravite sa `openssl rand -hex 32`.

### 4. Tabele u bazi (jednom)

```bash
mysql -h 192.168.26.41 -u it_inventory -p it_inventory < config/schema/schema.sql
```

### 5. Pokretanje

```bash
sudo docker-compose up -d --build
```

### 6. Prvi korisnik (editor)

```bash
sudo docker exec -it it-inventory bin/cake create_user admin "Ime Prezime" editor
```

Komanda traži lozinku (najmanje 8 znakova). Ostale korisnike dodajete u aplikaciji, u meniju **Korisnici**.

Aplikacija je na adresi **http://wwwsrv:83** (ili `http://<IP wwwsrv-a>:83`).

## Održavanje

| Šta | Komanda (u `/opt/it-inventory`) |
|---|---|
| Ažuriranje na novu verziju | `sudo git pull && sudo docker-compose up -d --build` |
| Logovi | `sudo docker logs --tail 100 it-inventory` |
| Restart | `sudo docker-compose restart` |
| Zaustavljanje | `sudo docker-compose down` |
| Backup baze (na mysqlsrv) | `mysqldump -u root -p it_inventory > it_inventory_$(date +%F).sql` |

## Napomene

- Brisanje sredstva ne briše istoriju ni reverse: reversi čuvaju kopiju podataka (zaposleni, sektor, sredstva) iz trenutka izdavanja.
- Brisanje reversa **ne vraća** zaduženje na sredstvima. Za vraćanje opreme koristite razduženje.
- Zaduženje se može promeniti i direktno u izmeni sredstva (bez reversa); i to se beleži u istoriji.
- Konfiguracija se čita isključivo iz `.env` (fajl `config/app_local.docker.php`), lozinke nisu u kodu.

## Razvoj (lokalno)

```bash
composer install
cp config/app_local.docker.php config/app_local.php
# postavite varijable iz .env.example (DB_HOST, DB_USER, DB_PASS, DB_NAME, SECURITY_SALT, DEBUG=true)
bin/cake server -p 8765
```
