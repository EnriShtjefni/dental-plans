# Dental Plans

Treatment plans for dental clinics that treat foreign patients (dental tourism).

The dentist uploads the panoramic X-ray, clicks the teeth on a 32-tooth chart, picks treatments from the clinic's price list and groups them into visits. The patient gets a private link that shows the plan in their language:

- the X-ray, the chart and the diagnosis;
- one page per visit, with prices and the healing time before the next visit;
- an animation of the treatment step by step on their own teeth;
- an "Accept plan" button;
- a branded PDF.

Built with Laravel 13, Inertia 3, Vue 3 and Tailwind 4 (from the official Vue starter kit).

## Features

- **Clinic:** sign-up creates the clinic with an example price list (Albanian prices in EUR, editable). Settings cover logo, brand colour, contacts and WhatsApp, currency with exchange rates, and patient texts (welcome, warranty, payment, about us) in 5 languages.
- **Plan editor (`/plans/{id}/edit`):**
  - Diagnosis per tooth: caries and fillings per surface (M/O/D/B/L), missing, crown, root canal, implant…
  - Treatments per tooth, per jaw, per area or once.
  - Visits with days at the clinic and healing time.
  - Currency, discount and preliminary-plan note.
  - Autosave, duplicate (to offer an alternative plan), and send by WhatsApp, email or link.
- **Patient page (`/p/{token}`):**
  - Mobile first, no login.
  - English, Italian, German, French and Albanian.
  - The clinic sees when the plan was opened and when it was accepted.
- **PDF (`/p/{token}/pdf`):**
  - A4: cover, welcome, current situation, diagnosis, one page per visit, price summary, "Your plan in motion" (PLAY image + QR code to the animation), treatments explained, warranty, back cover.
  - Real text, not images.
- **Appointments (`/appointments`):** staff write down appointments made by phone (name, phone, date, time). Patients get an automatic reminder SMS or WhatsApp message in their language. See "Appointment reminders" below.
- **Medical forms (`/forms`):** replace the paper forms. The patient reads, fills in and signs the medical history and the consent to treatment on the clinic's tablet, with the dentist's help.
  - In the patient's language. Name, birth date, phone and the treatments of their plan are already filled in.
  - A signed form is saved with the patient, with the wording they signed. The clinic can read it in another language, print it or delete it, but not change it.
- **Animation:** 2D SVG drawn in code, so there are no paid assets.
  - Shows extraction, implant, abutment, crown, bridge, filling, inlay, root canal, post, veneer, sinus lift, bone graft, cleaning, whitening, denture and All-on-4/6.
  - On phones it zooms on the jaw being treated.

## Requirements

- PHP 8.3+ with `pdo_mysql`, `gd` (and `imagick` to convert TIFF X-rays), Composer
- Node 20+ and npm
- MySQL 8 (or MariaDB / PostgreSQL)
- Google Chrome or Chromium, used to print the PDFs

## Setup

```bash
composer install
npm install
cp .env.example .env   # then set DB_* and BROWSERSHOT_CHROME_PATH
php artisan key:generate
php artisan migrate --seed   # demo data: demo@example.com / password
php artisan storage:link     # clinic logos
npm run build
```

Run everything for development (server on port 8010, queue, logs, Vite):

```bash
composer run dev
```

Open http://localhost:8010.

### Notes

- **PDFs:** headless Chrome opens `/p/{token}/print` on this same server and prints it, so the server must handle several requests at once.
  - Locally: `PHP_CLI_SERVER_WORKERS=4` plus `php artisan serve --no-reload`. `composer run dev` already does this.
  - In production use PHP-FPM.
  - Set `BROWSERSHOT_CHROME_PATH` (e.g. `/usr/bin/google-chrome`), and `BROWSERSHOT_NO_SANDBOX=true` if Chrome runs as root.
  - Generated PDFs are cached in `storage/app/private/pdfs` until the plan changes.
- **MySQL 8.4 on this Mac:** the MacPorts PHP build cannot use `caching_sha2_password`, so the app's MySQL user `dental_plans` uses `mysql_native_password`.
- **Privacy:**
  - X-rays are private files (`storage/app/private/xrays`), served only to the clinic or through the patient's secret link.
  - Patient pages are `noindex`.
  - Treat the data as health data (GDPR / Albanian Law 124/2024).

