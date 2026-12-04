# The Gold Standard — Insurance Sales CRM (Phase 1)

Laravel 13 (PHP 8.3) build of the Insurance Sales CRM spec v3.0 (23 Nov 2026),
owner Bonn Jean Karlot Caro Quiroz. Live warm transfers from lead vendors to
licensed agents via one shared DID, per-agent back-to-back queues, policy /
carrier tracking, retention, chargeback rescue, and an owner command center.

## Phase 0 — done (2026-12-01)

- Laravel scaffold + Bootstrap 5.3 / AdminLTE 4 layout (CDN) with the Gold
  Standard theme (dark sidebar, gold accent). No paid template.
- Auth (Laravel UI, Bootstrap) + 5 roles via Spatie Permission, enforced at
  route/middleware level with query-level scoping in the dashboards:
  Owner, VP, LOA Closer, Lead Vendor, Retention Officer.
- 29 migrations (19 CRM tables from the spec + permission/default tables):
  `php artisan migrate --seed` builds the whole database from scratch.
  Verified on SQLite here; production target is MySQL 8 (see `.env.example`).
- Seeders: 5 roles + permissions, 6 test users (below), demo carrier/product,
  vendor, team, 2 licensed agents (TX), owner settings (queue capacity 2,
  max wait 5 min).
- Telephony: `TelephonyProviderInterface` with `NullTelephonyProvider`
  (demo mode — walks the transfer legs in the database, places no real
  call) and `TwilioTelephonyProvider` (live warm transfers via the Twilio
  Calls API from one shared DID; credentials + provider choice in
  Admin > Settings, webhooks signature-checked). M0 needs the company
  Twilio account + a public webhook URL to prove live calls.
- 6 feature tests, all passing (`php artisan test`): each role lands on its
  own dashboard, a role cannot open another role's dashboard, guests go to login.
- Live smoke-tested: login page 200, owner login works, owner dashboard 200.

## Run it

```bash
cp .env.example .env   # set DB_CONNECTION=mysql for MySQL 8, or sqlite for local dev
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Test logins (password for all: `password`):

| Role | Email |
| --- | --- |
| Owner | owner@example.test |
| VP | vp@example.test |
| LOA agent | agent1@example.test / agent2@example.test |
| Vendor | vendor@example.test |
| Retention Officer | retention@example.test |

## Honest limits

- No real phone calls yet. `TELEPHONY_PROVIDER=null` is demo mode only.
  The M0 proof (2 concurrent live warm transfers + a 3rd call queued behind a
  busy agent) needs the company Twilio account (SID + Auth Token + Twilio
  number) and a public webhook URL (ngrok while demoing locally).
- `.env` is never committed; only `.env.example` is. Database is built only
  through migrations + seeders — never manual phpMyAdmin tables.

## Next

- M0 telephony proof (Twilio provider is built — needs the company Twilio account + a public webhook URL for the live demo).
- M1 Calling + Roles: Vendor Transfer Desk, Closer Workstation, live status,
  Transfer Now / Add to Queue, FIFO queue + reservation lock, screen-pop,
  call logs, OneTimeSecret.
- M2 Policy + Retention, M3 Money + Owner/VP, M4 Hardening + Launch.
