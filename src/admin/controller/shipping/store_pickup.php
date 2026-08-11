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
namespace Opencart\Admin\Controller\Extension\StorePickup\Shipping;
/**
 * Class StorePickup
 *
 * Pannello di configurazione del metodo di spedizione "Ritiro in sede".
 *
 * @package Opencart\Admin\Controller\Extension\StorePickup\Shipping
 */
class StorePickup extends \Opencart\System\Engine\Controller {
	/**
	 * Prefisso delle impostazioni salvate in oc_setting
	 *
	 * @var string
	 */
	private string $prefix = 'shipping_store_pickup';

	/**
	 * Codice dell'evento registrato in fase di installazione
	 *
	 * @var string
	 */
	private string $event_code = 'store_pickup_checkout_info';

	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/store_pickup/shipping/store_pickup');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=shipping')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/store_pickup/shipping/store_pickup', 'user_token=' . $this->session->data['user_token'])
		];

		$data['save'] = $this->url->link('extension/store_pickup/shipping/store_pickup.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=shipping');

		// Lingue del negozio (titolo e note sono multilingua)
		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		// Testi semplici
		$fields = ['store_name', 'address', 'postcode', 'city', 'zone', 'country', 'telephone', 'email', 'maps', 'cost', 'free_over', 'sort_order'];

		foreach ($fields as $field) {
			$data[$this->prefix . '_' . $field] = (string)$this->config->get($this->prefix . '_' . $field);
		}

		// Interruttori
		$data[$this->prefix . '_status'] = (bool)$this->config->get($this->prefix . '_status');
		$data[$this->prefix . '_free'] = (bool)$this->config->get($this->prefix . '_free');
		$data[$this->prefix . '_show_address'] = (bool)$this->config->get($this->prefix . '_show_address');
		$data[$this->prefix . '_show_hours'] = ($this->config->get($this->prefix . '_show_hours') === null) ? true : (bool)$this->config->get($this->prefix . '_show_hours');

		// Campi multilingua
		$title = $this->config->get($this->prefix . '_title');

		$data[$this->prefix . '_title'] = is_array($title) ? $title : [];

		$note = $this->config->get($this->prefix . '_note');

		$data[$this->prefix . '_note'] = is_array($note) ? $note : [];

		// Orari di apertura
		$data[$this->prefix . '_hours'] = $this->normalizeHours($this->config->get($this->prefix . '_hours'));

		$data['days'] = [
			$this->language->get('text_day_1'),
			$this->language->get('text_day_2'),
			$this->language->get('text_day_3'),
			$this->language->get('text_day_4'),
			$this->language->get('text_day_5'),
			$this->language->get('text_day_6'),
			$this->language->get('text_day_7')
		];

		// Classe fiscale
		$this->load->model('localisation/tax_class');

		$data[$this->prefix . '_tax_class_id'] = (int)$this->config->get($this->prefix . '_tax_class_id');
		$data['tax_classes'] = $this->model_localisation_tax_class->getTaxClasses();

		// Geo zone
		$this->load->model('localisation/geo_zone');

		$data[$this->prefix . '_geo_zone_id'] = (int)$this->config->get($this->prefix . '_geo_zone_id');
		$data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

		// Valuta di riferimento per i campi importo
		$data['currency_code'] = (string)$this->config->get('config_currency');

		// Dati del negozio per il pulsante "compila con i dati del negozio"
		$data['store'] = [
			'name'      => (string)$this->config->get('config_name'),
			'address'   => (string)$this->config->get('config_address'),
			'telephone' => (string)$this->config->get('config_telephone'),
			'email'     => (string)$this->config->get('config_email')
		];

		// Assistenza e credits
		$data['support_url'] = 'https://www.opencartitalia.it';
		$data['author_url'] = 'https://www.solosoluzioni.it';
		$data['module_version'] = '';

		$install_file = DIR_EXTENSION . 'store_pickup/install.json';

		if (is_file($install_file)) {
			$install_info = json_decode((string)file_get_contents($install_file), true);

			if (isset($install_info['version'])) {
				$data['module_version'] = (string)$install_info['version'];
			}
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/store_pickup/shipping/store_pickup', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('extension/store_pickup/shipping/store_pickup');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/store_pickup/shipping/store_pickup')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$post = $this->request->post;

		// Indirizzo: obbligatorio se il metodo e' attivo, altrimenti il cliente non sa dove andare
		$address = trim((string)($post[$this->prefix . '_address'] ?? ''));
		$city = trim((string)($post[$this->prefix . '_city'] ?? ''));

		if (!empty($post[$this->prefix . '_status'])) {
			if (oc_strlen($address) < 3 || oc_strlen($address) > 255) {
				$json['error']['address'] = $this->language->get('error_address');
			}

			if (oc_strlen($city) < 2 || oc_strlen($city) > 128) {
				$json['error']['city'] = $this->language->get('error_city');
			}
		}

		// Email di contatto della sede
		$email = trim((string)($post[$this->prefix . '_email'] ?? ''));

		if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$json['error']['email'] = $this->language->get('error_email');
		}

		// Link alla mappa
		$maps = trim((string)($post[$this->prefix . '_maps'] ?? ''));

		if ($maps !== '' && !preg_match('~^https?://~i', $maps)) {
			$json['error']['maps'] = $this->language->get('error_maps');
		}

		// Costo e soglia di gratuita'
		$cost = str_replace(',', '.', trim((string)($post[$this->prefix . '_cost'] ?? '')));

		if ($cost === '') {
			$cost = '0';
		}

		if (!is_numeric($cost) || (float)$cost < 0) {
			$json['error']['cost'] = $this->language->get('error_cost');
		}

		$free_over = str_replace(',', '.', trim((string)($post[$this->prefix . '_free_over'] ?? '')));

		if ($free_over === '') {
			$free_over = '0';
		}

		if (!is_numeric($free_over) || (float)$free_over < 0) {
			$json['error']['free_over'] = $this->language->get('error_free_over');
		}

		// Orari: accettiamo solo HH:MM (o vuoto)
		$hours = $this->normalizeHours($post[$this->prefix . '_hours'] ?? []);

		foreach ($hours as $day => $row) {
			if (!empty($row['closed'])) {
				continue;
			}

			foreach (['open_am', 'close_am', 'open_pm', 'close_pm'] as $key) {
				if ($row[$key] !== '' && !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $row[$key])) {
					$json['error']['hours_' . $day] = $this->language->get('error_hours');
				}
			}

			if (($row['open_am'] !== '' && $row['close_am'] !== '' && $row['close_am'] <= $row['open_am'])
				|| ($row['open_pm'] !== '' && $row['close_pm'] !== '' && $row['close_pm'] <= $row['open_pm'])) {
				$json['error']['hours_' . $day] = $this->language->get('error_hours_range');
			}
		}

		if (!$json) {
			$post[$this->prefix . '_address'] = $address;
			$post[$this->prefix . '_city'] = $city;
			$post[$this->prefix . '_email'] = $email;
			$post[$this->prefix . '_maps'] = $maps;
			$post[$this->prefix . '_cost'] = (float)$cost;
			$post[$this->prefix . '_free_over'] = (float)$free_over;
			$post[$this->prefix . '_hours'] = $hours;

			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting($this->prefix, $post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Install
	 *
	 * Registra l'evento che mostra i dati di ritiro nella scelta del metodo di spedizione.
	 *
	 * @return void
	 */
	public function install(): void {
		// Nota: nessun controllo su hasPermission(). Il metodo viene richiamato da
		// extension/shipping.install, che ha gia' verificato il permesso 'extension/shipping';
		// il permesso su questa estensione viene creato nella stessa richiesta, quindi
		// l'oggetto $this->user ne sarebbe ancora privo e l'evento non verrebbe registrato.
		$this->load->model('setting/event');

		// Evita duplicati in caso di reinstallazione
		$this->model_setting_event->deleteEventByCode($this->event_code);

		$this->model_setting_event->addEvent([
			'code'        => $this->event_code,
			'description' => 'Mostra indirizzo e orari del punto di ritiro nella scelta del metodo di spedizione.',
			'trigger'     => 'catalog/view/checkout/shipping_method/after',
			'action'      => 'extension/store_pickup/event/store_pickup.info',
			'status'      => 1,
			'sort_order'  => 1
		]);
	}

	/**
	 * Uninstall
	 *
	 * @return void
	 */
	public function uninstall(): void {
		// Le impostazioni vengono gia' rimosse dal core
		// (model/setting/extension::uninstall -> deleteSettingsByCode): qui basta l'evento.
		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode($this->event_code);
	}

	/**
	 * Normalize Hours
	 *
	 * Riporta gli orari a una struttura fissa di 7 giorni (0 = lunedi').
	 *
	 * @param mixed $hours
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function normalizeHours($hours): array {
		$normalized = [];

		for ($day = 0; $day < 7; $day++) {
			$row = (is_array($hours) && isset($hours[$day]) && is_array($hours[$day])) ? $hours[$day] : [];

			$normalized[$day] = [
				'closed'   => !empty($row['closed']) ? 1 : 0,
				'open_am'  => substr(trim((string)($row['open_am'] ?? '')), 0, 5),
				'close_am' => substr(trim((string)($row['close_am'] ?? '')), 0, 5),
				'open_pm'  => substr(trim((string)($row['open_pm'] ?? '')), 0, 5),
				'close_pm' => substr(trim((string)($row['close_pm'] ?? '')), 0, 5)
			];
		}

		return $normalized;
	}
}
