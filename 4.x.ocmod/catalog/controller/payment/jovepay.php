<?php
namespace Opencart\Catalog\Controller\Extension\Jovepay4x\Payment;

class Jovepay extends \Opencart\System\Engine\Controller
{
	public function __construct($registry)
	{
		parent::__construct($registry);

		$this->load->model('checkout/order');
		$this->load->model('extension/jovepay4x/payment/jovepay');
	}

	/*
	 * --------------------------------------------------------------------
	 * Checkout entry
	 * ------------------------------------------------------------------
	 */

	public function index()
	{
		if (empty($this->session->data['order_id'])) {
			return;
		}

		$this->load->language('extension/jovepay4x/payment/jovepay');

		$order = $this->model_checkout_order->getOrder($this->session->data['order_id']);
		if (!$order) {
			return;
		}

		$locale = explode('-', $this->config->get('config_language'))[0];
		$separator = version_compare(VERSION, '4.0.2', '>') ? '.' : '|';

		$args = [
			'dataSource' => 'opencart',
			'orderId' => 'OC-' . $order['order_id'],
			'priceCurrency' => strtoupper($order['currency_code']),
			'priceAmount' => 0,
			'shipping' => 0,
			'tax' => 0,
			'apiKey' => $this->config->get('payment_jovepay_api_key'),
			'isTestnet' => $this->config->get('payment_jovepay_mode') !== '1',
			'customerName' => $order['payment_firstname'],
			'customerEmail' => $order['email'],
			'ipnCallbackUrl' => $this->config->get('config_url')
				. 'index.php?route=extension/jovepay4x/payment/jovepay'
				. $separator . 'callback',
			'successUrl' => $this->config->get('config_url')
				. 'index.php?route=extension/jovepay4x/payment/jovepay'
				. $separator . 'confirm&order_id=' . $order['order_id'],
			'cancelUrl' => $this->url->link('checkout/checkout', '', true),
			'products' => [],
		];

		foreach ($this->model_checkout_order->getTotals($order['order_id']) as $total) {
			if ($total['code'] === 'shipping') {
				$args['shipping'] += $this->toOrderCurrency($total['value'], $order);
			} elseif ($total['code'] === 'tax') {
				$args['tax'] += $this->toOrderCurrency($total['value'], $order);
			} elseif ($total['code'] === 'total') {
				$args['priceAmount'] += $this->toOrderCurrency($total['value'], $order);
			}
		}

		foreach ($this->cart->getProducts() as $product) {
			$args['products'][] = [
				'name' => htmlspecialchars($product['name']),
				'quantity' => (int) $product['quantity'],
				'price' => $this->toOrderCurrency($product['price'] * $product['quantity'], $order),
				'pricePerItem' => $this->toOrderCurrency($product['price'], $order),
			];
		}

		// Two decimals, as on the pay page, so that the API can rebuild the signed text.
		$args['priceAmount'] = number_format($args['priceAmount'], 2, '.', '');
		$args['sig'] = $this->signCheckoutParams($args);

		$data['button_confirm'] = $this->language->get('button_confirm');
		$data['jovepay_link'] =
			'https://www.jovepay.com/pay/payment?locale=' . $locale
			. '&theme=' . $this->config->get('payment_jovepay_theme')
			. '&params=' . urlencode(base64_encode(json_encode($args)));
		$data['jovepay_logo'] = $this->config->get('config_url') . 'extension/jovepay4x/admin/view/image/payment/jovepay/logo.svg';
		$data['jovepay_coins'] = $this->getCheckoutCoinIcons();

		return $this->load->view('extension/jovepay4x/payment/jovepay', $data);
	}

	/*
	 * --------------------------------------------------------------------
	 * IPN / Webhook
	 * ------------------------------------------------------------------
	 */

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
		if (version_compare(PHP_VERSION, '7.1', '>=')) {
			ini_set('serialize_precision', -1);
		}

