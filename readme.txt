=== Visiprobe – Real Visitor IP Check ===
Contributors: fahadmahmood, invoicepress
Tags: cloudflare, ip address, visitor ip, diagnostics, proxy
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See whether your site gets the real visitor IP behind Cloudflare or a CDN, and whether a security-plugin IP warning is real or a false alarm.

== Description ==

**Stop guessing whether an IP warning is real.** Visiprobe tells you, on one screen, whether WordPress really sees your visitors' IP addresses behind Cloudflare or another CDN, and which setting your security plugin should use.

**Why it matters.** If your site sees the CDN's address instead of the visitor's, brute-force protection, rate limiting, lockouts and logs all work on the wrong IP. On the other hand, many hosts already restore the real visitor IP before PHP runs. Then PHP's `REMOTE_ADDR` is correct and is the safest choice, yet a security plugin can still show a "misconfigured" notice and a scan issue that you end up dismissing on every site. You need evidence to tell the two cases apart. This plugin gives it to you.

**What you get**

* **A clear verdict** in plain language: direct connection, your host restores the real IP (the warning is likely a false alarm), `REMOTE_ADDR` is a Cloudflare IP (a real problem to fix), or inconclusive.
* **A side-by-side table** of `REMOTE_ADDR`, `CF-Connecting-IP`, `True-Client-IP`, `X-Forwarded-For`, `X-Real-IP`, `Forwarded` and `CF-Ray` for your own request.
* **The exact Wordfence option to use**, compared read-only with what is currently set (shown only when Wordfence is active).
* **A direct-origin warning**, because header-based settings can be forged if your origin accepts traffic that does not come through your CDN.
* **A copy-and-paste report** for support topics, with IP addresses partly hidden by default.
* **Built-in Help tabs** that explain each verdict.
* **Multisite ready.** Settings are network-wide and only network administrators can change them.
* **Private by design.** No outside requests, no tracking. It never changes Wordfence and never hides its notices.

**Who it is for**

* Site owners and agencies running several sites behind Cloudflare who keep dismissing the same IP notice.
* Anyone whose host restores the visitor IP at server level and who wants to know whether it is safe to keep `REMOTE_ADDR`.
* Anyone who suspects their site sees only CDN addresses and wants proof before changing a setting.

**Important limits**

* The Cloudflare ranges are a bundled snapshot. Cloudflare can add ranges over time, and the plugin shows the snapshot date. You can adjust the list with the `vprb_cloudflare_ranges` filter.
* The verdict describes the request you make as an administrator. Visitors served through a different path could differ.
* Other CDNs get the header table and a cautious verdict rather than a guess.
* This plugin is not affiliated with or endorsed by Cloudflare or Wordfence.

* Author: [Fahad Mahmood](https://www.androidbubbles.com/contact)

== Installation ==

1. Upload the `visiprobe-real-visitor-ip-check` folder to `/wp-content/plugins/`, or install the plugin from the Plugins screen.
2. Activate the plugin.
3. Open Tools > Visiprobe (Settings > Visiprobe in the network admin on multisite).
4. Read the verdict and, if you use Wordfence, compare it with Wordfence > All Options > "How does Wordfence get IPs?".

== Frequently Asked Questions ==

= Wordfence says my "How does Wordfence get IPs" setting is misconfigured, but REMOTE_ADDR shows my real IP. Is the warning wrong? =

If this plugin shows verdict B (proxy headers are present, `REMOTE_ADDR` is not a Cloudflare IP and it is already your real IP), your host restores the visitor IP and keeping "Use PHP's built in REMOTE_ADDR" is the safer choice. The notice recommending a header is then likely a false positive. Make sure your origin only accepts traffic from your CDN.

= Is REMOTE_ADDR really safer than the CF-Connecting-IP header? =

When your host restores the real IP, yes. A request sent straight to your origin server can fake the `CF-Connecting-IP` header but cannot fake `REMOTE_ADDR`. If `REMOTE_ADDR` is a Cloudflare address instead (verdict C), PHP does not see your visitors and a header-based setting is the right fix.

= How can I check that REMOTE_ADDR matches the IP Cloudflare reports? =

Open Tools > Visiprobe and note the `REMOTE_ADDR` row. Then open `https://your-site.example/cdn-cgi/trace` in your browser and compare it with the `ip=` line. If they match and `REMOTE_ADDR` is not inside the Cloudflare ranges, your host is restoring the visitor IP.

= Can this plugin make the Wordfence notice or scan issue go away? =

No. It only reads Wordfence's setting and tells you what it sees. It never changes Wordfence and never hides or dismisses its notices. If you believe the notice is wrong for your set-up, report it to the Wordfence support forum and paste the report from this plugin.

= The IP detection warning stays even behind Hostinger CDN or another CDN. What should I do? =

Use the header table to see which headers your CDN sends, and read the verdict. If `REMOTE_ADDR` is already your real IP, keep it. If the verdict is inconclusive, another proxy sits in the chain: ask your host which header carries the visitor IP and whether it can restore it at server level.

= What do the verdicts A, B, C and D mean? =

A: direct connection, no proxy headers seen. B: proxy headers are present and `REMOTE_ADDR` is already the real visitor IP. C: `REMOTE_ADDR` is a Cloudflare address, a real misconfiguration risk. D: inconclusive, for example headers that do not match `REMOTE_ADDR`, a private address or another proxy in the chain.

= Is the list of Cloudflare ranges up to date? =

It is a bundled snapshot and the plugin shows its date, because it makes no outside requests. If Cloudflare adds ranges, you can add them yourself:

    add_filter( 'vprb_cloudflare_ranges', function ( $ranges ) {
        $ranges[] = '192.0.2.0/24'; // Replace with a range published by your provider.
        return $ranges;
    } );

= Does it call any external service or store visitor data? =

No. Nothing is sent anywhere and no visitor data is stored. The diagnostics describe your own request as an administrator. In the copied report, IP addresses are partly hidden by default (for example 203.0.x.x), and you can change that on the Settings tab.

= Is it compatible with multisite, recent PHP versions and WooCommerce? =

Yes. It supports PHP 7.4 and newer and WordPress 6.0 up to 7.2. On multisite, the settings are network-wide, are changed from the network admin, and only network administrators can save them. The plugin does not use WooCommerce at all, so there is nothing to declare for High-Performance Order Storage (HPOS) or the Cart and Checkout Blocks.

= Does it work with CDNs other than Cloudflare? =

The header table works for any proxy. The range check is built for Cloudflare, so for other set-ups you get the header comparison and a cautious or inconclusive verdict rather than a guess.

== Changelog ==

= 1.2.2 =
* Text domain now matches the plugin slug.
* Admin page slug now uses the plugin prefix.

= 1.2.1 =
* Renamed the plugin to Visiprobe (new slug and text domain).

= 1.2.0 =
* Verdict B is now shown only when a proxy header confirms REMOTE_ADDR; otherwise the result is inconclusive.
* Fixed: IP addresses followed by a port were not hidden in the copied report.
* Updated the Cloudflare range snapshot date.
* Tested up to WordPress 7.2.

= 1.0.0 =
* First release: clear A/B/C/D verdict, side-by-side header table, read-only Wordfence comparison, direct-origin warning, copy-and-paste support report with IP masking on by default, Diagnostics and Settings tabs with Help tabs, multisite support, and translation-ready strings.
