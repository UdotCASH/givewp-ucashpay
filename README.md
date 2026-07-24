# givewp-ucashpay

A **GiveWP** donation gateway for **U.CASH Pay**. Donors pay with crypto or card; a verified webhook completes the donation. Non-custodial.

> **Status: integration scaffold.** GiveWP's `$purchase_data` shape and some helper names can vary between GiveWP versions. Confirm against your installed version and adjust the gateway hook / payment-creation calls if needed.

## Install

1. Requires [GiveWP](https://givewp.com).
2. Upload this folder to `/wp-content/plugins/` and activate.
3. **Settings → U.CASH Pay (GiveWP)**: paste your **Store Cloud Token** + **Store Webhook Secret**.
4. Enable **U.CASH Pay** under Donations → Settings → Payment Gateways.
5. Paste the **Webhook URL** (shown on the settings page) into pay.u.cash → Account → Stores → your store → Store Webhook URL, then **Test Webhook**.

## Set up your pay.u.cash account

1. **Sign up** at [pay.u.cash](https://pay.u.cash), verify your email.
2. **Set your receive addresses** under **Settings → Addresses** (a wallet per coin, or ENS/Unstoppable/FIO names).
3. **Create a store** at **Account → Stores → + Add Store**.
4. Copy the **Store Cloud Token** + **Store Webhook Secret** (store-level, not account-wide).

## License

GPLv2 or later.
