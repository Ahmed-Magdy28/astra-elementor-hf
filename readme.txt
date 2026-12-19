=== Astra Elementor Header & Footer ===
Contributors: ahmedmagdy
Tags: astra, elementor, header, footer, builder
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Production-ready Header & Footer builder integration for Astra Theme and Elementor.

== Description ==

Astra Elementor Header & Footer lets you design custom site headers and footers using Elementor and automatically replaces the default Astra Theme header and footer markup.

= Features =
* Dedicated **Header & Footer** custom post type with full Elementor support.
* Automatic compatibility checks for **Elementor** and **Astra Theme** (including Astra child themes).
* One-click activation: publishing a Header or Footer template automatically sets it as active on your site.
* Admin list table badges showing template type (`Header` / `Footer`) and active display status.
* Direct frontend template URLs are protected from public/search-engine access.
* Clean uninstall that removes plugin options.

== Installation ==

1. Ensure **Astra Theme** (or an Astra child theme) and **Elementor** are installed and activated.
2. Upload the `astra-elementor-hf.zip` file via **Plugins -> Add New -> Upload Plugin**, or extract it into `/wp-content/plugins/astra-elementor-hf/`.
3. Activate **Astra Elementor Header & Footer** through the **Plugins** menu in WordPress.
4. Go to **Header & Footer -> Add New Template**, select **Header** or **Footer** in **Template Settings**, design with **Elementor**, and click **Publish**.

== Frequently Asked Questions ==

= How do I make a Header or Footer I created active? =
1. Go to **Header & Footer** in the WordPress admin menu and open (or create) your template.
2. In the **Template Settings** box in the right sidebar, set **Location / Type** to **Header** or **Footer**.
3. Click **Save Draft** (or **Publish**) so WordPress saves the selected type.
4. Click **Edit with Elementor**, build your layout, and save/publish inside Elementor.
5. Make sure the template's WordPress post status is **Published** (click **Publish** or **Update**). Once published with a type selected, it automatically replaces Astra's default header or footer and shows **Active on Site** in the **Header & Footer** list table.

= Can I have more than one active Header or Footer? =
No. Only one Header and one Footer are active at a time. Publishing a new template with the same type automatically replaces the previously active one.

= How do I deactivate an active Header or Footer? =
Change the template status from **Published** to **Draft**, move it to **Trash**, change its **Location / Type** to **— Select Type —**, or publish a different template with the same type.

== Changelog ==

= 1.0.0 =
* Initial release with Elementor and Astra theme checks, CPT management, admin status badges, and frontend rendering.
