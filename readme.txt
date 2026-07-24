=== U.CASH Pay for GiveWP ===
Contributors: UdotCASH
Tags: givewp, donation, crypto, bitcoin, payments, non-custodial
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.2
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept crypto + cards via U.CASH Pay as a GiveWP donation gateway. Non-custodial.

== Description ==

Adds U.CASH Pay as a payment gateway to GiveWP. Donors pay with crypto or card at the hosted U.CASH Pay checkout; a verified webhook marks the donation complete. Non-custodial: funds settle straight to your wallet.

Status: integration scaffold. GiveWP's purchase-data shape can vary by version; confirm against your installed GiveWP and adjust the gateway hook if needed.

== Installation ==

1. Requires the GiveWP plugin.
2. Upload this folder to /wp-content/plugins/ and activate.
3. Go to Settings > U.CASH Pay (GiveWP) and paste your Store Cloud Token + Webhook Secret.
4. Enable U.CASH Pay under Donations > Settings > Payment Gateways.
5. Paste the Webhook URL into pay.u.cash > Account > Stores > Webhook URL, then Test Webhook.

== Set up your pay.u.cash account ==

1. Sign up at pay.u.cash, verify your email.
2. Set receive addresses under Settings > Addresses.
3. Create a store at Account > Stores.
4. Copy the Store Cloud Token + Store Webhook Secret. Use the store token, not the account-wide one.

== Changelog ==

= 0.1.0 = Initial scaffold release.
