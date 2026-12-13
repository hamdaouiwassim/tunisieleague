# Mobile Push Notifications Plan (Background & Closed App)

Currently, `mobile/lib/services/notification_service.dart` polls `/api/v1/notifications-feed` using a `Timer.periodic` every 25 seconds and displays alerts via `flutter_local_notifications`. Because Android pauses or kills Dart isolates when the app is closed or the device sleeps, notifications stop arriving once the app is not open.

Below are the two options to deliver notifications when the app is in the background or completely closed.

---

## Comparison

| Feature | Option 1: Firebase Cloud Messaging (FCM) | Option 2: Android `workmanager` |
| --- | --- | --- |
| **Delivery Speed** | Instant (1–2 seconds) | Delayed (minimum **15-minute** OS interval) |
| **Works When App Is Killed** | Yes (via Google Play Services) | Yes, subject to OEM battery optimization |
| **Live Match Commentary & 70' MOTM** | Ideal | Not suitable (too slow) |
| **Battery Impact** | Minimal (push-based) | Moderate (periodic background wakeups) |
| **External Dependencies** | Free Firebase project + Service Account | None |

---

## Option 1: Firebase Cloud Messaging (FCM) — Recommended

Best for real-time goals, live commentary, 70th-minute Man of the Match voting prompts, and breaking news.

### 1. Firebase Console Setup
1. Create a project in the [Firebase Console](https://console.firebase.google.com/).
2. Register an Android app using the `applicationId` from `mobile/android/app/build.gradle` (or `build.gradle.kts`).
3. Download `google-services.json` and place it in `mobile/android/app/google-services.json`.
4. Go to **Project Settings → Service Accounts** and generate a new private key JSON file for the Laravel backend (keep it outside git, e.g., `storage/app/firebase-credentials.json`).

### 2. Flutter App (`mobile/`)
1. Add dependencies to `mobile/pubspec.yaml`:
   - `firebase_core`
   - `firebase_messaging`
2. Configure the Google Services Gradle plugin in `mobile/android/settings.gradle` / `mobile/android/app/build.gradle`.
3. Initialize Firebase in `mobile/lib/main.dart` and register a top-level `@pragma('vm:entry-point')` background message handler.
4. **Topic Subscriptions** (simplest approach for clubs/matches/news):
   - Subscribe everyone to `news` and `matches`.
   - When the user favorites a club or match, call:
     - `FirebaseMessaging.instance.subscribeToTopic('club_<id>')`
     - `FirebaseMessaging.instance.subscribeToTopic('match_<id>')`
   - Unsubscribe when unfavorited.
   - *(Alternative)*: Send the FCM device token + favorite IDs to a Laravel `POST /api/v1/device-tokens` endpoint if you need per-user targeting.
5. **Notification Tap Deep-Linking**:
   - Handle `FirebaseMessaging.onMessageOpenedApp` (app in background) and `FirebaseMessaging.instance.getInitialMessage()` (app launched from terminated state).
   - Reuse the existing deep-link payload routing in `NotificationService` (`news:<slug>`, `match:<slug>`, etc.) so tapping a push opens the exact article or match page.
   - For foreground messages (`FirebaseMessaging.onMessage`), continue displaying them via `flutter_local_notifications` (including article thumbnail / commentary icon).

### 3. Laravel Backend
1. Install an FCM client (e.g. `kreait/laravel-firebase`) or send signed requests to the FCM HTTP v1 API.
2. Add `FIREBASE_CREDENTIALS=storage/app/firebase-credentials.json` to `.env`.
3. Dispatch push notifications (ideally via queued jobs or Observers/Controllers) on these events:
   - **New News Article Published** → send to topic `news` with `image` thumbnail URL and `data: { type: 'news', slug: ... }`.
   - **Match Created / Started / Finished** → send to topic `matches` (and `club_<home_id>`, `club_<away_id>`) with `data: { type: 'match', slug: ... }`.
   - **Live Match Commentary Added** → send to `match_<id>`, `club_<home_id>`, `club_<away_id>`.
   - **70th-Minute Man of the Match Prompt** → check in the `routes/console.php` `everyMinute()` scheduler for live matches reaching minute 70 (tracking a `motm_notified_at` column so it fires once) and push to `match_<id>` / `club_*`.

---

## Option 2: Local Background Polling with `workmanager`

Useful only if you want **zero external services** and can tolerate delayed notifications (news & final scores, not live commentary).

### 1. Flutter Setup (`mobile/`)
1. Add `workmanager` to `mobile/pubspec.yaml`.
2. Define a top-level `@pragma('vm:entry-point') void callbackDispatcher()` that:
   - Initializes `SharedPreferences` and `FlutterLocalNotificationsPlugin`.
   - Calls `ApiService().fetchNotificationsFeed(...)` using saved favorite `club_ids` and `match_ids`.
   - Compares returned items against stored seen IDs (`last_news_id`, `seen_commentary_ids`, etc.).
   - Shows local notifications for unseen items and updates `SharedPreferences`.
3. Register the periodic task on startup:
   ```dart
   Workmanager().registerPeriodicTask(
     'tunisie-league-notif-poll',
     'checkNotificationsFeed',
     frequency: const Duration(minutes: 15),
     constraints: Constraints(networkType: NetworkType.connected),
   );
   ```

### 2. Limitations to Keep in Mind
- Android enforces a **hard minimum interval of 15 minutes** for periodic `WorkManager` tasks.
- Battery optimization / Doze mode on devices (Xiaomi, Samsung, Huawei, Oppo) may further defer or skip background runs unless the user disables battery optimization for the app.
- Because of the 15+ minute delay, live match events (goals, cards, 70' MOTM voting) will often arrive too late to feel real-time.
