# Deployment — GitHub, GitLab na cPanel

## 1. Remotes (GitHub + GitLab)
Project ina remotes mbili, na `origin` inasukuma (push) kwenda zote mbili kwa amri moja:

```bash
git remote add github  https://github.com/<github-user>/bakery-sales-manager.git
git remote add gitlab  https://gitlab.com/<gitlab-user>/bakery-sales-manager.git
git remote add origin  https://github.com/<github-user>/bakery-sales-manager.git
git remote set-url --add --push origin https://github.com/<github-user>/bakery-sales-manager.git
git remote set-url --add --push origin https://gitlab.com/<gitlab-user>/bakery-sales-manager.git
git push -u origin main      # inaenda GitHub na GitLab pamoja
```

## 2. cPanel (mara ya kwanza)
1. **PHP 8.3+**: cPanel → *MultiPHP Manager* → chagua PHP 8.3 kwa domain/subdomain.
2. **Database**: cPanel → *MySQL Databases* → tengeneza DB + user, mpe ALL PRIVILEGES.
3. **Git**: cPanel → *Git Version Control* → *Create* → Clone URL ya GitHub
   (repo ikiwa private, weka deploy key: cPanel → *SSH Access* → generate key → iongeze GitHub *Settings → Deploy keys*,
   na tumia SSH URL `git@github.com:<github-user>/bakery-sales-manager.git`).
   Repository path: `repositories/bakery-sales-manager`.
4. **Document root**: cPanel → *Domains* → domain/subdomain → document root = `bakery-app/public`.
   (Wildcard subdomain `*.domain.com` pia ielekezwe `bakery-app/public` tukiwasha subdomain kwa kila bakery.)
5. **.env**: kupitia *File Manager* au *Terminal*, tengeneza `~/bakery-app/.env` kutoka `.env.example`:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-yako
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_DATABASE=cpaneluser_bakery
   DB_USERNAME=cpaneluser_bakery
   DB_PASSWORD=...
   SUPERADMIN_EMAIL=...
   SUPERADMIN_PASSWORD=...
   ```
6. *Git Version Control* → *Manage* → *Pull or Deploy* → **Update from Remote** kisha **Deploy HEAD Commit**.
   `.cpanel.yml` inakopi code kwenda `~/bakery-app`, inaendesha `composer install`, `migrate`, `storage:link`, `optimize`.
7. Mara ya kwanza tu (Terminal):
   ```bash
   cd ~/bakery-app && php artisan key:generate && php artisan db:seed --force
   ```

## 3. Kila update
```bash
git push origin main
```
Kisha cPanel → *Git Version Control* → *Update from Remote* → *Deploy HEAD Commit*.

> Kama host inatumia path nyingine ya PHP/Composer, badilisha `PHP=` na `COMPOSER=` ndani ya `.cpanel.yml`
> (angalia kwa `which php` au `ls /opt/cpanel/ea-php*/root/usr/bin/php` kwenye Terminal ya cPanel).
