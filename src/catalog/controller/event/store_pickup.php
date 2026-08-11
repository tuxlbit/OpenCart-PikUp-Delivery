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
namespace Opencart\Catalog\Controller\Extension\StorePickup\Event;
/**
 * Class StorePickup
 *
 * Inietta il riquadro con indirizzo e orari del punto di ritiro nella finestra
 * di scelta del metodo di spedizione del checkout.
 *
 * @package Opencart\Catalog\Controller\Extension\StorePickup\Event
 */
class StorePickup extends \Opencart\System\Engine\Controller {
	/**
	 * Info
	 *
	 * Agganciato a: catalog/view/checkout/shipping_method/after
	 *
	 * @param string               $route
	 * @param array<string, mixed> $data
	 * @param string               $output
	 *
	 * @return void
	 */
	public function info(string &$route, array &$data, string &$output): void {
		if (!$this->config->get('shipping_store_pickup_status')) {
			return;
		}

		$this->load->language('extension/store_pickup/shipping/store_pickup');
		$this->load->model('extension/store_pickup/shipping/store_pickup');

		$model = $this->model_extension_store_pickup_shipping_store_pickup;

		$pickup = [];

		$pickup['code'] = 'store_pickup.store_pickup';
		$pickup['heading'] = $this->language->get('text_pickup_info');
		$pickup['store_name'] = trim((string)$this->config->get('shipping_store_pickup_store_name'));
		$pickup['address'] = $model->getAddressLine();
		$pickup['country'] = trim((string)$this->config->get('shipping_store_pickup_country'));
		$pickup['telephone'] = trim((string)$this->config->get('shipping_store_pickup_telephone'));
		$pickup['email'] = trim((string)$this->config->get('shipping_store_pickup_email'));
		$pickup['maps'] = trim((string)$this->config->get('shipping_store_pickup_maps'));
		$pickup['note'] = $this->getTranslation($this->config->get('shipping_store_pickup_note'));

		// Orari settimanali
		$pickup['hours'] = [];

		if ($this->config->get('shipping_store_pickup_show_hours') === null || $this->config->get('shipping_store_pickup_show_hours')) {
			$pickup['hours'] = $this->getHours();
		}

		// Costo del ritiro
		$cost = $model->getCost();

		$tax_class_id = $cost > 0 ? (int)$this->config->get('shipping_store_pickup_tax_class_id') : 0;

		if ($cost > 0) {
			$pickup['cost'] = sprintf($this->language->get('text_pickup_cost'), $this->currency->format($this->tax->calculate($cost, $tax_class_id, $this->config->get('config_tax')), $this->session->data['currency']));
		} else {
			$pickup['cost'] = $this->language->get('text_pickup_free');
		}

		// Soglia di gratuita' non ancora raggiunta
		$pickup['free_over'] = '';

		$free_over = (float)$this->config->get('shipping_store_pickup_free_over');

		if (!$this->config->get('shipping_store_pickup_free') && $free_over > 0 && $cost > 0) {
			$pickup['free_over'] = sprintf($this->language->get('text_pickup_free_over'), $this->currency->format($free_over, $this->session->data['currency']));
		}

		// Niente da mostrare: evitiamo di sporcare la pagina
		if ($pickup['address'] === '' && !$pickup['hours'] && $pickup['note'] === '') {
			return;
		}

		$output .= $this->load->view('extension/store_pickup/shipping/info', $pickup);
	}

	/**
	 * Get Hours
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function getHours(): array {
		$setting = $this->config->get('shipping_store_pickup_hours');

		if (!is_array($setting)) {
			return [];
		}

		$hours = [];

		$filled = false;

		for ($day = 0; $day < 7; $day++) {
			$row = isset($setting[$day]) && is_array($setting[$day]) ? $setting[$day] : [];

			$name = $this->language->get('text_day_' . ($day + 1));

			if (!empty($row['closed'])) {
				$hours[] = ['day' => $name, 'time' => $this->language->get('text_closed'), 'closed' => true];

				$filled = true;

				continue;
			}

			$ranges = [];

			foreach ([['open_am', 'close_am'], ['open_pm', 'close_pm']] as $pair) {
				$open = trim((string)($row[$pair[0]] ?? ''));
				$close = trim((string)($row[$pair[1]] ?? ''));

				if ($open !== '' && $close !== '') {
					$ranges[] = $open . ' - ' . $close;
				} elseif ($open !== '') {
					$ranges[] = $open;
				}
			}

			if ($ranges) {
				$hours[] = ['day' => $name, 'time' => implode(' / ', $ranges), 'closed' => false];

				$filled = true;
			} else {
				$hours[] = ['day' => $name, 'time' => $this->language->get('text_closed'), 'closed' => true];
			}
		}

		// Se non e' stato compilato nessun orario non mostriamo la tabella
		return $filled ? $hours : [];
	}

	/**
	 * Get Translation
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
