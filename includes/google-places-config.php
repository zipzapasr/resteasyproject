<?php
/**
 * Google Places credentials for review syncing.
 *
 * places_api_key — Places API (New). HTTP-referrer restriction is OK.
 *   Must have "Places API (New)" enabled on the Google Cloud project.
 *   If live fetch returns PERMISSION_DENIED / 403, re-enable that API and confirm billing.
 *
 * places_legacy_api_key — REQUIRED for fetching the newest Google reviews.
 *   Place Details (Legacy) is the only endpoint that supports reviews_sort=newest.
 *   Referrer-restricted keys are rejected by this API (REQUEST_DENIED).
 *
 *   Setup (Google Cloud Console → APIs & Services → Credentials):
 *   1. Create a new API key (do not reuse the Maps/referrer key above).
 *   2. Enable "Places API" (legacy) AND "Places API (New)" on the project.
 *   3. Application restriction: "None", or "IP addresses" with this server's public IP.
 *   4. Paste the key into places_legacy_api_key below (or set GOOGLE_PLACES_LEGACY_KEY).
 */
return array(
    'place_id' => 'ChIJ20vQ2H_K1WoROevGTy-Tj8Y',
    'places_api_key' => 'AIzaSyCC_r5F1eC4o7ct4filjaurPn1Zxcre_Kk',
    'places_legacy_api_key' => 'AIzaSyABn99fB_qLxQrqdWD_oBpGPOvyolDVJLo',
    'referer' => 'https://resteasyservices.com.au/',
);
