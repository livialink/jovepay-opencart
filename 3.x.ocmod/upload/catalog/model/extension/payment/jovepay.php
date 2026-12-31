<?php
class ModelExtensionPaymentJovepay extends Model {
	public function getMethod($address, $total) {
		// Payments cannot be verified without the IPN secret.
		if (trim((string) $this->config->get('payment_jovepay_api_key')) === '' || trim((string) $this->config->get('payment_jovepay_ipn_secret')) === '') {
			return array();
		}

		$this->load->language('extension/payment/jovepay');
		$method_data = array(
			'code'       => 'jovepay',
			'title'      => $this->config->get('payment_jovepay_title') ? $this->config->get('payment_jovepay_title') : $this->language->get('text_title'),
			'terms'      => '',
			'sort_order' => $this->config->get('payment_jovepay_sort_order')
		);
		
		return $method_data;
	}
}
