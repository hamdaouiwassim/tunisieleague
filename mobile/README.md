# TunisieLeague Flutter Android App

Arabic RTL Flutter Android client for **TunisieLeague**, matching the web UI colors (`#F8FAFC` slate-50 background, `#0F172A` slate-900 text/score pills, `#DC2626` / `#B91C1C` crimson accents, `#059669` emerald badges, and bundled local `Cairo` fonts).

## Setup & Run

1. Install the [Flutter SDK](https://docs.flutter.dev/get-started/install/macos) and Android Studio / Android SDK.
2. Start the Laravel backend from the repository root:
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
3. Run the Flutter app on an Android emulator or device:
   ```bash
   cd mobile
   flutter pub get
   flutter run
   ```
   By default (`ApiService.baseUrl`), it connects to `http://10.0.2.2:8000/api/v1` (Android Emulator localhost). To target production or a LAN IP:
   ```bash
   flutter run --dart-define=API_BASE_URL=https://tunisieleague.tn/api/v1
   ```
4. Build a release APK:
   ```bash
   flutter build apk --release --dart-define=API_BASE_URL=https://tunisieleague.tn/api/v1
   ```
