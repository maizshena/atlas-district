# Concert District Mobile

Expo React Native client, TypeScript, generated OpenAPI types, Expo SecureStore token persistence.

## Requirements

- Node.js 20.19+
- Android Studio Android SDK/emulator or Expo Go on an Android device
- Laravel API reachable from device

## Setup

```bash
cd mobile
npm install
cp .env.example .env
```

Set `EXPO_PUBLIC_API_URL`:

- Android emulator: `http://10.0.2.2:8000/api`
- iOS simulator: `http://127.0.0.1:8000/api`
- Physical device: `http://<development-computer-lan-ip>:8000/api`

For physical device, run Laravel on LAN:

```bash
php artisan serve --host=0.0.0.0
```

## Run

```bash
cd mobile
npm start
```

Press `a` for Android emulator. Expo Go can scan Metro QR on physical Android. Direct Android launch:

```bash
npm run android
```

## Regenerate OpenAPI types

From repository root:

```bash
php artisan scramble:export --path=storage/app/private/openapi.json --fail-on-unknown
cd mobile
npm run types:api
```

## Verify and build

```bash
cd mobile
npm run typecheck
npm run build:android
```

## Screens

- Login, registration, OTP verification
- Searchable paginated events, detail, active announcements
- Ticket categories, idempotent order creation, simulated payment, countdown
- Secure ticket QR from `ticket_code`
- Organizer/admin camera gate scan with valid, used, wrong-event, and missing-ticket outcomes

Token stored in Expo SecureStore. Gate needs organizer/admin account, event ID, and camera permission.
