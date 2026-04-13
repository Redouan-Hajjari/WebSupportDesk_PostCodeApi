# WebSupportDesk PostCodeApi (Magento 2)

Magento 2-module voor **Nederlandse postcode + huisnummer**-opzoekingen via **PDOK** (Locatieserver), inclusief checkout-integratie, optionele REST-API, testpagina en beheerinstellingen.

**Package:** `websupportdesk/module-postcodeapi`  
**Module:** `WebSupportDesk_PostCodeApi`

---

## Vereisten

- Magento 2.4.x (met Checkout, Directory, Store, Config)
- PHP 8.1+ (readonly properties; controleer je project)
- Uitgaande HTTPS naar `api.pdok.nl` (PDOK Locatieserver)

---

## Installatie

### Handmatig (app/code)

1. Kopieer de map `WebSupportDesk/PostCodeApi` naar `app/code/WebSupportDesk/PostCodeApi`.
2. Voer uit:

```bash
bin/magento module:enable WebSupportDesk_PostCodeApi
bin/magento setup:upgrade
bin/magento setup:di:compile   # productie
bin/magento cache:flush
```

### Via Composer (VCS)

Voeg de repository toe in de **root** `composer.json` van je Magento-project en require het pakket (pas URL/versie aan):

```json
"repositories": [
    {
        "type": "vcs",
        "url": "https://github.com/Redouan-Hajjari/WebSupportDesk_PostCodeApi.git"
    }
],
"require": {
    "websupportdesk/module-postcodeapi": "dev-main"
}
```

Daarna: `composer update websupportdesk/module-postcodeapi` en dezelfde `bin/magento`-stappen als hierboven.

---

## Configuratie (admin)

**Stores → Configuration → tab WebSupportDesk → Postcode API**

| Instelling | Betekenis |
|------------|-----------|
| **Enable module** | Uit = geen lookups, checkout gebruikt het standaard postcodeveld; demo en API geven een duidelijke “uit”-response. |
| **PDOK API** | **Online** = PDOK wordt aangeroepen. **Offline** = geen HTTP naar PDOK (handmatig adres / onderhoud). |
| **Test PDOK connection** | Controleert vanaf de server of PDOK bereikbaar is (los van de Offline-instelling). |

Instellingen zijn per **website** / **store view** te zetten waar Magento dat toestaat.

**Rechten:** onder *System → Permissions → Roles* moet de rol **Stores → Configuration** (en de resource *WebSupportDesk Postcode API*) hebben om deze sectie te zien.

---

## Checkout

- Bij verzendland **Nederland** verschijnt het blok **Postcode en huisnummer** (met optioneel huisnummertoevoeging en “handmatig invullen”).
- Adresregels en plaats worden gevuld vanuit PDOK waar mogelijk.
- Als de module uit staat of PDOK op **Offline** staat, gedraagt de checkout zich weer als de standaard Magento-postcodeflow voor NL.

Frontend-deploy (thema’s die geen `pub/static` delen):

```bash
bin/magento setup:static-content:deploy
```

---

## Storefront JSON (GET)

Zelfde lookup als in checkout, voor eigen integraties of tests:

- **URL:** `/wsdpostcode/index/lookup` (met basis-URL van de storefront)
- **Queryparameters:** `postcode`, `house_number`, `addition` (aliassen: `houseNumber`, `houseNumberAddition`)

Voorbeeld:

```text
GET /wsdpostcode/index/lookup?postcode=3011AA&house_number=1&addition=
```

Antwoord is JSON met o.a. `success`, `address` (straat, plaats, provincie, …), `response_code`, `request_url`.

---

## Demo / testpagina

- **Route:** `wsdpostcode/index/index`  
- **URL-voorbeeld:** `https://jouw-domein.nl/wsdpostcode/index/index`

Alleen bedoeld als test/demo; beperk toegang op productie (bijv. IP, basic auth of module uit in productie).

---

## REST Web API

- **Endpoint:** `GET /V1/websupportdesk/postcode/lookup`
- **Service:** `PostcodeLookupInterface::lookup(postcode, houseNumber, houseNumberAddition)`

De route staat momenteel op resource **`anonymous`** (publiek aanroepbaar). Overweeg voor productie:

- een eigen integratie-token / OAuth, of  
- de route te beperken / te verwijderen als je alleen de storefront-URL gebruikt.

---

## Cron

- **Job:** `websupportdesk_postcodeapi_lookup`  
- **Schema:** elke 5 minuten (`*/5 * * * *`)  
- Voert test-lookups uit **alleen** als de module actief is en PDOK op **Online** staat (geen onnodige PDOK-traffic bij uit/offline).

---

## Database

Er is een **schema patch** die de oude logtabel `wsd_postcodeapi_lookup` verwijdert als die nog bestaat (na `setup:upgrade`). Er wordt niet meer naar de database gelogd bij normale lookups.

---

## Technische structuur (kort)

| Onderdeel | Rol |
|-----------|-----|
| `Model/PostcodeLookup.php` | PDOK-aanroep, parsing, config-checks |
| `Model/Config.php` | Leest admin-config (enabled / api-modus) |
| `Model/PdokConnectivityChecker.php` | Admin “Test PDOK” |
| `Model/Checkout/ConfigProvider.php` | `lookupUrl`, `lookupActive`, regio-kaart voor checkout JS |
| `view/frontend/web/js/view/checkout/postcode-lookup.js` | Checkout UI-gedrag |
| `etc/adminhtml/system.xml` | Admin-instellingen |

---

## Licentie

OSL-3.0 / AFL-3.0 (zie `composer.json`).

---

## Auteur / repository

Redouan Hajjari — [WebSupportDesk_PostCodeApi op GitHub](https://github.com/Redouan-Hajjari/WebSupportDesk_PostCodeApi)

---

## Donatie

Vind je deze module nuttig? Een vrijwillige bijdrage is welkom:

| | |
|---|---|
| **IBAN** | NL12 BUNQ 2150 2834 33 |
| **Ten name van** | R.Hajjari |

Bedankt voor je steun.
