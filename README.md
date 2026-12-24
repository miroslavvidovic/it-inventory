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
| Tehnički podaci | OS, IP i MAC adresa, procesor, RAM, disk; pretraga i filter po OS-u. |
| Servis i kvarovi | Zapisi servisa po sredstvu sa troškom; status „Na servisu" se postavlja i vraća automatski. |
| Prilozi | Račun, garancija, fotografije... (PDF, slike, Word, Excel, ZIP, do 15 MB), čuvaju se van webroot-a. |
| Nalepnice | Štampa nalepnica sa QR kodom (A4 arci ili traka 62 mm); QR otvara karticu sredstva. |
| Tagovi | Slobodne obojene oznake, više po sredstvu; filter, pretraga, grupno dodavanje/uklanjanje. |
| Toneri | Šifarnik tonera sa stanjem i minimumom, veza sa štampačima, prijem, izdavanje, korekcija, storno. |
| Potrošnja tonera | Izveštaj po štampaču, toneru, sektoru, lokaciji ili mesecu, sa troškom; CSV. |
| Grupni reversi | Reversi za opremu zaduženu bez reversa (npr. posle uvoza), zbirni PDF za štampu. |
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

## Automatski backup

Skripta `docker/backup.sh` pravi dnevni backup baze (`mysqldump`) i priloga u `/var/backups/it-inventory`
i briše backup-e starije od 30 dana. Na wwwsrv-u, jednom:

```bash
echo '15 2 * * * root /opt/it-inventory/docker/backup.sh >> /var/log/it-inventory-backup.log 2>&1' | sudo tee /etc/cron.d/it-inventory-backup
sudo /opt/it-inventory/docker/backup.sh      # probno pokretanje
```

Povraćaj baze: `gunzip -c baza_DATUM.sql.gz | mysql -h 192.168.26.41 -u it_inventory -p it_inventory`
Povraćaj priloga: `sudo docker exec -i it-inventory tar xzf - -C /var/www/html < prilozi_DATUM.tar.gz`

Preporuka: folder `/var/backups/it-inventory` povremeno kopirati i na drugi server ili NAS.

## Ažuriranje baze (migracije)

Izmene šeme su u `config/schema/migrations`, po datumu. Svaku pokrenuti jednom, redom, **pre** `docker-compose up -d --build`:

```bash
mysql -h 192.168.26.41 -u it_inventory -p it_inventory < config/schema/migrations/<fajl>.sql
```

## Nalepnice i QR kod

QR kod sadrži punu adresu kartice sredstva, npr. `http://wwwsrv:83/assets/view/15`. Adresa se uzima iz
pregledača kojim se nalepnice štampaju; da bi uvek bila ista, postavite u `.env` npr.
`APP_FULL_BASE_URL=http://192.168.26.42:83` (adresa koju telefoni na mreži mogu da otvore).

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

## Uvoz podataka (config/schema/import)

Fajlovi su bezbedni za ponovno pokretanje (preskaču zapise koji već postoje). Pokreću se posle migracija, ovim redom:

1. `zaposleni-iz-ad.sql` – zaposleni iz Active Directory
2. `racunari-iz-pdq.sql` – računari iz PDQ Inventory, sa zaduženjima
3. `stampaci-iz-pdq.sql` – štampači iz PDQ Inventory. Svaki fizički štampač se uvozi jednom: mrežni po IP adresi, mrežni bez IP-a po MAC adresi, a lokalni (USB) po računaru i modelu, zadužen na korisnika tog računara. Virtuelni štampači (PDF, faks, OneNote, XPS…) se ne uvoze.

```bash
cd /opt/it-inventory
export MYSQL_PWD="$(sudo grep '^DB_PASS=' .env | cut -d= -f2-)"
mysql -h 192.168.26.41 -u it_inventory --default-character-set=utf8mb4 it_inventory < config/schema/import/stampaci-iz-pdq.sql
unset MYSQL_PWD
```
