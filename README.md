# apartman-events

Ručno održavani statični feedovi javnih događanja po regijama, za `distasol/apartman-core` (`apartman.events`).
Poslužuje se kao statična stranica (npr. `events.example.net`); jezgra klijenta ga dohvaća na serveru, a ne iz preglednika.

## Struktura

```
public/              <- document root na serveru (Ploi "web directory"); samo ovo se poslužuje
  zagreb/
    events.json        feed regije (ime mape = "region" u datoteci = apartman.events.region u klijentu)
    events.example.json  predložak sa svim poljima
    img/               fotografije (samo one s dopuštenjem + navedenim autorom/izvorom)
  <nova-regija>/events.json
```

Nova regija = nova mapa u `public/` s `events.json` (`"region"` jednak imenu mape). Klijent bira regiju u configu:

```php
'events' => [
    'enabled' => true,
    'feed_base' => 'https://events.example.net',  // -> https://events.example.net/zagreb/events.json
    'region' => 'zagreb',
    'images' => false,   // true samo za izvore s pisanom suglasnošću za fotografije
],
```

## Unos događaja

Kopiraj unos iz `events.example.json`. Obavezno: `title`, `start` (YYYY-MM-DD), `url` (poveznica na izvornu stranicu), `source` (naziv izvora). Neobavezno: `end`, `venue`, `summary` (kratko, do ~240 znakova), `image`. Tekstovi mogu biti običan string ili po jeziku (`{"hr": "...", "en": "..."}`). Unos s `"public": false` se ne prikazuje.

- **Samo kratke činjenice** vlastitim riječima ili skraćeno iz izvora, bez izmjene činjenica. Uvijek link i naziv izvora.
- **Fotografije** samo ako imaš dopuštenje. Obavezan `image.credit` (npr. "Fotografija iz arhive TZGZ-a"), `author` ako je poznat. Slika bez `credit` se nikad ne prikazuje. Datoteku stavi u `<regija>/img/`.
- Klijent prikazuje fotografije samo ako ima `events.images = true`. Dok nema dopuštenja, ostavi `images` isključen: sustav tada prikazuje samo tekst, datum i link, čak i ako feed ima slike.
- Bez slike se ništa ne prikazuje za sliku.

## Prije svakog pusha

```
php bin/check.php --stamp
```

Provjeri unose i postavi `updated_at`. Klijent skriva feed kojem je `updated_at` stariji od `max_age_days` (zadano 7 dana), pa feed treba osvježiti (ponovni `--stamp` + push) barem tjedno.
