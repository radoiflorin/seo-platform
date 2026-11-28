# Instalare pe VPS-ul Contabo (Ubuntu 24.04)

Ghidul pornește de la un VPS nou, cu Ubuntu 24.04, și ajunge la platforma
pornită pe domeniul tău, cu HTTPS. Durează în jur de 30 de minute.

Tot ce e sensibil (parole, chei API) se scrie **doar în fișierul `.env` de pe
server**. Nu le trimite pe chat și nu le urca pe GitHub.

## Ce îți trebuie

- IP-ul VPS-ului și parola de root (din e-mailul Contabo).
- Un domeniu sau subdomeniu (de exemplu `app.domeniul-tau.ro`).
- Opțional, la început: cont DataForSEO. Până îl ai, platforma merge cu date
  inventate (`SEO_PROVIDER=fake`).

## 1. Îndreaptă domeniul spre VPS

La firma de la care ai domeniul, adaugă o înregistrare DNS:

| Tip | Nume | Valoare |
| --- | --- | --- |
| A | `app` (sau `@` pentru domeniul principal) | IP-ul VPS-ului |

Propagarea durează de obicei câteva minute. Verifici cu `ping app.domeniul-tau.ro`.

## 2. Prima conectare și un utilizator separat

De pe calculatorul tău:

```bash
ssh root@IP_VPS
```

Pe server:

```bash
apt update && apt upgrade -y
adduser deploy              # alegi o parolă pentru utilizatorul deploy
usermod -aG sudo deploy
```

Recomandat: autentificare cu cheie SSH în loc de parolă. Pe calculatorul tău
rulezi `ssh-copy-id deploy@IP_VPS`, apoi te conectezi cu `ssh deploy@IP_VPS`.

## 3. Firewall

```bash
sudo ufw allow OpenSSH
sudo ufw allow 80/tcp
sudo ufw allow 443
sudo ufw enable
```

## 4. Docker

```bash
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker deploy
```

Deconectează-te (`exit`) și conectează-te din nou ca `deploy`, ca să intre în
vigoare grupul `docker`. Verifici cu `docker run --rm hello-world`.

## 5. Codul și configurarea

Repository-ul e privat, deci serverul are nevoie de acces la el. Cel mai simplu
este o **cheie de deploy** doar pentru citire:

```bash
ssh-keygen -t ed25519 -C "vps-deploy" -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub
```

Copiezi cheia afișată în GitHub: repository → **Settings → Deploy keys →
Add deploy key** (fără bifa „Allow write access”). Apoi:

```bash
cd ~
git clone git@github.com:radoiflorin/seo-platform.git
cd seo-platform
cp .env.production.example .env
nano .env
```

În `.env` completezi:

- `APP_DOMAIN` – domeniul de la pasul 1, fără `https://`;
- `DB_PASSWORD` – o parolă generată cu `openssl rand -hex 24`;
- când ai cont DataForSEO: `SEO_PROVIDER=dataforseo`, `DATAFORSEO_LOGIN` și
  `DATAFORSEO_PASSWORD` (din <https://app.dataforseo.com/api-access>);
- `SEO_DAILY_BUDGET_USD` – cât poate cheltui platforma pe zi pe date (implicit 5 $).

Salvezi (Ctrl+O, Enter, Ctrl+X) și generezi cheia aplicației:

```bash
docker compose build app
docker compose run --rm --no-deps -e AUTORUN_ENABLED=false app php artisan key:generate --show
```

Copiezi valoarea afișată (începe cu `base64:`) în `.env`, la `APP_KEY=`.

## 6. Pornirea

```bash
docker compose up -d
docker compose ps
```

Toate serviciile trebuie să apară `running` (sau `healthy`). La prima pornire
se creează automat tabelele în baza de date, iar Caddy obține certificatul
HTTPS. Deschide `https://domeniul-tau` în browser.

Dacă ceva nu merge, uită-te în log-uri:

```bash
docker compose logs -f app caddy
```

## 7. Primul cont și planul lui

Creezi un cont din pagina de înregistrare. Toate conturile noi pornesc pe
planul Gratuit. Până adăugăm plățile, schimbi planul din linia de comandă:

```bash
docker compose exec app php artisan user:plan email@exemplu.ro agency
```

Planuri: `free`, `start`, `pro`, `agency`. Limitele lor sunt în `config/plans.php`.

## 8. Backup zilnic

```bash
crontab -e
```

Adaugi linia (backup în fiecare noapte la 3:30, păstrat 14 zile în `~/seo-platform/backups`):

```
30 3 * * * /home/deploy/seo-platform/deploy/backup.sh >> /home/deploy/backup.log 2>&1
```

Backup-ul stă pe același server; copiază-l periodic și în altă parte (de
exemplu Contabo Object Storage sau calculatorul tău), altfel nu te protejează
dacă se strică VPS-ul.

Restaurare dintr-un backup:

```bash
gunzip -c backups/seo-AAAALLZZ-HHMM.sql.gz | docker compose exec -T postgres psql -U seo seo
```

## 9. Actualizări

După ce un PR intră în `main`:

```bash
cd ~/seo-platform
./deploy/update.sh
```

## Comenzi utile

| Ce vrei | Comanda |
| --- | --- |
| Cât am cheltuit pe date azi și luna asta | `docker compose exec app php artisan seo:spend` |
| Log-urile aplicației | `docker compose logs -f app` |
| Repornire | `docker compose restart` |
| Oprire | `docker compose down` (datele rămân în volume) |
