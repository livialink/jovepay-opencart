## Marketplace listing fields

Use these fields on the [OpenCart Marketplace](https://www.opencart.com/) extension listing. Do not paste this section into the public description body.

| Field | Suggested value |
| --- | --- |
| Extension name | JOVEpay Crypto Payments |
| Category | Payments |
| Compatibility | OpenCart 3.0.x, OpenCart 4.0.x |
| Demo store (OpenCart 3) | [https://opencart3.jovepay.com](https://opencart3.jovepay.com) |
| Demo store (OpenCart 4) | [https://opencart4.jovepay.com](https://opencart4.jovepay.com) |
| Documentation | [https://www.jovepay.com/docs/plugins/opencart](https://www.jovepay.com/docs/plugins/opencart) |
| Support email | [support@jovepay.com](mailto:support@jovepay.com) |

---

## Extension description

Paste the content below into the OpenCart Marketplace extension description.

---

**[JOVEpay](https://www.jovepay.com)** is a cryptocurrency payment gateway that lets online merchants accept digital asset payments across multiple blockchain networks and settle funds to merchant-configured wallets. Merchants manage API credentials, Instant Payment Notifications (IPN), and payment settings from the [JOVEpay merchant dashboard](https://app.jovepay.com/).

**JOVEpay Crypto Payments** connects your OpenCart 3 or OpenCart 4 store to JOVEpay so shoppers can pay with supported cryptocurrencies while keeping a familiar OpenCart checkout. After the customer places an order and selects JOVEpay, they are redirected to the JOVEpay hosted payment widget, complete payment with their preferred digital asset, and return to your OpenCart success page. Your store receives HMAC-signed Instant Payment Notifications and updates the order status automatically—so you do not need to manually verify blockchain transactions before fulfilling orders.

Use this extension when you want to offer Bitcoin, Ethereum, stablecoins, and other supported assets alongside existing OpenCart payment methods; when you sell internationally and need multi-chain coverage; or when you run a crypto-focused store and want settlement to go directly to your wallet while OpenCart continues to manage catalog, cart, orders, and customers.

**An additional JOVEpay merchant account is required, and JOVEpay service / transaction fees may apply. The account is not created during extension installation.**

### Features

- Accept cryptocurrency payments on OpenCart 3 and OpenCart 4 checkout
- Multi-chain support across networks such as Bitcoin, Ethereum, BNB Smart Chain, Polygon, Solana, Tron, and other JOVEpay-supported networks and assets
- Direct settlement to the merchant’s configured receiving wallet
- Hosted JOVEpay payment widget with light and dark themes
- Mainnet and testnet modes for live payments or safe end-to-end testing
- Redirect-based checkout to JOVEpay’s secure payment environment
- HMAC-signed Instant Payment Notifications (IPN) with automatic OpenCart order updates
- Admin configuration with **General** and **Order Status** tabs
- Map each JOVEpay payment status (sending, confirming, confirmed, finished, partially paid, failed) to an OpenCart order status
- Ordered status transitions with terminal protection for finished, failed, and partially paid orders
- Configurable checkout title and sort order
- Branded checkout presentation with JOVEpay logo and overlapping crypto coin icons
- Separate install packages for OpenCart 3 (`jovepay3x`) and OpenCart 4 (`jovepay4x`)

### Demo

**Storefront demos**

- OpenCart 3 storefront: [https://opencart3.jovepay.com](https://opencart3.jovepay.com)
- OpenCart 4 storefront: [https://opencart4.jovepay.com](https://opencart4.jovepay.com)

**OpenCart admin demos**

- OpenCart 3 admin: [https://opencart3.jovepay.com/oc-admin](https://opencart3.jovepay.com/oc-admin)
- OpenCart 4 admin: [https://opencart4.jovepay.com/oc-admin](https://opencart4.jovepay.com/oc-admin)

**JOVEpay merchant dashboard demo**

- Dashboard: [https://app.jovepay.com](https://app.jovepay.com)
- Email: `cms@jovepay.com`
- Password: `Admin@12345`

Use the demo merchant account to review API keys, webhooks, and payment activity while testing the OpenCart demos.

**Product links**

- Product website: [https://www.jovepay.com](https://www.jovepay.com)
- Documentation: [https://www.jovepay.com/docs/plugins/opencart](https://www.jovepay.com/docs/plugins/opencart)
- Merchant dashboard: [https://app.jovepay.com](https://app.jovepay.com)

### Account and pricing

**An additional JOVEpay merchant account is required, and JOVEpay service / transaction fees may apply. The account is not created during extension installation.** Create an account at [https://www.jovepay.com](https://www.jovepay.com). After registration and activation, obtain your API Key and IPN Secret from the [JOVEpay dashboard](https://app.jovepay.com/) (API and Webhooks settings). For current pricing and commercial terms, visit [https://www.jovepay.com](https://www.jovepay.com) or contact [support@jovepay.com](mailto:support@jovepay.com).

### Compatibility

- OpenCart **3.0.x**
- OpenCart **4.0.x**
- PHP 7.1+ (OpenCart 3); PHP 8.0+ recommended for OpenCart 4
- Requires PHP extensions: cURL, JSON, OpenSSL (ZIP recommended for OC4 installer)

### Installation overview

**OpenCart 3**

1. Upload the OpenCart 3 package via **Extensions → Installer**.
2. Go to **Extensions → Extensions → Payments**.
3. Install **JOVEpay**, then click **Edit**.
4. Enter API Key and IPN Secret, configure General and Order Status tabs, set Status to Enabled, and save.
5. Refresh modifications and clear caches if needed.

**OpenCart 4**

1. Upload **`jovepay4x.ocmod.zip`** via **Extensions → Installer** (zip filename must be `jovepay4x.ocmod.zip`).
2. Go to **Extensions → Extensions → Payments**.
3. Install **JOVEpay**, then click **Edit**.
4. Enter API Key and IPN Secret, configure General and Order Status tabs, set Status to Enabled, and save.
5. Clear theme / Sass caches if needed.

Full step-by-step instructions: [https://www.jovepay.com/docs/plugins/opencart](https://www.jovepay.com/docs/plugins/opencart)

### Configuration (General & Order Status)

**General tab**

- Title (checkout label; default *JOVEpay Crypto Payments*)
- Mode (Mainnet / Testnet)
- Theme (Light / Dark)
- API Key
- IPN Secret
- Optional notification E-Mail
- Status and Sort Order

**Order Status tab**

Maps JOVEpay payment statuses to OpenCart order statuses. Defaults:

| JOVEpay status | Default OpenCart status |
| --- | --- |
| Sending | Pending |
| Confirming | Processing |
| Confirmed | Processing |
| Finished | Processed |
| Partially Paid | Voided |
| Failed | Failed |

Status updates follow an ordered progression (`sending → confirming → confirmed → finished`). Finished, failed, and partially paid are terminal and are not overwritten by later IPNs.

### How it works

1. The shopper completes OpenCart checkout and selects JOVEpay.
2. OpenCart redirects the shopper to the JOVEpay hosted payment widget.
3. The shopper pays with a supported cryptocurrency on a supported network.
4. JOVEpay monitors the payment and sends a signed Instant Payment Notification to OpenCart.
5. OpenCart verifies the HMAC signature and updates the order status from your Order Status mappings.
6. The shopper returns to the OpenCart success page.

### Security and PCI

Customers complete cryptocurrency payment on the JOVEpay hosted widget. Wallet-signing and payment confirmation do not occur inside OpenCart admin or as card-form fields on your storefront. No cryptocurrency private keys or card payment data are entered into or stored on the OpenCart server by this extension.

JOVEpay communicates payment results through signed Instant Payment Notifications. OpenCart stores standard order and customer data already collected during checkout, plus merchant configuration (API Key and IPN Secret) and payment status updates received via IPN.

### Benefits

- Reach customers who prefer to pay with digital assets
- Offer multi-chain flexibility from a single OpenCart payment method
- Keep settlement under merchant control with configured receiving wallets
- Automate order status updates and reduce manual blockchain verification
- Preserve existing OpenCart catalog, cart, checkout, and order-management workflows

### Ideal use cases

- OpenCart 3 and OpenCart 4 merchants adding crypto alongside existing payment methods
- International stores that serve customers across multiple blockchain ecosystems
- Digital goods, online services, technology, and Web3 businesses
- Merchants that need automated IPN-driven order fulfillment

### Documentation and support

- OpenCart plugin documentation: [https://www.jovepay.com/docs/plugins/opencart](https://www.jovepay.com/docs/plugins/opencart)
- Website: [https://www.jovepay.com](https://www.jovepay.com)
- Merchant dashboard: [https://app.jovepay.com](https://app.jovepay.com)
- Support email: [support@jovepay.com](mailto:support@jovepay.com)

### FAQ

**Do I need a JOVEpay account?**  
Yes. A JOVEpay merchant account is required and is not created during extension installation.

**Which OpenCart versions are supported?**  
OpenCart 3.0.x and OpenCart 4.0.x (separate packages).

**Can I test before going live?**  
Yes. Set Mode to Testnet in the General tab and use JOVEpay testnet credentials.

**Does this extension store card data?**  
No. This is a cryptocurrency third-party gateway. Customers pay on JOVEpay’s hosted widget.

**Where is the documentation?**  
[https://www.jovepay.com/docs/plugins/opencart](https://www.jovepay.com/docs/plugins/opencart)
