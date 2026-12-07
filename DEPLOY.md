# Deployment — GitHub na cPanel (irisbakery.co.tz)

- Code: https://github.com/jozeemadili/bakery_sales_manager (branch `main`)
- Server: cPanel user `irisbjtl`, PHP 8.4 (`/opt/cpanel/ea-php84/root/usr/bin/php`)
- App: `~/bakery-app` (nje ya web root) · Web root: `~/public_html` (index.php yetu inaelekeza `~/bakery-app`)
- Database: SQLite `~/bakery-app/database/database.sqlite` (unaweza kuhamia MySQL baadaye — angalia `.env.production.example`)

## Mara ya kwanza (cPanel → Terminal)
```bash
git clone https://github.com/jozeemadili/bakery_sales_manager.git ~/bakery-app
bash ~/bakery-app/scripts/deploy-cpanel.sh
/opt/cpanel/ea-php84/root/usr/bin/php ~/bakery-app/artisan app:make-super-admin email-yako@example.com
```
Amri ya mwisho inakuuliza password ya Super Admin (andika mwenyewe, haionekani).

## Kila update
Kwenye kompyuta:
```bash
git push origin main
```
Kwenye cPanel Terminal:
```bash
bash ~/bakery-app/scripts/deploy-cpanel.sh
```
Script inafanya: `git pull`, `composer install`, `.env` + APP_KEY (mara ya kwanza), `migrate`, kunakili `public/` kwenda `public_html`, link ya `storage`, na `optimize`.

## GitLab (hiari)
```bash
git remote add gitlab https://gitlab.com/<user>/bakery_sales_manager.git
git remote set-url --add --push origin https://github.com/jozeemadili/bakery_sales_manager.git
git remote set-url --add --push origin https://gitlab.com/<user>/bakery_sales_manager.git
```
Baada ya hapo `git push origin main` inaenda GitHub na GitLab pamoja.