		try {
			$payload = $this->validateIpn();
			$this->processIpn($payload);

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

	private function processIpn(array $data): void
	{
		if (empty($data['orderId'])) {
			throw new \RuntimeException('Missing orderId', 400);
		}

		$order_id = (int) str_replace('OC-', '', $data['orderId']);
		$order = $this->model_checkout_order->getOrder($order_id);

		if (!$order) {
			throw new \RuntimeException('Order not found', 404);
		}

		// OpenCart 4.0.2+ stores "jovepay.jovepay"; earlier versions use payment_code.
		$payment_code = is_array($order['payment_method'] ?? null)
			? ($order['payment_method']['code'] ?? '')
			: ($order['payment_code'] ?? '');
		if (explode('.', $payment_code)[0] !== 'jovepay') {
			throw new \RuntimeException('Order does not use JOVEpay', 400);
		}

		if (filter_var($data['isTestnet'] ?? false, FILTER_VALIDATE_BOOLEAN) && $this->config->get('payment_jovepay_mode') === '1') {
			throw new \RuntimeException('Testnet payment refused in mainnet mode', 400);
		}

		$payment_status = isset($data['paymentStatus']) ? (string) $data['paymentStatus'] : '';

		if (!$this->canApplyStatus($order, $payment_status)) {
			throw new \RuntimeException('Invalid or terminal status transition', 400);
		}

		if (strtoupper($data['priceCurrency']) !== strtoupper($order['currency_code'])) {
			throw new \RuntimeException('Currency mismatch', 400);
		}

		// The pay page rounds to two decimals, so allow half a cent, up to 1% of the total.
		$total = $this->toOrderCurrency($order['total'], $order);
		if ((float) $data['priceAmount'] + min(0.0051, $total * 0.01) < $total) {
			throw new \RuntimeException('Amount less than order total', 400);
		}

		$this->applyPaymentStatus($order_id, $payment_status, $data);
	}

	private function applyPaymentStatus(int $order_id, string $status, array $data): void
	{
		if ($status == 'finished') {
			$this->update_status($order_id, 'finished', 'JOVEpay: Order has been paid.');
		} else if ($status == 'partially_paid') {
			$received = $data['receivedPayAmount'] ?? '';
			$this->update_status($order_id, 'partially_paid', 'JOVEpay: Your payment is partially paid. Please contact support@jovepay.com Amount received: ' . $received);
		} else if ($status == 'confirming') {
			$this->update_status($order_id, 'confirming', 'JOVEpay: Order is processing.');
		} else if ($status == 'confirmed') {
			$this->update_status($order_id, 'confirmed', 'JOVEpay: Order is processing.');
		} else if ($status == 'sending') {
			$this->update_status($order_id, 'sending', 'JOVEpay: Order is processing.');
		} else if ($status == 'failed') {
			$this->update_status($order_id, 'failed', 'JOVEpay: Order is failed. Please contact support@jovepay.com');
		}
	}

	/**
	 * Allowed OpenCart progression: sending → confirming → confirmed → finished.
	 * Failed, finished, and partially_paid are terminal and cannot change.
	 * Sending may advance to confirming or confirmed.
	 */
	private function canApplyStatus(array $order, string $new_status): bool
	{
		$progression = [
			'sending'    => 1,
			'confirming' => 2,
			'confirmed'  => 3,
			'finished'   => 4,
		];
		$terminal = ['finished', 'failed', 'partially_paid'];

		if (!isset($progression[$new_status]) && !in_array($new_status, $terminal, true)) {
			return false;
		}

		$current = $this->resolveCurrentJovepayStatus($order);

		if ($current !== null && in_array($current, $terminal, true)) {
			return false;
		}

		if (in_array($new_status, ['failed', 'partially_paid'], true)) {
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
		foreach (['finished', 'confirmed', 'confirming', 'sending', 'partially_paid', 'failed'] as $status) {
			$configured = (int) $this->config->get('payment_jovepay_' . $status . '_status_id');

			if ($configured && $configured === $current_id) {
				return $status;
			}
		}

		return null;
	}

	/*
	 * --------------------------------------------------------------------
	 * Return flow
	 * ------------------------------------------------------------------
	 */

	public function confirm()
	{
		if (!empty($this->request->get['order_id'])) {
			$this->session->data['order_id'] = (int) $this->request->get['order_id'];
		}

		if (empty($this->session->data['order_id'])) {
			return $this->redirectError('Order not found.');
		}

		$this->load->model('checkout/order');

		$order = $this->model_checkout_order->getOrder($this->session->data['order_id']);
		if (!$order) {
			return $this->redirectError('Order not found.');
		}
		if (version_compare(VERSION, '4.0.2', '>')) {
			if (!isset($order['payment_method']['code']) || $order['payment_method']['code'] != 'jovepay.jovepay') {
				return $this->redirectError('Invalid payment method.');
			}
		} else {
			if (!isset($order['payment_method']) || $order['payment_method'] != 'jovepay') {
				return $this->redirectError('Invalid payment method.');
			}
		}
		// Reaching this URL does not prove payment: only register the order as
		// pending. The signed IPN moves it forward.
		if ((int) $order['order_status_id'] === 0) {
			$this->model_checkout_order->addHistory(
				$order['order_id'],
				$this->config->get('payment_jovepay_sending_status_id')
			);
		}

		$this->response->redirect($this->url->link('checkout/success', '', true));
	}

	/*
	 * --------------------------------------------------------------------
	 * Utilities
	 * ------------------------------------------------------------------
	 */

	private function update_status(int $order_id, string $status, string $comment): void
	{
		$order_status_id = $this->config->get('payment_jovepay_' . $status . '_status_id');
		$this->model_checkout_order->addHistory($order_id, $order_status_id, $comment, true);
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
		$base = $this->config->get('config_url') . 'extension/jovepay4x/admin/view/image/payment/jovepay/';

		$icons = [
			['src' => $base . 'btc.png', 'alt' => 'Bitcoin'],
			['src' => $base . 'eth.png', 'alt' => 'Ethereum'],
			['src' => $base . 'usdt.png', 'alt' => 'Tether'],
			['src' => $base . 'bnb.png', 'alt' => 'BNB'],
		];

		$total = count($icons);

		foreach ($icons as $index => &$icon) {
			$icon['z_index'] = $total - $index;
		}
		unset($icon);

		return $icons;
	}
}
