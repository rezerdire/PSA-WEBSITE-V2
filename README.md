<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Unregistered PSA ID email delivery

Run `php artisan migrate` to create the email batch history tables. Bulk sends run through Laravel's queue; keep a worker running with `php artisan queue:work` (or the production process supervisor) to deliver them. In the admin panel, open **Unregistered PSA IDs** and choose **Bulk send history** to view live progress and recipient outcomes. The dashboard's **Unregistered PSA Email Delivery** metric counts recipients whose email send was accepted by the configured mail transport.

## Annual Convention evaluation master list

Run `php artisan migrate` to create the unified `master_lists` table, then import both CSVs from `public/masterlist` with `php artisan masterlist:import`. Optional positional paths let you use alternate files: `php artisan masterlist:import path/to/members.csv path/to/nonmembers.csv`. The import replaces non-VIP entries, updates matching VIP entries from the CSVs, and retains VIP details and VIP-only entries.

To refresh only nonmembers, run `php artisan masterlist:import-nonmembers` (or pass an alternate CSV path as the first argument). This replaces non-VIP nonmember entries without removing members; matching VIP details and VIP-only entries are retained.

Import the consolidated VIP workbook with `php artisan masterlist:import-vip "path/to/AC2026 VIP MASTERLIST - Official_consolidated.xlsx"`. It reads the Summary sheet and matches existing records by PSA ID or, when absent, payment reference. VIPs without a PSA ID are retained but cannot access the evaluation form until an administrator adds one.

Rows missing a first or last name in the CSV are skipped with their row numbers; correct the source files and re-import to include them. After a PSA ID is verified, the evaluation page displays the matching name.

After the response sheet confirms an evaluation, the attendee can preview the personalized certificate in a new tab or use the red PDF button to download it. PDF preview depends on browser support; if Facebook's in-app browser cannot open it, use Chrome or Safari. The certificate and filename use the master-list name with a middle initial and `, MD`; a missing middle name is omitted. The certificate uses `payment_ref_no` in the template's Refno field; a missing reference is shown as `N/A`. Downloads and previews recheck the response sheet and use the PSA ID in the filename. The Roboto name is 27.1 pt, reduced only when needed to fit.

If a browser opens the certificate URL directly, it returns to the evaluation page so the attendee can verify their PSA ID again.

In Filament, **Certificate Download History** records public certificate requests, previews, eligibility denials, and errors. The count is the number of download PDFs prepared by the server for the PSA ID; previews are separate. A prepared PDF does not confirm that the browser received or saved it, and browser cancellations are not observable. History starts after the migration is deployed and does not include admin-initiated downloads.

Deploy `resources/certificates/annual_cert_blank.png` and `resources/fonts/Roboto-Regular.ttf` with the application. Certificate generation creates `storage/framework/cache` if missing; the web server must have permission to create and write to it for Dompdf's font cache. If a certificate download returns HTTP 500, check the deployment's Laravel error log for the underlying exception.

When an eligible visitor opens the Google Form, their PSA ID is temporarily stored in their browser. Add the evaluation page URL to the Google Form confirmation message; returning through that link in the same browser automatically checks the ID once and clears it from browser storage. If storage is blocked, visitors can enter the ID manually.

In the Filament admin panel, **Evaluation Master List** lets administrators search, filter, create, edit, and delete entries. Each row also offers a certificate download directly from the master list, without checking the evaluation response sheet; members have green type badges and nonmembers have red badges. CSV imports replace non-VIP entries, including manual changes to those entries.

## Booth check-in

Booth QR check-in is closed because the event has ended. QR links display the raffle notice, and check-in submissions are rejected. Existing visits remain available through the booth checker and admin panel.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
