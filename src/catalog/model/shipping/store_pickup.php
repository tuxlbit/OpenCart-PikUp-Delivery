<?php
/**
 * Ritiro in Sede - metodo di spedizione per il ritiro presso il punto vendita
 *
 * @package    OpenCart ITALIA
 * @author     OpenCart ITALIA by SOLOSOLUZIONI
 * @copyright  Copyright (c) 2026 OpenCart ITALIA by SOLOSOLUZIONI
 * @license    GNU General Public License v3.0
 * @link       https://www.opencartitalia.it
 * @link       https://www.solosoluzioni.it
 */
namespace Opencart\Catalog\Model\Extension\StorePickup\Shipping;
/**
 * Class StorePickup
 *
 * Richiamabile con $this->load->model('extension/store_pickup/shipping/store_pickup');
 *
 * @package Opencart\Catalog\Model\Extension\StorePickup\Shipping
 */
class StorePickup extends \Opencart\System\Engine\Model {
	/**
	 * Get Quote
	 *
	 * @param array<string, mixed> $address array of data
	 *
	 * @return array<string, mixed>
	 */
	public function getQuote(array $address): array {
		$this->load->language('extension/store_pickup/shipping/store_pickup');

		// Geo zone
		$this->load->model('localisation/geo_zone');

		$geo_zone_id = (int)$this->config->get('shipping_store_pickup_geo_zone_id');

		if ($geo_zone_id) {
			$status = (bool)$this->model_localisation_geo_zone->getGeoZone($geo_zone_id, (int)($address['country_id'] ?? 0), (int)($address['zone_id'] ?? 0));
		} else {
			$status = true;
		}

		if (!$status) {
			return [];
		}

		$cost = $this->getCost();

		$tax_class_id = $cost > 0 ? (int)$this->config->get('shipping_store_pickup_tax_class_id') : 0;

		// Titolo del metodo: valore per lingua, con ripiego sul file di lingua
		$title = $this->getTranslation($this->config->get('shipping_store_pickup_title'));

		if ($title === '') {
			$title = $this->language->get('text_description');
		}

		$name = $title;

		// Opzionale: indirizzo in linea nel nome del metodo (utile con temi che non
		// supportano il riquadro informativo iniettato dall'evento)
		if ($this->config->get('shipping_store_pickup_show_address')) {
			$line = $this->getAddressLine();

			if ($line !== '') {
				$name .= ' (' . $line . ')';
			}
		}

		$quote_data = [];

		$quote_data['store_pickup'] = [
			'code'         => 'store_pickup.store_pickup',
			'name'         => $name,
			'cost'         => $cost,
			'tax_class_id' => $tax_class_id,
			'text'         => $this->currency->format($this->tax->calculate($cost, $tax_class_id, $this->config->get('config_tax')), $this->session->data['currency'])
		];

		return [
			'code'       => 'store_pickup',
			'name'       => $this->language->get('heading_title'),
			'quote'      => $quote_data,
			'sort_order' => $this->config->get('shipping_store_pickup_sort_order'),
			'error'      => false
		];
	}

	/**
	 * Get Cost
	 *
	 * Costo del ritiro: 0 se il ritiro e' sempre gratuito o se il subtotale del
	 * carrello raggiunge la soglia di gratuita'.
	 *
	 * @return float
	 */
	public function getCost(): float {
		if ($this->config->get('shipping_store_pickup_free')) {
			return 0.00;
		}

		$free_over = (float)$this->config->get('shipping_store_pickup_free_over');

		if ($free_over > 0 && $this->cart->getSubTotal() >= $free_over) {
			return 0.00;
		}

		return (float)$this->config->get('shipping_store_pickup_cost');
	}

	/**
	 * Get Address Line
	 *
	 * Indirizzo del punto di ritiro su una sola riga.
	 *
	 * @return string
	 */
	public function getAddressLine(): string {
		$parts = [];

		foreach (['address', 'postcode', 'city'] as $key) {
			$value = trim((string)$this->config->get('shipping_store_pickup_' . $key));

			if ($value !== '') {
				$parts[] = $value;
			}
		}

		$zone = trim((string)$this->config->get('shipping_store_pickup_zone'));

		$line = implode(' ', $parts);

		if ($zone !== '') {
			$line .= ' (' . $zone . ')';
		}

		return trim($line);
	}

	/**
	 * Get Translation
	 *
	 * Restituisce il valore della lingua corrente da un'impostazione multilingua.
	 *
	 * @param mixed $setting
	 *
	 * @return string
	 */
	private function getTranslation($setting): string {
		$language_id = (int)$this->config->get('config_language_id');

		if (is_array($setting)) {
			return isset($setting[$language_id]) ? trim((string)$setting[$language_id]) : '';
		}

		return trim((string)$setting);
	}
}
