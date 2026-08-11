# Ritiro in Sede — OpenCart ITALIA

[![OpenCart](https://img.shields.io/badge/OpenCart-4.x-1e88e5)](https://www.opencart.com/)
[![Licenza](https://img.shields.io/badge/licenza-GPL--3.0-green)](LICENSE)
[![Versione](https://img.shields.io/badge/versione-1.0.0-blue)](CHANGELOG.md)

Metodo di spedizione per il **ritiro della merce presso la sede del negozio**.
Il cliente sceglie "Ritiro in sede" in checkout e vede subito **dove** andare, **quando** è
aperto e **quanto** costa il ritiro.

Sviluppato da **OpenCart ITALIA by SOLOSOLUZIONI** — [opencartitalia.it](https://www.opencartitalia.it)
· [solosoluzioni.it](https://www.solosoluzioni.it)

---

## Caratteristiche

- Si installa tra i **sistemi di spedizione** di OpenCart, accanto a Tariffa fissa, Peso, ecc.
- **Indirizzo del punto di ritiro** con campi separati: nome sede, via e civico, CAP, città,
  provincia, nazione, telefono, e-mail e link alla mappa.
- **Orari di apertura settimanali** su griglia 7 giorni × (mattino / pomeriggio), con casella
  "Chiuso" per ciascun giorno.
- **Note per il cliente** e **titolo del metodo** multilingua (documento da esibire, tempi di
  preparazione, chiusure per ferie...).
- **Costo del ritiro** flessibile: sempre gratuito, costo fisso, oppure gratuito oltre una soglia
  di subtotale — con classe fiscale e Geo Zone come gli altri metodi core.
- **Riquadro informativo in checkout** con tutti i dati di ritiro, mostrato sotto la voce
  selezionabile nella finestra di scelta della spedizione.
- Il **nome del metodo salvato nell'ordine resta testo semplice**: e-mail, fatture e storico
  ordini non contengono markup.
- Pulsante **Compila con i dati del negozio** per popolare i campi dalle impostazioni di OpenCart.
- Riquadro **Assistenza OpenCart ITALIA** nel pannello di configurazione.
- Lingue incluse: **italiano** e **inglese**.

## Requisiti

- OpenCart **4.x** (sviluppato e testato su 4.1.0.3)
- PHP 8.1+

## Installazione

1. Scarica `store_pickup.ocmod.zip` dalla
   [pagina delle release](https://github.com/tuxlbit/OpenCart-PikUp-Delivery/releases)
   oppure dalla cartella [`dist/`](dist/).
2. Amministrazione → **Estensioni → Programma di installazione** → carica lo zip e premi **+**.
3. Amministrazione → **Estensioni → Estensioni → Spedizioni**: trova *Ritiro in Sede* e premi **+**.
4. Premi la matita per aprire la configurazione, compila indirizzo e orari, imposta
   **Stato = attivo** e salva.

> Il passaggio 2 non è saltabile: OpenCart 4 registra autoloader, lingue e template leggendo la
> tabella `oc_extension_install`. Copiare a mano la cartella in `extension/` non basta.
>
> Il passaggio 3 registra anche l'evento che mostra il riquadro informativo in checkout.

**Non rinominare lo zip.** Il nome del file determina la cartella creata dentro `extension/`
(`store_pickup`), da cui dipendono namespace e rotte.

### Disinstallazione

Estensioni → Spedizioni → **−** sul modulo (rimuove impostazioni ed evento), poi
Programma di installazione → **−** per rimuovere i file.

### Aggiornamento

Il Programma di installazione rifiuta la rimozione dei file finché il modulo risulta installato
tra le Spedizioni. Per aggiornare conservando le impostazioni, sovrascrivi i file in
`extension/store_pickup/` e svuota `system/storage/cache/template/`.

## Configurazione

| Scheda | Contenuto |
|---|---|
| **Generale** | Stato, titolo del metodo (multilingua), Geo Zone, ordinamento, opzione *indirizzo nel nome del metodo* |
| **Punto di ritiro** | Nome sede, indirizzo, CAP, città, provincia, nazione, telefono, e-mail, link mappa, note multilingua |
| **Orari** | Griglia 7 giorni × mattino/pomeriggio, casella "Chiuso", interruttore per mostrare gli orari in checkout |
| **Costi** | Ritiro sempre gratuito, costo fisso, soglia "gratuito sopra X", classe fiscale |

### Come viene calcolato il costo

1. Se **Ritiro sempre gratuito** è attivo → costo 0.
2. Altrimenti, se la **soglia** è maggiore di zero e il subtotale del carrello la raggiunge → costo 0.
3. Altrimenti si applica il **costo fisso**, con la classe fiscale selezionata.

La classe fiscale viene applicata solo quando il costo è maggiore di zero.

## Struttura del repository

```
├── src/                                          sorgenti del modulo
│   ├── install.json
│   ├── admin/
│   │   ├── controller/shipping/store_pickup.php  configurazione, save, install, uninstall
│   │   ├── language/{it-it,en-gb}/shipping/
│   │   └── view/template/shipping/store_pickup.twig
│   └── catalog/
│       ├── controller/event/store_pickup.php     riquadro info in checkout
│       ├── model/shipping/store_pickup.php       getQuote e calcolo del costo
│       ├── language/{it-it,en-gb}/shipping/
│       └── view/template/shipping/info.twig
├── dist/store_pickup.ocmod.zip                   pacchetto installabile
├── build.sh                                      rigenera il pacchetto da src/
├── CHANGELOG.md
└── LICENSE                                       GPL-3.0
```

### Compilare il pacchetto

```bash
./build.sh          # crea dist/store_pickup.ocmod.zip
```

## Note tecniche

- **Codice estensione**: `store_pickup` → namespace `…\Extension\StorePickup\…`; impostazioni con
  prefisso `shipping_store_pickup_` in `oc_setting`.
- **Evento**: codice `store_pickup_checkout_info`, trigger
  `catalog/view/checkout/shipping_method/after`, azione
  `extension/store_pickup/event/store_pickup.info`. Registrato dal metodo `install()` del
  controller admin e rimosso da `uninstall()`.
- Il riquadro viene iniettato via jQuery nella finestra `#modal-shipping` del tema di default e,
  come ripiego, nei temi che stampano i metodi direttamente in pagina. Se un tema molto
  personalizzato non lo mostra, attiva *Generale → Indirizzo nel nome del metodo*.
- Gli orari sono salvati come array serializzato JSON in `shipping_store_pickup_hours`,
  7 righe con indice 0 = lunedì.

## Compatibilità con il modulo "Pickup From Store" del core

Il modulo core `pickup` di OpenCart resta indipendente: puoi tenerli entrambi installati, ma per
evitare due voci simili in checkout conviene disattivare quello core.

## Assistenza

Supporto, personalizzazioni e installazione: [www.opencartitalia.it](https://www.opencartitalia.it)

## Licenza

[GNU General Public License v3.0](LICENSE) — coerente con la licenza di OpenCart.

---

<sub>Copyright © 2026 OpenCart ITALIA by SOLOSOLUZIONI</sub>
