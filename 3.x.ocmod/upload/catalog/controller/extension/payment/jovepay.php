<?php
class ControllerExtensionPaymentJovepay extends Controller
{
	public function index()
	{
		$this->load->language('extension/payment/jovepay');

		$data['button_confirm'] = $this->language->get('button_confirm');

		$locale = explode('-', $this->config->get('config_language'))[0];

		$jovepay_adr = 'https://www.jovepay.com/pay/payment?locale=' . $locale . '&theme=' . $this->config->get('payment_jovepay_theme') . '&params=';

		$this->load->model('checkout/order');

		$order_info = $this->model_checkout_order->getOrder($this->session->data['order_id']);

		if ($order_info) {
			// jovepay.com Args
			$jovepay_args = array(
				'dataSource' => 'opencart',
				'orderId' => 'OC-' . $order_info['order_id'],
				'priceCurrency' => strtoupper($order_info['currency_code']),
				'priceAmount' => 0,
				'shipping' => 0,
				'tax' => 0,
				'apiKey' => $this->config->get('payment_jovepay_api_key'),
				'isTestnet' => $this->config->get('payment_jovepay_mode') !== '1',
				'customerName' => $order_info['payment_firstname'],
				'customerEmail' => $order_info['email'],
				'ipnCallbackUrl' => $this->url->link('extension/payment/jovepay/callback', '', true),
				'successUrl' => $this->url->link('extension/payment/jovepay/confirm', '&order_id=' . $order_info['order_id'], true),
				'cancelUrl' => $this->url->link('checkout/checkout', '', true),
				'products' => [],
			);

			$order_totals = $this->model_checkout_order->getOrderTotals($order_info['order_id']);

			foreach ($order_totals as $order_total) {
				if ($order_total['code'] == 'shipping') {
					$jovepay_args['shipping'] += $this->toOrderCurrency($order_total['value'], $order_info);
				} elseif ($order_total['code'] == 'tax') {
					$jovepay_args['tax'] += $this->toOrderCurrency($order_total['value'], $order_info);
				} elseif ($order_total['code'] == 'total') {
					$jovepay_args['priceAmount'] += $this->toOrderCurrency($order_total['value'], $order_info);
				}
			}

			foreach ($this->cart->getProducts() as $product) {
				$jovepay_args['products'][] = array(
					'name' => htmlspecialchars($product['name']),
					'quantity' => $product['quantity'],
					'price' => $this->toOrderCurrency($product['quantity'] * $product['price'], $order_info),
					'pricePerItem' => $this->toOrderCurrency($product['price'], $order_info),
				);
			}

			// Two decimals, as on the pay page, so that the API can rebuild the signed text.
			$jovepay_args['priceAmount'] = number_format($jovepay_args['priceAmount'], 2, '.', '');
			$jovepay_args['sig'] = $this->signCheckoutParams($jovepay_args);

			$jovepay_adr .= urlencode(base64_encode(json_encode($jovepay_args)));

			$data['jovepay_link'] = $jovepay_adr;
			$data['jovepay_logo'] = $this->config->get('config_url') . 'admin/view/image/payment/jovepay/logo.svg';
			$data['jovepay_coins'] = $this->getCheckoutCoinIcons();

			return $this->load->view('extension/payment/jovepay', $data);
		}
	}

	/**
	 * OpenCart keeps amounts in the shop's default currency. This gives the amount
	 * the customer sees, in the currency the order was placed in.
	 */
	private function toOrderCurrency($amount, array $order)
	{
		return (float) $this->currency->format((float) $amount, $order['currency_code'], (float) $order['currency_value'], false);
	}

	/**
	 * Signs the checkout parameters, so that a change made in the customer's
	 * browser can be detected: HMAC-SHA256, keyed with the IPN secret, of
	 * dataSource|apiKey|isTestnet|orderId|priceCurrency|priceAmount exactly as sent.
	 * isTestnet is written as "true" or "false".
	 */
	private function signCheckoutParams(array $params)
	{
		return hash_hmac('sha256', implode('|', [
			$params['dataSource'],
			trim((string) $params['apiKey']),
			$params['isTestnet'] ? 'true' : 'false',
			$params['orderId'],
			$params['priceCurrency'],
			$params['priceAmount'],
		]), trim((string) $this->config->get('payment_jovepay_ipn_secret')));
	}