## Appointment reminders

When an appointment is saved, its reminders are planned at the times set in **Clinic settings → Appointment reminders** (default: 1 day and 2 hours before).

- Nothing is sent at night (21:00–08:00, clinic time zone). Those reminders go out at 19:00 the evening before.
- At most one reminder per day.
- Reminders whose time has already passed are not created; staff can press "send now".
- Moving, cancelling or completing an appointment updates its pending reminders. Changing the reminder settings re-plans upcoming appointments.
- The text is in the appointment's language and can be changed per language in the clinic texts. Placeholders: `:name`, `:date`, `:time`, `:clinic`, `:phone`, `:address`.
- Phone numbers can be typed locally (`069 123 4567`); the clinic's country code (default +355) is added.

`php artisan reminders:send` sends due reminders. The scheduler runs it every minute.
- Locally: `composer run dev` starts the scheduler.
- On a server, add the Laravel cron entry:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

**Sending channel** (`.env`, `REMINDERS_DRIVER`):

| Driver | What happens | Needs |
|---|---|---|
| `log` (default) | Test mode: the message is recorded and shown as "sent (test)", but not delivered | nothing |
| `infinireach` | SMS or WhatsApp from **each clinic's own number** through InfiniReach (its Android app sends them). One InfiniReach account for the whole platform; each clinic connects its phone to it once and enters its number in Clinic settings → Appointment reminders | `INFINIREACH_API_KEY` (Automations → API Keys). Optional default for clinics without a number: `INFINIREACH_FROM`, `INFINIREACH_CHANNEL` |
| `smsgate` | SMS sent by your own Android phone, so your SIM number is the sender. Uses the free app "SMS Gateway for Android" (sms-gate.app) | `SMSGATE_USERNAME`, `SMSGATE_PASSWORD` (shown in the app). The phone must stay on and online. |
| `twilio` (recommended) | SMS under **each clinic's name** (e.g. "SmileTirana"), set in Clinic settings → Appointment reminders, suggested from the clinic name. Clinics set nothing up. Albanian ë/ç are sent as e/c so one SMS holds 160 characters. Albania: no sender-name registration needed. Italy may show a number instead of the name | `TWILIO_SID`, `TWILIO_TOKEN`; optional `TWILIO_FROM` (a Twilio number, used where names are not allowed) |
| `whatsapp` | WhatsApp through Meta's WhatsApp Business Cloud API | `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_TEMPLATE` |

For WhatsApp, businesses can only start a chat with an approved template. In WhatsApp Manager, create a "utility" template named like `WHATSAPP_TEMPLATE` for each language you use (en, it, de, fr, sq) with 4 variables, for example: `Hello {{1}}, this is a reminder of your appointment at {{2}} on {{3}} at {{4}}.` ({{1}} name, {{2}} clinic, {{3}} date, {{4}} time).

## Where things are

| What | Where |
|---|---|
| Tooth-state model: diagnosis + plan items → state after each visit, animation steps | `resources/js/lib/chart.ts` |
| Tooth shapes and layout (SVG) | `resources/js/components/teeth/geometry.ts` |
| Chart, one tooth, animation player | `resources/js/components/teeth/` |
| Editor | `resources/js/pages/plans/Edit.vue` |
| Patient page / print page | `resources/js/pages/share/Plan.vue`, `PlanPrint.vue` |
| Patient-facing translations | `lang/{en,it,de,fr,sq}/plan.php` |
| Default price list | `app/Support/DefaultPriceList.php` |
| Plan data for all pages | `app/Services/PlanPresenter.php` |
| PDF generation | `app/Services/PlanPdf.php` |
| Reminder timing / text / sending | `app/Services/Reminders/` |
| Appointments page | `resources/js/pages/appointments/Index.vue` |
| Medical forms: questions and required answers | `app/Support/FormTemplate.php` |
| Medical forms: wording | `lang/{en,it,de,fr,sq}/forms.php` |
| Medical forms: tablet page | `resources/js/pages/tablet/Form.vue` |

## Checks

```bash
php artisan test              # uses the dental_plans_test database
vendor/bin/phpstan analyse    # static analysis
vendor/bin/pint               # PHP code style
npm run types:check           # Vue / TypeScript types
```
