# Deploy to cPanel / reseller hosting

Local development uses Docker; production does not need Docker.

## Recommended server layout

```text
/home/ACCOUNT/apps/example/
    composer.json
    composer.lock
    config/
    packages/
    vendor/
    web/
        index.php
        wp-config.php
        wp/
        app/

Domain document root -> /home/ACCOUNT/apps/example/web
```

The key requirement is that the public document root points to `web/`, not to the Bedrock project root.

## Deployment sequence

1. Run `bin/deploy-check` locally.
2. Run `bin/build-release`.
3. Create a MariaDB database/user in cPanel.
4. Upload/extract the release outside the public document root where possible.
5. Point the domain document root to the release's `web/` directory.
6. Create production `.env` from `.env.example` and use production database credentials/HTTPS URLs.
7. Run `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` over SSH if the release was not built with vendor included.
8. Run `wp --path=/home/ACCOUNT/apps/example/web/wp core is-installed` and the required database migrations/updates.
9. Run `wp acorn migrate --force` for domain modules that use Acorn migrations.
10. Flush rewrite/object caches and verify cron.

## WordPress Site Health

- **Background updates.** This project manages WordPress core and Composer dependencies through releases. Apply security updates through Composer, verify the release, and deploy it. Site Health reports that automatic updates are disabled under this configuration.
- **PHP extensions.** In cPanel, check the PHP version assigned to the domain and enable `fileinfo`, `imagick`, `zip`, and `intl` for that version. Availability depends on the hosting plan. Verify the extensions in Site Health under Info → Server, since the command-line PHP configuration can differ from the web server's.
- **Database version.** Check the actual engine and version under Info → Database. Ask the host which supported upgrade is available for that engine, and verify a database backup and a staging upgrade before scheduling a production migration.
- **Page cache check returns HTTP 401.** Check the access and error logs for the Site Health request to the homepage. Verify whether directory privacy, a reverse proxy, or a security rule requires authentication. Keep authentication on private environments. On a public site, retest the homepage's cache headers once the homepage request succeeds. If adding page caching for WooCommerce, exclude the cart, checkout, account pages, and personalized sessions.
- **Search indexing.** Enable indexing in Settings → Reading only for a site intended for public search. Check the production homepage for a `noindex` directive after the change.
- **Default theme.** Include an official WordPress default theme in the release as an inactive fallback. For WordPress 7.2, the core default is Ipsum.
- **Jetpack Connection Tokens.** Expand the check for the detailed error and identify which plugin uses the connection before changing it. If a payment or another service depends on it, verify the integration after reconnecting.

## Cron

For a serious WooCommerce site, set `DISABLE_WP_CRON=true` and add a real cPanel cron, for example every five minutes:

```bash
cd /home/ACCOUNT/apps/example && /usr/local/bin/wp --path=web/wp cron event run --due-now >/dev/null 2>&1
```

Confirm the actual WP-CLI path on the hosting account with `which wp`.

## Docket Cache

Docket Cache is included in the release. Enable Zend OPcache for the domain's web PHP handler in cPanel, and make sure PHP can write to `web/app` and `web/app/cache`.

When migrating an existing installation, check `web/app/object-cache.php`. If its header identifies Redis Object Cache, move the file outside the document root before running WordPress or WP-CLI. Deactivate and remove any manually installed `redis-cache` plugin. The release excludes generated object-cache files, so an existing Docket Cache drop-in can stay in place when deploying over the site.

After deploying, run from the project root:

```bash
wp --path=web/wp plugin activate docket-cache
wp --path=web/wp cache dropin:enable
wp --path=web/wp cache status
```

Verify that Docket Cache reports **Enabled**, the web dashboard reports that OPcache is available, and the cart and checkout work in a fresh browser session. If the host provides a full-page cache, use it for public storefront pages and keep its object-cache feature disabled. Exclude personalized WooCommerce sessions, the cart, checkout, and account pages from full-page caching.

## Latvia checkout payments

The release includes MakeCommerce for Visa/Mastercard, Swedbank Latvia and Revolut bank payments. Activate the plugin, connect the MakeCommerce merchant account in WooCommerce settings, and enable bank and card payments. Use the Latvia checkout configuration and keep MakeCommerce delivery methods disabled if the existing WooCommerce shipping methods handle fulfilment.

For PayPal, connect the existing WooCommerce PayPal Payments plugin to a PayPal Business account. Use each provider's test account on a reachable HTTPS staging site and verify both the checkout return and the payment notification before enabling live payments.

## Primary-domain limitation

If cPanel does not allow the primary domain document root to point at the Bedrock `web/` directory, use an addon/subdomain with configurable document root or ask the hosting provider to change it. Avoid exposing the whole project root under `public_html`.
