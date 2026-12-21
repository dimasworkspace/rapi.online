# Rapi mobile beta

This Capacitor shell packages the existing `rapi-fixed` web app for Android and iOS. The application ID `com.rapi.app` is provisional and must be checked for availability before a store release.

## Prepare the app

```sh
npm install
npm run add:android
npm run sync
```

`npm run sync` copies only the frontend files into the Android native web bundle and includes the app-link bridge. On macOS, run `npm run sync:ios` to finish syncing the generated iOS project. Android builds need Android Studio and a supported JDK. iOS builds and TestFlight uploads require Xcode on macOS or a configured cloud build service.

The generated `www` directory is ignored. Do not commit signing keys, provisioning profiles, or signed APK/IPA files.

## Beta distribution

- Android: create a signed APK and host it on an HTTPS download page. Users must approve Android's install-from-browser prompt.
- iOS: upload a signed build to TestFlight and configure an invitation link. iOS does not allow general-purpose direct IPA installation from a web page.
- Set both HTTPS URLs in `rapi-fixed/mobile-distribution.js` before publishing the web install page. Keep `mobileHandoffEnabled` false until the Edge Function is deployed and both platform link associations are verified.

## QR login handoff

The web app requests a short-lived, single-use code for the signed-in user. The QR uses an HTTPS App Link / Universal Link on the Rapi domain; after the domain is verified, the native app exchanges the code through the `mobile-auth-handoff` Supabase Edge Function and verifies the returned magic-link token. The QR code itself never contains a Supabase session token. Do not pass handoff codes through an unverified custom URL scheme.

Before enabling this flow in production:

1. Apply the migration and deploy the Edge Function from `rapi-fixed`.
2. Set `MOBILE_AUTH_ALLOWED_ORIGINS` to the exact web origin plus `capacitor://localhost` and the local development origin.
3. Configure Android App Links with the release signing certificate fingerprint and iOS Universal Links with the Apple Team ID in the domain's `assetlinks.json` and `apple-app-site-association` files.
4. Do not send login codes through custom URL schemes. Only enable QR handoff after both platforms verify the HTTPS domain association.
5. Configure the Supabase project's allowed redirect URLs for the web and mobile recovery flows.
6. Add the actual APK/TestFlight URLs. Until then, the install page intentionally reports that beta downloads are unavailable.

The session handoff code expires after five minutes and can be consumed only once. If it expires before installation finishes, create a new QR code from the web app.
