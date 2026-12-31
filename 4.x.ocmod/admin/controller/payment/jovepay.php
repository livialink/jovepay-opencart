<?php
namespace Opencart\Admin\Controller\Extension\Jovepay4x\Payment;

class Jovepay extends \Opencart\System\Engine\Controller {
	private array $error = [];

	private const DEFAULT_TITLE = 'JOVEpay Crypto Payments';

	/** @var array<string, string> JOVEpay payment status => OpenCart order status name */
	private const DEFAULT_ORDER_STATUS_NAMES = [
		'finished'       => 'Processed',
		'partially_paid' => 'Voided',
		'confirming'     => 'Processing',
		'confirmed'      => 'Processing',
		'failed'         => 'Failed',
		'sending'        => 'Pending',
	];

	public function index(): void {
		$this->load->language('extension/jovepay4x/payment/jovepay');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/jovepay4x/payment/jovepay', 'user_token=' . $this->session->data['user_token'])
		];

		$separator = version_compare(VERSION, '4.0.2', '>=') ? '.' : '|';

		$data['save'] = $this->url->link('extension/jovepay4x/payment/jovepay' . $separator . 'save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment');

		$data['action'] = $data['save'];
		$data['cancel'] = $data['back'];
		$data['user_token'] = $this->session->data['user_token'];

		$title = $this->config->get('payment_jovepay_title');
		$data['payment_jovepay_title'] = ($title !== null && $title !== '') ? $title : self::DEFAULT_TITLE;
		$data['payment_jovepay_mode'] = $this->config->get('payment_jovepay_mode');
		$data['payment_jovepay_theme'] = $this->config->get('payment_jovepay_theme');
		$data['payment_jovepay_api_key'] = $this->config->get('payment_jovepay_api_key');
		$data['payment_jovepay_ipn_secret'] = $this->config->get('payment_jovepay_ipn_secret');
		$data['payment_jovepay_email'] = $this->config->get('payment_jovepay_email');
		$data['payment_jovepay_status'] = $this->config->get('payment_jovepay_status');
		$data['payment_jovepay_sort_order'] = $this->config->get('payment_jovepay_sort_order');

		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();
		$fallback = $this->config->get('config_order_status_id');

		foreach (self::DEFAULT_ORDER_STATUS_NAMES as $jovepay_status => $default_name) {
			$key = 'payment_jovepay_' . $jovepay_status . '_status_id';
			$configured = $this->config->get($key);
			$data[$key] = $configured ?: $this->getOrderStatusIdByName($data['order_statuses'], $default_name, $fallback);
		}

		$data['error_warning'] = '';
		$data['error_api_key'] = '';
		$data['error_ipn_secret'] = '';
		$data['error_title'] = '';

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/jovepay4x/payment/jovepay', $data));
	}

	public function save(): void {
		$this->load->language('extension/jovepay4x/payment/jovepay');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/jovepay4x/payment/jovepay')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		if (trim($this->request->post['payment_jovepay_api_key'] ?? '') === '') {
			$json['error']['api_key'] = $this->language->get('error_api_key');
		}

		if (trim($this->request->post['payment_jovepay_ipn_secret'] ?? '') === '') {
			$json['error']['ipn_secret'] = $this->language->get('error_ipn_secret');
		}

		if (empty($this->request->post['payment_jovepay_title'])) {
			$json['error']['title'] = $this->language->get('error_title');
		}

		if (!$json) {
			$this->load->model('setting/setting');
			$this->model_setting_setting->editSetting('payment_jovepay', $this->request->post);
			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function install(): void {
		$this->load->model('setting/setting');
		$this->load->model('localisation/order_status');

		$order_statuses = $this->model_localisation_order_status->getOrderStatuses();
		$fallback = $this->config->get('config_order_status_id');

		$settings = [
			'payment_jovepay_title' => self::DEFAULT_TITLE,
		];

		foreach (self::DEFAULT_ORDER_STATUS_NAMES as $jovepay_status => $name) {
			$settings['payment_jovepay_' . $jovepay_status . '_status_id'] = $this->getOrderStatusIdByName($order_statuses, $name, $fallback);
		}

		$this->model_setting_setting->editSetting('payment_jovepay', $settings);
	}

	private function getOrderStatusIdByName(array $order_statuses, string $name, $fallback) {
		foreach ($order_statuses as $order_status) {
			if (strcasecmp($order_status['name'], $name) === 0) {
				return $order_status['order_status_id'];
			}
		}

		return $fallback;
	}
}
