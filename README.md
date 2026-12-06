# NPI University of Bangladesh | Web platform

Public baseline for design review. The existing interface is preserved for comparison. Review previews are in [docs/design-review](docs/design-review/).

স্বতন্ত্র redevelopment repository। বিশ্ববিদ্যালয়ের public site, departmental publishing ও administrative CMS একই Laravel application-এ চলে। ওয়েবসাইটের ভাষা ইংরেজি। রিভিউ ও হস্তান্তরের নোট বাংলায়।

- [ডিজাইন, পেজ কভারেজ ও সিস্টেম অডিট](docs/PLATFORM-REVIEW.md)
- [স্বয়ংক্রিয় মোবাইল ও ডেস্কটপ ডিজাইন রিভিউ](../../actions/workflows/design-review.yml)
- [বিল্ড, স্ট্যাটিক অ্যানালাইসিস ও টেস্ট](../../actions/workflows/ci.yml)
- [পুরোনো সিস্টেম থেকে ডেটা মাইগ্রেশন](docs/DATA-MIGRATION.md)

## Local development

Use PHP 8.2 with the extensions required by Composer, Composer 2 and Node 22. From a fresh checkout on Linux or macOS:

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm ci
npm run build
php artisan serve
```

Open the address printed by Artisan. For a new local editor account set ADMIN_EMAIL and ADMIN_PASSWORD privately in .env before seeding. The panel is at /admin. For populated design previews run `php artisan db:seed --class=ShowcaseContentSeeder` only in a disposable local database. The showcase includes example people, contacts, images and academic content.

## Verification

```sh
vendor/bin/pint --test
php -d memory_limit=1G vendor/bin/phpstan analyse
vendor/bin/pest
npm run build
```

The design review workflow creates a separate SQLite database, requests the published sitemap entries and captures representative screens with Chromium. Its downloadable artifact includes PNGs and a JSON report. This repository has no automatic production deployment.