	public function callback()
	{
		if (version_compare(phpversion(), '7.1', '>=')) {
			ini_set('serialize_precision', -1);
		}

		$this->load->model('checkout/order');
		try {
			$payload = $this->validateIpn();

			$this->successful_request($payload);
			$this->jsonResponse(200, ['status' => 'ok']);
		} catch (\RuntimeException $e) {
			$this->jsonResponse(
				$e->getCode() ?: 400,
				['error' => $e->getMessage()]
			);
		}
	}

	private function validateIpn(): array
	{
		// An empty key would let anyone compute a valid signature.
		$secret = trim((string) $this->config->get('payment_jovepay_ipn_secret'));
		if ($secret === '') {
			$this->log->write('JOVEpay IPN refused: IPN Secret is not configured');
			throw new \RuntimeException('IPN secret is not configured', 403);
		}

		if (empty($_SERVER['HTTP_X_JOVEPAY_SIG'])) {
			throw new \RuntimeException('Missing HMAC signature', 403);
		}

		$raw = file_get_contents('php://input');
		if (!$raw) {
			throw new \RuntimeException('Empty request body', 400);
		}

		$expected = hash_hmac(
			'sha256',
			$raw,
			$secret
		);

		if (!hash_equals($expected, trim($_SERVER['HTTP_X_JOVEPAY_SIG']))) {
			throw new \RuntimeException('Invalid HMAC signature', 403);
		}

		$data = json_decode($raw, true);
		if (!is_array($data)) {
			throw new \RuntimeException('Invalid JSON payload', 400);
		}

		return $data;
	}

	function successful_request(array $request_data)
	{
		if (empty($request_data['orderId'])) {
			throw new \RuntimeException('Missing orderId', 400);
		}

		$valid_order_id = (int) str_replace('OC-', '', $request_data['orderId']);
		$order = $this->model_checkout_order->getOrder($valid_order_id);

		if (!$order) {
			throw new \RuntimeException('Order not found', 404);
		}

		if ($order['payment_code'] !== 'jovepay') {
			throw new \RuntimeException('Order does not use JOVEpay', 400);
		}

		if (filter_var($request_data['isTestnet'] ?? false, FILTER_VALIDATE_BOOLEAN) && $this->config->get('payment_jovepay_mode') === '1') {
			throw new \RuntimeException('Testnet payment refused in mainnet mode', 400);
		}

		$payment_status = isset($request_data['paymentStatus']) ? (string) $request_data['paymentStatus'] : '';

		if (!$this->canApplyStatus($order, $payment_status)) {
			throw new \RuntimeException('Invalid or terminal status transition', 400);
		}

		if (strtoupper($request_data['priceCurrency']) !== strtoupper($order['currency_code'])) {
			throw new \RuntimeException('Currency mismatch', 400);
		}

		// The pay page rounds to two decimals, so allow half a cent, up to 1% of the total.
		$total = $this->toOrderCurrency($order['total'], $order);
		if ((float) $request_data['priceAmount'] + min(0.0051, $total * 0.01) < $total) {
			throw new \RuntimeException('Amount less than order total', 400);
		}

		if ($payment_status == 'finished') {
			$this->update_status($valid_order_id, 'finished', 'JOVEpay: Order has been paid.');
		} else if ($payment_status == 'partially_paid') {
			$this->update_status($valid_order_id, 'partially_paid', 'JOVEpay: Your payment is partially paid. Please contact support@jovepay.com Amount received: ' . ($request_data['receivedPayAmount'] ?? ''));
		} else if ($payment_status == 'confirming') {
			$this->update_status($valid_order_id, 'confirming', 'JOVEpay: Order is processing.');
		} else if ($payment_status == 'confirmed') {
			$this->update_status($valid_order_id, 'confirmed', 'JOVEpay: Order is processing.');
		} else if ($payment_status == 'sending') {
			$this->update_status($valid_order_id, 'sending', 'JOVEpay: Order is processing.');
		} else if ($payment_status == 'failed') {
			$this->update_status($valid_order_id, 'failed', 'JOVEpay: Order is failed. Please contact support@jovepay.com');
		}
	}

