# CivicSauti mobile client

The Flutter app uses the Laravel API in `../web` for account authentication, report categories, anonymous report submission and tracking, private evidence uploads, and account-linked reports. Sanctum access tokens are stored with `flutter_secure_storage`; report data is loaded from the API rather than bundled demo records.

## Run locally

Start the Laravel API from `web`:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

In another terminal, run the app from `app`:

```powershell
flutter pub get
flutter run
```

The default API URL targets the Android emulator host at `http://10.0.2.2:8000/api/v1`. Override it for other targets:

```powershell
flutter run --dart-define=CIVICSAUTI_API_URL=http://127.0.0.1:8000/api/v1
```

Use the development machine's LAN address for a physical Android device. Local HTTP is enabled only in Android debug builds. iOS devices require an HTTPS API endpoint. Release builds reject non-HTTPS API URLs; provide the production endpoint with `--dart-define=CIVICSAUTI_API_URL=https://your-api-host/api/v1`.

## Validate

```powershell
dart format lib test
flutter analyze
flutter test
```
