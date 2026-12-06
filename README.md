# ByteBurger – Mesterremek 13. Hálózatos rendszergazda

A **MacMesterek** csapat vizsgaprojektje: egy fiktív gyorsétterem-lánc („ByteBurger")
webes arculata és vendég Wi-Fi hálózata. A projekt két, egymástól függetlenül is
működő részből áll.

> **Design rendszer:** 70% Starbucks + 30% Gemini (részletek lentebb).

---

## 📁 Projektfelépítés

```
byteburger/
├── github-pages/          # 1. leszállítandó: statikus weboldal
│   ├── index.html
│   ├── css/style.css
│   ├── js/menu-data.js    # étlap adatszerkezet (JS)
│   ├── js/app.js          # menü renderelés + localStorage kosár
│   └── images/placeholder.svg
│
├── raspberry-pi/          # 2. leszállítandó: PHP captive portál
│   ├── index.php          # főoldal + vendég portál + admin (egy fájl)
│   ├── config.php         # konstansok + admin jelszó hash + étlap (PHP tömb)
│   ├── functions.php      # sanitize, ipset parancsok, menü renderelés
│   └── assets/
│       ├── style.css      # közös Starbucks-domináns stílus
│       ├── app.js         # kosár + nézetváltás
│       └── images/placeholder.svg
│
└── README.md              # ez a fájl
```

---

## 🎨 Design rendszer (rövid összefoglaló)

| Szerep | Szín |
|---|---|
| Oldal vászon | `#f2f0eb` (krém) – soha nem tiszta fehér |
| Címek (h1) / márka | `#006241` (Starbucks Green) |
| Elsődleges CTA + lebegő kosár | `#00754A` (Green Accent) |
| Sötét sávok / lábléc | `#1E3932` (House Green) |
| Másodlagos dekor | `#2b5148` (Green Uplift) |
| Jutalom jelvény (csak „200★ item") | `#cba258` (Gold) |
| Admin belépés gomb (csak) | `#9dd2ff` (Gemini sky-blue) |

- **Betűtípus:** Inter (Google Fonts), `letter-spacing: -0.01em`.
  h1 = 24px/600/zöld, h2 = 24px/400/fekete.
- **Gombok:** `border-radius: 50px`, `transform: scale(0.95)` aktív állapotnál.
- **Kártyák:** `12px` sugár, kétrétegű árnyék
  `0 0 0.5px rgba(0,0,0,0.14), 0 1px 1px rgba(0,0,0,0.24)`.
- **Admin panelek (Gemini):** `20px`/`28px` sugár, levegős elrendezés.
- **Nincsenek színátmenetek** – csak tömör színblokkok.
- Színsáv-ritmus: krém hős → fehér tartalom → sötétzöld sáv → krém rendelés → sötétzöld lábléc.

---

## 1. leszállítandó – Statikus weboldal (GitHub Pages)

Tisztán statikus, nincs backend. Tartalmazza a teljes főoldalt
(hős, Rólunk, menü, rendelés), a menüt a `js/menu-data.js`-ből dinamikusan rendereli,
a kosarat pedig a böngésző `localStorage`-ában tárolja (`byteburger_cart` kulcs).

### Telepítés GitHub Pages-re

1. Hozz létre egy új repót (pl. `byteburger`).
2. Töltsd fel a `github-pages/` mappa **tartalmát** a repó gyökerébe
   (`index.html`, `css/`, `js/`, `images/`).
3. A repó beállításainál: **Settings → Pages → Source → Deploy from a branch**,
   válaszd a `main` ágat és a `/ (root)` mappát, majd ments.
4. Pár perc múlva elérhető lesz:
   `https://<felhasználónév>.github.io/byteburger/`

> Megjegyzés: a menü képei relatív útvonalat használnak (`images/*.jpg`).
> Ha nincs feltöltve valódi kép, az `onerror` kezelő automatikusan emojira vált.

---

## 2. leszállítandó – PHP captive portál (Raspberry Pi)

A portál **Raspbian + Apache2 + PHP** környezetben fut, és a vendég Wi-Fi
hálózat belépési pontjaként működik. Ugyanazt a főoldalt tartalmazza, mint a
statikus verzió, kiegészítve a **Vendég Portál** és az **Admin** nézettel.

### Nézetek (szegmentált vezérlő)

1. **Főoldal** – hős, Rólunk, menü (PHP ciklussal renderelve), rendelés.
2. **Vendég Portál** – a vendég IP-címe, használati feltételek és egy
   „Feltételek elfogadása és Csatlakozás" gomb.
3. **Admin** – jelszóval védett irányítópult.

### Telepítés lépésről lépésre

#### 1. Csomagok telepítése

```bash
sudo apt update
sudo apt install -y apache2 php libapache2-mod-php ipset
```

#### 2. Fájlok másolása

```bash
sudo mkdir -p /var/www/html/byteburger
sudo cp -r raspberry-pi/* /var/www/html/byteburger/
sudo chown -R www-data:www-data /var/www/html/byteburger
```

> A portál ekkor a `http://<raspberry_ip>/byteburger/index.php` címen érhető el.

#### 3. ipset halmaz létrehozása

```bash
sudo ipset create engedelyezett hash:ip
# (opcionális) hogy túlélje az újraindítást:
sudo sh -c 'ipset save engedelyezett > /etc/ipset.engedelyezett'
```

#### 4. sudoers beállítás a www-data felhasználónak

A PHP-nek jelszó nélkül kell tudnia futtatni az `ipset` parancsot:

```bash
sudo visudo -f /etc/sudoers.d/byteburger
```

Tartalom:

```
www-data ALL=(root) NOPASSWD: /usr/sbin/ipset
```

#### 5. iptables NAT-átirányítási szabályok

A vendég forgalmat a portálra irányítjuk, és csak az engedélyezett IP-ket
engedjük tovább az internetre:

```bash
# Feltételezés: a vendég Wi-Fi a wlan0 interfészen érkezik,
# a portál szerver IP-je pedig 192.168.10.1.

# Vendég HTTP forgalom átirányítása a portálra
sudo iptables -t nat -A PREROUTING -i wlan0 -p tcp --dport 80 \
  -j DNAT --to-destination 192.168.10.1:80

# Csak az engedélyezett IP-k mehetnek tovább
sudo iptables -A FORWARD -m set --match-set engedelyezett src -j ACCEPT
sudo iptables -A FORWARD -i wlan0 -j DROP

# A portál szerver saját forgalma mindig átmehet
sudo iptables -A INPUT -i wlan0 -d 192.168.10.1 -j ACCEPT
```

> A szabályok pontos illesztése a hálózatod topológiájától függ.
> Mentéshez: `sudo apt install iptables-persistent`, majd `sudo netfilter-persistent save`.

#### 6. Admin belépés

- **Demó jelszó: `AdminTest123`** 🔑
- A jelszó a `config.php`-ban van hardcoded
  (`password_hash('AdminTest123', PASSWORD_DEFAULT)`), ellenőrzése `password_verify`-vel történik.
- **Figyelem:** ez vizsgaprojekt, a jelszó szándékosan nyilvános.
  Valós telepítésnél mindenképp cseréld le erős jelszóra!

---

## 📦 Cisco Packet Tracer – funkcionális szimuláció

A Packet Tracer **nem tud valódi HTTP-átirányítást vagy PHP-t futtatni**,
ezért a portált ott csak **funkcionálisan** lehet szimulálni:

- A vendég VLAN forgalmát egy **ACL / router** irányítja a „portál szerver" felé.
- A „feltételek elfogadása" lépést egy **állapotgép** (pl. a portál szerveren
  futó egyszerű szabály) modellezi: elfogadás után a vendég IP-je felkerül egy
  engedélyező listára, és az ACL beengedi a forgalmat.
- A valódi `ipset`/`iptables` parancsok a Raspberry Pi-n futnak, Packet Tracerben
  ezeket egy **hálózati ACL** helyettesíti.

A szimuláció tehát a **folyamatot** (vendég → portál → elfogadás → engedélyezés)
mutatja be, nem a tényleges HTTP-átirányítást.

---

## 🍔 Menü adatok (nested options szerkezet)

A menü mindkét változatban **azonos**. Minden termék **egyetlen kártya**,
a méretek pedig az `options` tömbben vannak beágyazva:

- **Burgerek (10):** egy alapértelmezett `Normál` opcióval
  (ByteBurger Classic 1890 Ft … Mega Byte Burger 2990 Ft, „200★ item" jelvénnyel).
- **Sültkrumpli (1 kártya, 3 méret):** Kis / Közepes / Nagy – 590 / 790 / 990 Ft.
- **Édesburgonya (1 kártya, 2 méret):** Kis / Nagy – 790 / 1190 Ft.
- **Szószok (5):** egy-egy `Normál` opcióval – 190–250 Ft.
- **Italok (5 kártya × 3 méret):** 0,3l / 0,5l / 0,75l.

Példa a szerkezetre:

```json
{
  "id": "drink-cola",
  "name": "Kóla",
  "category": "drink",
  "description": "Klasszikus, jól behűtött szénsavas üdítő.",
  "image": "images/drink-cola.jpg",
  "options": [
    { "id": "drink-cola-03",  "name": "0,3l",  "price": 490 },
    { "id": "drink-cola-05",  "name": "0,5l",  "price": 590 },
    { "id": "drink-cola-075", "name": "0,75l", "price": 690 }
  ]
}
```

### 🖥️ Kioszk-stílusú rendelés

A „Kosárba" gomb **nem** adja hozzá azonnal a tételt a kosárhoz. Helyette egy
modern, gyorséttermi önkiszolgáló kioszkra hasonlító **modál** nyílik meg:

- félig átlátszó sötét háttér (opacity + `translateY` átmenet),
- termékkép / név / leírás,
- méretválasztó (pill gombok, zöld kiemeléssel),
- mennyiség-léptető `[ − ] 1 [ + ]`,
- valós idejű ár (méret × mennyiség),
- „Hozzáadás a kosárhoz (X Ft)" gomb.

A megerősítés után a tétel a megadott mérettel és mennyiséggel kerül a
`localStorage` kosárba (`byteburger_cart`), és a lebegő kosár gomb számlálója frissül.

### 👥 Csapat (MacMesterek)

A „Rólunk" részhez tartozik a csapatszekció (krém vásznon fehér kártyák):

- **Lestyán Balázs** – Vezető Hálózati Mérnök
- **Erdővölgyi Bendegúz** – Rendszeradminisztrátor
- **Szabó Gergely** – IT Támogató / Tesztelő

---

## ⚠️ Biztonsági megjegyzések

- A projekt **oktatási célú**, a demó admin jelszó nyilvános.
- Éles környezetben: cseréld le a jelszót, korlátozd a sudoers szabályt,
  használj HTTPS-et és szűrd a bemeneteket (a `functions.php` már tartalmaz
  `htmlspecialchars`, `filter_var` és CSRF-védelmet).