	public function confirm()
	{
		if ($this->session->data['payment_method']['code'] == 'jovepay') {
			$this->load->model('checkout/order');

			$order_id = $this->session->data['order_id'];
			$order = $this->model_checkout_order->getOrder($order_id);

			// Reaching this URL does not prove payment: only register the order as
			// pending. The signed IPN moves it forward.
			if ($order && (int) $order['order_status_id'] === 0) {
				$this->model_checkout_order->addOrderHistory($order_id, $this->config->get('payment_jovepay_sending_status_id'), '', '');
			}

			$this->response->redirect($this->url->link('checkout/success'));
		}
	}

	function update_status($order_id, $status, $comment)
	{
		$order_status_id = $this->config->get('payment_jovepay_' . $status . '_status_id');
		$this->model_checkout_order->addOrderHistory($order_id, $order_status_id, $comment, true);
	}

	/**
	 * Allowed OpenCart progression: sending → confirming → confirmed → finished.
	 * Failed, finished, and partially_paid are terminal and cannot change.
	 * Sending may advance to confirming or confirmed.
	 */
	private function canApplyStatus(array $order, string $new_status): bool
	{
		$progression = array(
			'sending'    => 1,
			'confirming' => 2,
			'confirmed'  => 3,
			'finished'   => 4,
		);
		$terminal = array('finished', 'failed', 'partially_paid');

		if (!isset($progression[$new_status]) && !in_array($new_status, $terminal, true)) {
			return false;
		}

		$current = $this->resolveCurrentJovepayStatus($order);

		if ($current !== null && in_array($current, $terminal, true)) {
			return false;
		}

		if (in_array($new_status, array('failed', 'partially_paid'), true)) {
			return true;
		}

		if ($current === null) {
			return isset($progression[$new_status]);
		}

		if (!isset($progression[$current], $progression[$new_status])) {
			return false;
		}

		return $progression[$new_status] >= $progression[$current];
	}

	private function resolveCurrentJovepayStatus(array $order): ?string
	{
		$current_id = (int) $order['order_status_id'];

		if ($current_id === 0) {
			return null;
		}

		// Prefer later progression steps when multiple JOVEpay statuses share an OC status id.
		foreach (array('finished', 'confirmed', 'confirming', 'sending', 'partially_paid', 'failed') as $status) {
			$configured = (int) $this->config->get('payment_jovepay_' . $status . '_status_id');

			if ($configured && $configured === $current_id) {
				return $status;
			}
		}

		return null;
	}

	private function jsonResponse(int $status, array $payload): void
	{
		$texts = [
			200 => 'OK',
			400 => 'Bad Request',
			403 => 'Forbidden',
			404 => 'Not Found',
			500 => 'Internal Server Error',
		];

		$this->response->addHeader(
			'HTTP/1.1 ' . $status . ' ' . ($texts[$status] ?? '')
		);
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($payload));
	}

	private function redirectError(string $message)
	{
		$this->session->data['error'] = $message;
		if ($this->config->get('quickcheckout_status') == 1) {
			$this->response->redirect($this->url->link('checkout/cart', '', true));
		}
		$this->response->redirect($this->url->link('checkout/checkout', '', true));
	}

	/**
	 * Overlapping coin icons shown after the confirm button at checkout.
	 *
	 * @return array<int, array{src: string, alt: string, z_index: int}>
	 */
	private function getCheckoutCoinIcons(): array
	{
		$base = $this->config->get('config_url') . 'admin/view/image/payment/jovepay/';

		$icons = array(
			array('src' => $base . 'btc.png', 'alt' => 'Bitcoin'),
			array('src' => $base . 'eth.png', 'alt' => 'Ethereum'),
			array('src' => $base . 'usdt.png', 'alt' => 'Tether'),
			array('src' => $base . 'bnb.png', 'alt' => 'BNB'),
		);

		$total = count($icons);

		foreach ($icons as $index => &$icon) {
			$icon['z_index'] = $total - $index;
		}
		unset($icon);

		return $icons;
	}
}
