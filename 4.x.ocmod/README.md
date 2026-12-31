# JOVEpay Crypto Payments for OpenCart 3 & 4

Accept cryptocurrency payments in your OpenCart store with [JOVEpay](https://www.jovepay.com). Customers pay on JOVEpay’s hosted checkout; your store receives secure Instant Payment Notifications (IPN) and updates order status automatically.

This repository contains two packages:

| Package | OpenCart | Install zip |
| --- | --- | --- |
| `3.x.ocmod/` | 3.0.x | `jovepay3x.ocmod.zip` (or your packaged OC3 zip) |
| `4.x.ocmod/` | 4.0.x | **`jovepay4x.ocmod.zip`** |

> **OpenCart 4 note:** The zip **filename** becomes the extension folder. This OC4 package must be named `jovepay4x.ocmod.zip` so it installs to `extension/jovepay4x/` and the edit route `extension/jovepay4x/payment/jovepay` works.

---

## Features

- Accept 100+ cryptocurrencies (USDT, USDC, ETH, BNB, BTC, LTC, and more)
- Hosted JOVEpay checkout (light / dark theme, testnet / mainnet)
- HMAC-signed IPN webhooks for reliable order updates
- Admin settings with **General** and **Order Status** tabs
- Maps each JOVEpay payment status to an OpenCart order status
- Ordered status transitions (no reverse updates on terminal states)

---

## Requirements

### OpenCart 3

- OpenCart **3.0.0.0+**
- PHP **7.1+** (8.x recommended)
- PHP extensions: `curl`, `json`, `openssl`

### OpenCart 4

- OpenCart **4.0.x** (tested with 4.0.2.x)
- PHP **8.0+** / **8.1** recommended
- PHP extensions: `curl`, `json`, `openssl`, `zip`

### Merchant account

You need an activated [JOVEpay merchant account](https://www.jovepay.com) with an **API Key** and **IPN Secret**.

---

## Installation

### OpenCart 3

1. Package or download the OC3 extension zip (contents include `install.xml` and `upload/`).
2. Admin → **Extensions** → **Installer** → upload the zip.
3. Admin → **Extensions** → **Extensions** → choose **Payments**.
4. Find **JOVEpay** → click **Install** (+).
5. Click **Edit** to configure (see [Setup](#setup--configuration) below).
6. Optional: **Extensions** → **Modifications** → Refresh, then clear theme cache.

**Manual (OC3):** Copy everything under `3.x.ocmod/upload/` into the OpenCart root, then Install/Edit under Payments as above.

### OpenCart 4

1. From `4.x.ocmod/`, build the zip with the **exact** name `jovepay4x.ocmod.zip`:

   ```bash
   cd 4.x.ocmod
   ./package.sh
   # → creates ../jovepay4x.ocmod.zip
   ```

   Or:

   ```bash
   cd 4.x.ocmod
   zip -r ../jovepay4x.ocmod.zip . \
     -x "*.DS_Store" -x "__MACOSX*" -x "README.md" -x "package.sh"
   ```

2. Admin → **Extensions** → **Installer** → upload **`jovepay4x.ocmod.zip`** → **Install**.
3. Admin → **Extensions** → **Extensions** → **Payments**.
4. Find **JOVEpay** → **Install**, then **Edit**.
5. Clear caches (Dashboard gear → clear theme / Sass cache if present).

**Updating / fixing a broken Edit page**

If Edit opens `route=extension/jovepay4x/payment/jovepay` with “Page not found”:

1. Payments → **Uninstall** JOVEpay  
2. Installer → **Uninstall** and **Delete** the old entry  
3. Re-upload `jovepay4x.ocmod.zip` and Install again under Payments  

---

## Setup & configuration

### 1. Get API credentials

1. Sign up / log in at [https://www.jovepay.com](https://www.jovepay.com)  
2. Open the merchant dashboard → **Settings** / **API Keys**  
3. Copy:
   - **API Key** — used when creating payments  
   - **IPN Secret** — used to verify webhook signatures (`X-JOVEPAY-SIG`)

### 2. Open the extension settings

**OpenCart 3 & 4:**  
**Extensions** → **Extensions** → **Payments** → **JOVEpay** → **Edit**

The settings screen has two tabs: **General** and **Order Status**.

---

### Tab: General

| Setting | Required | Description |
| --- | --- | --- |
| **Title** | Yes | Label shown at checkout. Default: `JOVEpay Crypto Payments` |
| **Mode** | Yes | **Mainnet** (live) or **Testnet** (sandbox) |
| **Theme** | Yes | Checkout widget theme: **Light** or **Dark** |
| **API key** | Yes | JOVEpay API key from your merchant dashboard |
| **IPN Secret key** | Yes | Secret used to verify IPN HMAC signatures |
| **E-Mail** | No | Optional address for invalid / failed IPN notices |
| **Status** | Yes | **Enabled** / **Disabled** — must be Enabled for checkout |
| **Sort Order** | No | Checkout list order (lower numbers appear first) |

After filling the required fields, set **Status** to **Enabled** and save.

---

### Tab: Order Status

Each row maps a **JOVEpay payment status** (from IPN) to an **OpenCart order status**. When JOVEpay notifies your store, the matching OpenCart status is applied to the order.

#### Default mappings

On first install / when unset, defaults are chosen by OpenCart status **name**:

| JOVEpay payment status | Default OpenCart order status | Meaning |
| --- | --- | --- |
| **Sending** | Pending | Payment flow started / funds in transit toward completion |
| **Confirming** | Processing | Payment detected; awaiting network confirmations |
| **Confirmed** | Processing | Payment confirmed on-chain / by JOVEpay |
| **Finished** | Processed | Payment complete — treat as paid |
| **Partially Paid** | Voided | Underpaid / incomplete amount received |
| **Failed** | Failed | Payment failed or abandoned unsuccessfully |

You can change any mapping to another OpenCart order status (e.g. map **Finished** to **Complete** if you prefer).

#### How JOVEpay statuses drive OpenCart orders

1. Customer pays on JOVEpay.  
2. JOVEpay sends IPN with `paymentStatus` (e.g. `confirming`, `finished`).  
3. The extension looks up your Order Status tab mapping for that status.  
4. It adds order history with the mapped OpenCart status and a JOVEpay comment.  

#### Status update rules (progression)

Updates are applied **in order** and do not go backwards:

```text
sending → confirming → confirmed → finished
```

- From **Sending**, the order may move to **Confirming** or **Confirmed**.  
- **Failed**, **Finished**, and **Partially Paid** are **terminal**: once set, further IPNs will not change the order status.  
- Duplicate or older statuses that would regress the progression are ignored.

Use the Order Status tab so store staff see familiar OpenCart labels while JOVEpay drives the underlying payment lifecycle.

---

## Checkout flow

1. Customer chooses **JOVEpay Crypto Payments** at checkout and confirms.  
2. They are redirected to JOVEpay’s hosted payment page (theme / network from General settings).  
3. Customer pays with crypto.  
4. JOVEpay sends signed IPNs to your store; order status updates per the Order Status tab.  
5. On success, the customer returns to your store’s success page.

### IPN endpoints

| Version | Callback route (path style) |
| --- | --- |
| OpenCart 3 | `index.php?route=extension/payment/jovepay/callback` |
| OpenCart 4 | `index.php?route=extension/jovepay4x/payment/jovepay.callback` (or `\|callback` on older 4.0.0–4.0.1) |

The callback URL is generated automatically when creating the payment; you do not paste it into JOVEpay manually for the standard flow. Your store must be publicly reachable over HTTPS so JOVEpay can deliver IPNs.

---

## Troubleshooting

| Problem | What to check |
| --- | --- |
| Payment method missing at checkout | Extension installed; **Status = Enabled**; correct API key |
| OC4 Edit → “Page not found” | Zip must be `jovepay4x.ocmod.zip`; uninstall/delete old installer entry and reinstall |
| Broken logo on Payments list (OC4) | Same as above — extension folder must be `extension/jovepay4x/` |
| Order status not changing | IPN Secret matches dashboard; HTTPS reachable; mapping on Order Status tab; order not already terminal |
| HMAC / signature errors | IPN Secret exact match (no extra spaces); server clock reasonably accurate |

---

## Support

- Website: [https://www.jovepay.com](https://www.jovepay.com)  
- Email: [support@jovepay.com](mailto:support@jovepay.com)  

---

## Changelog

### Version 1.0.1

- Security: payment notifications are refused when the IPN secret is blank
- Security: returning from the payment page no longer confirms an order; only a signed notification does
- Security: a notification is refused for orders that do not use JOVEpay
- Security: orders placed in a currency other than the shop's default are charged, and checked, at the converted total
- JOVEpay is hidden at checkout until both the API key and IPN secret are set. Check both before updating
- Testnet payments are refused when the shop is in live mode
- Checkout parameters are now signed with your IPN secret, so changes made in the customer's browser can be detected
- Orders whose total has fractions of a cent are no longer refused because of rounding

### Version 1.0.0

- Initial release

---

## Security notes

- IPNs are verified with **HMAC-SHA256** using your IPN Secret (`X-JOVEPAY-SIG`).  
- Amount and currency from the IPN are checked against the OpenCart order before status updates.  
- Keep API Key and IPN Secret private; rotate them in the JOVEpay dashboard if exposed.

---

## License

Provided by JOVEpay. Use is subject to JOVEpay’s terms of service. An active merchant account is required.
