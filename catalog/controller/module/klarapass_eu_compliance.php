<?php
namespace Opencart\Catalog\Controller\Extension\KlarapassEuCompliance\Module;

class KlarapassEuCompliance extends \Opencart\System\Engine\Controller {
	public function index(): string {
		if (!$this->config->get('module_klarapass_eu_compliance_status')) {
			return '';
		}

		$data = $this->buildTemplateData();
		if (!$data['has_content']) {
			return '';
		}

		return $this->load->view('extension/klarapass_eu_compliance/module/klarapass_eu_compliance', $data);
	}

	public function onFooterAfter(string &$route, array &$args, mixed &$output): void {
		if (!is_string($output) || $output === '') {
			return;
		}
		if (!$this->config->get('module_klarapass_eu_compliance_status')) {
			return;
		}
		if (!$this->config->get('module_klarapass_eu_compliance_show_badge')) {
			return;
		}

		$data = $this->buildTemplateData();
		if (!$data['has_content']) {
			return;
		}

		$badgeHtml = $this->load->view('extension/klarapass_eu_compliance/module/klarapass_eu_compliance_badge', $data);

		$pos = stripos($output, '</body>');
		if ($pos !== false) {
			$output = substr($output, 0, $pos) . $badgeHtml . substr($output, $pos);
		} else {
			$output .= $badgeHtml;
		}
	}

	private function buildTemplateData(): array {
		$this->load->language('extension/klarapass_eu_compliance/module/klarapass_eu_compliance');

		$manufacturerName = trim((string)$this->config->get('module_klarapass_eu_compliance_manufacturer_name'));
		$manufacturerAddress = trim((string)$this->config->get('module_klarapass_eu_compliance_manufacturer_address'));
		$manufacturerEmail = trim((string)$this->config->get('module_klarapass_eu_compliance_manufacturer_email'));
		$euRepName = trim((string)$this->config->get('module_klarapass_eu_compliance_eu_rep_name'));
		$euRepAddress = trim((string)$this->config->get('module_klarapass_eu_compliance_eu_rep_address'));
		$euRepEmail = trim((string)$this->config->get('module_klarapass_eu_compliance_eu_rep_email'));
		$safetyWarning = trim((string)$this->config->get('module_klarapass_eu_compliance_safety_warning'));
		$showTriman = (bool)$this->config->get('module_klarapass_eu_compliance_show_triman');
		$withdrawalUrl = $this->sanitizeHttpUrl((string)$this->config->get('module_klarapass_eu_compliance_withdrawal_url'));
		$passportUrl = $this->sanitizeHttpUrl((string)$this->config->get('module_klarapass_eu_compliance_passport_url'));

		$position = (string)$this->config->get('module_klarapass_eu_compliance_badge_position') === 'bottom-right'
			? 'bottom-right'
			: 'bottom-left';
		$language = (string)($this->config->get('module_klarapass_eu_compliance_language') ?: 'auto');

		$hasContent = (
			$manufacturerName !== '' ||
			$manufacturerAddress !== '' ||
			$manufacturerEmail !== '' ||
			$euRepName !== '' ||
			$safetyWarning !== '' ||
			$showTriman ||
			$withdrawalUrl !== '' ||
			$passportUrl !== ''
		);

		return [
			'has_content'          => $hasContent,
			'badge_position'       => $position,
			'language_setting'     => $language,
			'manufacturer_name'    => $manufacturerName,
			'manufacturer_address' => $manufacturerAddress,
			'manufacturer_email'   => $manufacturerEmail,
			'manufacturer_is_url'  => $this->sanitizeHttpUrl($manufacturerEmail) !== '',
			'manufacturer_is_mail' => filter_var($manufacturerEmail, FILTER_VALIDATE_EMAIL) !== false,
			'eu_rep_name'          => $euRepName,
			'eu_rep_address'       => $euRepAddress,
			'eu_rep_email'         => $euRepEmail,
			'eu_rep_is_url'        => $this->sanitizeHttpUrl($euRepEmail) !== '',
			'eu_rep_is_mail'       => filter_var($euRepEmail, FILTER_VALIDATE_EMAIL) !== false,
			'safety_warning'       => $safetyWarning,
			'show_triman'          => $showTriman,
			'withdrawal_url'       => $withdrawalUrl,
			'passport_url'         => $passportUrl,
			'heading_title'        => $this->language->get('heading_title'),
			'text_regulation'      => $this->language->get('text_regulation'),
			'text_manufacturer'    => $this->language->get('text_manufacturer'),
			'text_eu_rep'          => $this->language->get('text_eu_rep'),
			'text_safety'          => $this->language->get('text_safety'),
			'text_triman'          => $this->language->get('text_triman'),
			'text_triman_body'     => $this->language->get('text_triman_body'),
			'text_withdrawal'      => $this->language->get('text_withdrawal'),
			'text_passport'        => $this->language->get('text_passport'),
		];
	}

	private function sanitizeHttpUrl(string $raw): string {
		$trimmed = trim($raw);
		if ($trimmed === '' || !filter_var($trimmed, FILTER_VALIDATE_URL)) {
			return '';
		}
		$scheme = strtolower((string)parse_url($trimmed, PHP_URL_SCHEME));
		return ($scheme === 'https' || $scheme === 'http') ? $trimmed : '';
	}
}
