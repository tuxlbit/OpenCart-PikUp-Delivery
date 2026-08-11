# Changelog

Tutte le modifiche rilevanti a questo progetto sono documentate in questo file.
Il formato segue [Keep a Changelog](https://keepachangelog.com/it/1.1.0/) e il progetto
adotta il [Versionamento Semantico](https://semver.org/lang/it/).

## [1.0.0] - 2026-08-11

### Aggiunto

- Metodo di spedizione **Ritiro in Sede** (`store_pickup`) per OpenCart 4.x, in formato OCMOD.
- Pannello di amministrazione a quattro schede: Generale, Punto di ritiro, Orari, Costi.
- Indirizzo del punto di ritiro con campi separati (nome sede, via, CAP, città, provincia,
  nazione, telefono, e-mail, link alla mappa).
- Titolo del metodo e note per il cliente multilingua.
- Griglia degli orari di apertura su 7 giorni con fascia mattutina, fascia pomeridiana e
  casella "Chiuso" per ciascun giorno.
- Calcolo del costo: ritiro sempre gratuito, costo fisso, soglia "gratuito sopra X" sul
  subtotale del carrello, classe fiscale e Geo Zone.
- Riquadro informativo in checkout con indirizzo, orari, contatti, mappa, note e costo,
  iniettato tramite evento su `catalog/view/checkout/shipping_method/after`.
- Opzione "indirizzo nel nome del metodo" come ripiego per i temi personalizzati.
- Pulsante *Compila con i dati del negozio* nel pannello admin.
- Riquadro assistenza OpenCart ITALIA e credits nel pannello admin.
- Lingue incluse: italiano (it-it) e inglese (en-gb).

[1.0.0]: https://github.com/tuxlbit/OpenCart-PikUp-Delivery/releases/tag/v1.0.0
