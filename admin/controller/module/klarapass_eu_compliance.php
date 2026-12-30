<?php
namespace Opencart\Admin\Controller\Extension\KlarapassEuCompliance\Module;

class KlarapassEuCompliance extends \Opencart\System\Engine\Controller {
	private const EVENT_CODE = 'klarapass_eu_compliance_footer';

	public function index(): void {
		$this->load->language('extension/klarapass_eu_compliance/module/klarapass_eu_compliance');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/klarapass_eu_compliance/module/klarapass_eu_compliance', 'user_token=' . $this->session->data['user_token'])
		];

		$separator = version_compare(VERSION, '4.0.2.0', '>=') ? '.' : '|';

		$data['save'] = $this->url->link(
			'extension/klarapass_eu_compliance/module/klarapass_eu_compliance' . $separator . 'save',
			'user_token=' . $this->session->data['user_token']
		);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');

		$data['module_klarapass_eu_compliance_status'] = (int)$this->config->get('module_klarapass_eu_compliance_status');
		$data['module_klarapass_eu_compliance_show_badge'] = $this->config->has('module_klarapass_eu_compliance_show_badge')
			? (int)$this->config->get('module_klarapass_eu_compliance_show_badge')
			: 1;
		$data['module_klarapass_eu_compliance_badge_position'] = (string)($this->config->get('module_klarapass_eu_compliance_badge_position') ?: 'bottom-left');
		$data['module_klarapass_eu_compliance_language'] = (string)($this->config->get('module_klarapass_eu_compliance_language') ?: 'auto');
		$data['module_klarapass_eu_compliance_manufacturer_name'] = (string)($this->config->get('module_klarapass_eu_compliance_manufacturer_name') ?: '');
		$data['module_klarapass_eu_compliance_manufacturer_address'] = (string)($this->config->get('module_klarapass_eu_compliance_manufacturer_address') ?: '');
		$data['module_klarapass_eu_compliance_manufacturer_email'] = (string)($this->config->get('module_klarapass_eu_compliance_manufacturer_email') ?: '');
		$data['module_klarapass_eu_compliance_eu_rep_name'] = (string)($this->config->get('module_klarapass_eu_compliance_eu_rep_name') ?: '');
		$data['module_klarapass_eu_compliance_eu_rep_address'] = (string)($this->config->get('module_klarapass_eu_compliance_eu_rep_address') ?: '');
		$data['module_klarapass_eu_compliance_eu_rep_email'] = (string)($this->config->get('module_klarapass_eu_compliance_eu_rep_email') ?: '');
		$data['module_klarapass_eu_compliance_safety_warning'] = (string)($this->config->get('module_klarapass_eu_compliance_safety_warning') ?: 'CE compliant. Use only as intended and follow included care instructions. Keep packaging and small parts away from children under 3 years.');
		$data['module_klarapass_eu_compliance_show_triman'] = $this->config->has('module_klarapass_eu_compliance_show_triman')
			? (int)$this->config->get('module_klarapass_eu_compliance_show_triman')
			: 1;
		$data['module_klarapass_eu_compliance_withdrawal_url'] = (string)($this->config->get('module_klarapass_eu_compliance_withdrawal_url') ?: '');
		$data['module_klarapass_eu_compliance_passport_url'] = (string)($this->config->get('module_klarapass_eu_compliance_passport_url') ?: '');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/klarapass_eu_compliance/module/klarapass_eu_compliance', $data));
	}

	public function save(): void {
		$this->load->language('extension/klarapass_eu_compliance/module/klarapass_eu_compliance');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/klarapass_eu_compliance/module/klarapass_eu_compliance')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$post = $this->request->post;
		$status = !empty($post['module_klarapass_eu_compliance_status']) ? 1 : 0;
		$manufacturerName = trim((string)($post['module_klarapass_eu_compliance_manufacturer_name'] ?? ''));
		$manufacturerAddress = trim((string)($post['module_klarapass_eu_compliance_manufacturer_address'] ?? ''));
		$manufacturerEmail = trim((string)($post['module_klarapass_eu_compliance_manufacturer_email'] ?? ''));
		$withdrawalUrl = trim((string)($post['module_klarapass_eu_compliance_withdrawal_url'] ?? ''));
		$passportUrl = trim((string)($post['module_klarapass_eu_compliance_passport_url'] ?? ''));

		if ($status === 1) {
			if ($manufacturerName === '') {
				$json['error']['manufacturer_name'] = $this->language->get('error_manufacturer_name');
			}
			if ($manufacturerAddress === '') {
				$json['error']['manufacturer_address'] = $this->language->get('error_manufacturer_address');
			}
			if ($manufacturerEmail === '' || !$this->isValidContact($manufacturerEmail)) {
				$json['error']['manufacturer_email'] = $this->language->get('error_manufacturer_email');
			}
		}

		if ($withdrawalUrl !== '' && !$this->isValidHttpUrl($withdrawalUrl)) {
			$json['error']['withdrawal_url'] = $this->language->get('error_url');
		}

		if ($passportUrl !== '' && !$this->isValidHttpUrl($passportUrl)) {
			$json['error']['passport_url'] = $this->language->get('error_url');
		}

		if (!$json) {
			$position = ($post['module_klarapass_eu_compliance_badge_position'] ?? 'bottom-left') === 'bottom-right'
				? 'bottom-right'
				: 'bottom-left';

			$allowedLanguages = ['auto', 'en', 'de', 'fr', 'es', 'it', 'tr'];
			$language = (string)($post['module_klarapass_eu_compliance_language'] ?? 'auto');
			if (!in_array($language, $allowedLanguages, true)) {
				$language = 'auto';
			}

			$settings = [
				'module_klarapass_eu_compliance_status'               => $status,
				'module_klarapass_eu_compliance_show_badge'           => !empty($post['module_klarapass_eu_compliance_show_badge']) ? 1 : 0,
				'module_klarapass_eu_compliance_badge_position'       => $position,
				'module_klarapass_eu_compliance_language'             => $language,
				'module_klarapass_eu_compliance_manufacturer_name'    => $manufacturerName,
				'module_klarapass_eu_compliance_manufacturer_address' => $manufacturerAddress,
				'module_klarapass_eu_compliance_manufacturer_email'   => $manufacturerEmail,
				'module_klarapass_eu_compliance_eu_rep_name'          => trim((string)($post['module_klarapass_eu_compliance_eu_rep_name'] ?? '')),
				'module_klarapass_eu_compliance_eu_rep_address'       => trim((string)($post['module_klarapass_eu_compliance_eu_rep_address'] ?? '')),
				'module_klarapass_eu_compliance_eu_rep_email'         => trim((string)($post['module_klarapass_eu_compliance_eu_rep_email'] ?? '')),
				'module_klarapass_eu_compliance_safety_warning'       => trim((string)($post['module_klarapass_eu_compliance_safety_warning'] ?? '')),
				'module_klarapass_eu_compliance_show_triman'          => !empty($post['module_klarapass_eu_compliance_show_triman']) ? 1 : 0,
				'module_klarapass_eu_compliance_withdrawal_url'       => $withdrawalUrl,
				'module_klarapass_eu_compliance_passport_url'         => $passportUrl,
			];

			$this->load->model('setting/setting');
			$this->model_setting_setting->editSetting('module_klarapass_eu_compliance', $settings);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function install(): void {
		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode(self::EVENT_CODE);

		$separator = version_compare(VERSION, '4.0.2.0', '>=') ? '.' : '|';

		$eventData = [
			'code'        => self::EVENT_CODE,
			'description' => 'Inject KlaraPass EU GPSR Compliance zero-cookie Shadow DOM badge before storefront footer close.',
			'trigger'     => 'catalog/view/common/footer/after',
			'action'      => 'extension/klarapass_eu_compliance/module/klarapass_eu_compliance' . $separator . 'onFooterAfter',
			'status'      => 1,
			'sort_order'  => 1
		];

		if (version_compare(VERSION, '4.0.1.0', '>=')) {
			$this->model_setting_event->addEvent($eventData);
		} else {
			$this->model_setting_event->addEvent(
				$eventData['code'],
				$eventData['description'],
				$eventData['trigger'],
				$eventData['action'],
				(bool)$eventData['status'],
				(int)$eventData['sort_order']
			);
		}
	}

	public function uninstall(): void {
		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode(self::EVENT_CODE);

		$this->load->model('setting/setting');
		$this->model_setting_setting->deleteSetting('module_klarapass_eu_compliance');
	}

	private function isValidHttpUrl(string $url): bool {
		if (!filter_var($url, FILTER_VALIDATE_URL)) {
			return false;
		}
		$scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
		return $scheme === 'https' || $scheme === 'http';
	}

	private function isValidContact(string $value): bool {
		if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
			return true;
		}
		return $this->isValidHttpUrl($value);
	}
}
