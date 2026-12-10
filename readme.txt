=== NudoSign — Commercial Proposals & Digital Signature ===
Contributors: nudoagency
Tags: proposals, digital signature, contracts, quotes, electronic signature
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Close more deals with interactive commercial proposals and legally auditable digital signatures directly inside your WordPress site.

== Description ==

**Stop sending static PDFs that nobody reads — or paying expensive monthly fees to external signature platforms.**

**NudoSign** transforms your WordPress website into a complete commercial proposal and electronic signature platform running natively on your own domain.

Traditional PDF proposals slow down your sales: you send a file on WhatsApp and have no idea whether the client opened it; changing a price or deadline means editing, exporting, and resending; external SaaS tools charge recurring monthly fees and display their brand instead of yours.

With **NudoSign**, you create, send, track, and collect legally auditable digital signatures directly in WordPress — with zero per-envelope fees.

= Core Features (Free) =
* **3-Step Setup Wizard**: configure your company details, logo, colors, validity, and default terms in under 1 minute (with skip option).
* **Unlimited Proposals** with isolated, mobile-first public links (`noindex, nofollow`) that never conflict with your theme or page builder.
* **Unlimited Reusable Templates** to speed up recurring quotes.
* **Dynamic Pricing Table** with required items, optional add-ons, selectable packages, automatic subtotal, fixed or percentage discount, and live total calculation.
* **Native Digital Signature** (HTML5 canvas drawing for mouse/touch or typed signature) + CPF/CNPJ validation and explicit legal acceptance.
* **Cryptographic Audit Trail** recording IP address, local & UTC timestamps, user-agent, and SHA-256 document hash.
* **Immutability Lock** preventing any edits after a proposal is signed.
* **Email & WhatsApp Sharing** with customizable templates, view/signature alerts, and built-in SMTP test tool.
* **Print-ready A4 PDF** with embedded Electronic Signature Certificate.

== External services ==

This plugin connects to the following third-party service only when explicitly triggered by an administrator:

* **WhatsApp Web / Click to Chat** (`https://wa.me`): opened only when an administrator manually clicks the "WhatsApp" share button to send a proposal link. WhatsApp's privacy policy: https://www.whatsapp.com/legal/privacy-policy

No fonts, scripts, telemetry, tracking, or background data are loaded from or sent to external servers.

== Installation ==

1. Upload the `nudosign` folder to `/wp-content/plugins/`, or install directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Complete the 3-step **Setup Wizard** (or click Skip to go straight to **NudoSign → Settings**).
4. Go to **NudoSign → New Proposal** to create and send your first interactive commercial proposal.

== Frequently Asked Questions ==

= Does NudoSign work with Elementor, Divi, WooCommerce, or any WordPress theme? =
Yes. Public proposal pages render inside an isolated, high-performance template that never conflicts with your theme or page builder CSS.

= Is the electronic signature legally auditable? =
Yes. NudoSign records canvas or typed signatures, CPF/CNPJ validation, explicit legal acceptance, IP address, user-agent, local and UTC timestamps, and a SHA-256 document hash with post-signature immutability lock (compatible with Brazilian MP 2.200-2/2001 and Law 14.063/2020).

= Are there limits on proposals or templates in the Free version? =
No. You can create unlimited proposals and unlimited reusable templates directly inside WordPress with no monthly fees or per-envelope charges.

= Does NudoSign require external SaaS accounts or monthly subscriptions? =
No. Everything runs natively inside your WordPress installation.

== Screenshots ==

1. Commercial Dashboard with pipeline KPIs, conversion rate, and proposal status filters.
2. Guided 3-step Setup Wizard with live brand color preview.
3. Proposal Editor with dynamic pricing table, discounts, and audit history.
4. Mobile-first public proposal page with native canvas/typed digital signature.
5. Print-ready A4 PDF view with embedded SHA-256 Electronic Signature Certificate.

== Changelog ==

= 1.0.3 =
* Added 3-step Setup Wizard with skip option and live brand preview.
* Improved WordPress.org compliance: `uninstall.php`, enqueued assets with no external font requests, strict input sanitization, late escaping, and clean activation with no sample data.

= 1.0.2 =
* Improved admin navigation and proposal management workflow.

= 1.0.1 =
* Added built-in SMTP test tool and improved WhatsApp sharing.

= 1.0.0 =
* Initial release of NudoSign Core.

== Upgrade Notice ==

= 1.0.3 =
Adds Setup Wizard and full WordPress.org security, privacy, and compliance improvements.
