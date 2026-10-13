<?php

function resteasy_get_google_places_config()
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $defaults = array(
        'place_id' => 'ChIJ20vQ2H_K1WoROevGTy-Tj8Y',
        'places_api_key' => 'AIzaSyCC_r5F1eC4o7ct4filjaurPn1Zxcre_Kk',
        'places_legacy_api_key' => '',
        'referer' => 'https://resteasyservices.com.au/',
    );

    $file = __DIR__ . DIRECTORY_SEPARATOR . 'google-places-config.php';
    if (is_readable($file)) {
        $loaded = include $file;
        if (is_array($loaded)) {
            $defaults = array_merge($defaults, $loaded);
        }
    }

    $config = $defaults;
    return $config;
}

function resteasy_env_value($name)
{
    $value = getenv($name);
    if ($value !== false && $value !== '') {
        return (string) $value;
    }
    if (!empty($_SERVER[$name]) && is_string($_SERVER[$name])) {
        return $_SERVER[$name];
    }
    if (!empty($_ENV[$name]) && is_string($_ENV[$name])) {
        return $_ENV[$name];
    }
    return '';
}

function resteasy_get_google_reviews_cache_file()
{
    $cacheDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'cache';
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    return $cacheDir . DIRECTORY_SEPARATOR . 'google-reviews.json';
}

function resteasy_get_google_reviews_store_file()
{
    $dataDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($dataDir)) {
        @mkdir($dataDir, 0755, true);
    }
    return $dataDir . DIRECTORY_SEPARATOR . 'google-reviews-store.json';
}

function resteasy_normalize_google_reviews($data)
{
    $output = array(
        'name' => isset($data['displayName']['text']) ? $data['displayName']['text'] : '',
        'rating' => isset($data['rating']) ? $data['rating'] : null,
        'reviewCount' => isset($data['userRatingCount']) ? $data['userRatingCount'] : null,
        'reviews' => array(),
    );

    if (empty($data['reviews']) || !is_array($data['reviews'])) {
        return $output;
    }

    foreach ($data['reviews'] as $review) {
        $text = '';
        if (!empty($review['text']['text'])) {
            $text = $review['text']['text'];
        } elseif (!empty($review['originalText']['text'])) {
            $text = $review['originalText']['text'];
        }

        $reviewUrl = '';
        if (!empty($review['googleMapsUri'])) {
            $reviewUrl = $review['googleMapsUri'];
        } elseif (!empty($review['authorAttribution']['uri'])) {
            $reviewUrl = $review['authorAttribution']['uri'];
        }

        $output['reviews'][] = array(
            'author_name' => !empty($review['authorAttribution']['displayName'])
                ? $review['authorAttribution']['displayName']
                : 'Google user',
            'profile_photo_url' => !empty($review['authorAttribution']['photoUri'])
                ? $review['authorAttribution']['photoUri']
                : '',
            'relative_time_description' => !empty($review['relativePublishTimeDescription'])
                ? $review['relativePublishTimeDescription']
                : '',
            'publish_time' => !empty($review['publishTime']) ? (string) $review['publishTime'] : '',
            'text' => $text,
            'rating' => !empty($review['rating']) ? (int) $review['rating'] : 5,
            'review_url' => $reviewUrl,
        );
    }

    return $output;
}

function resteasy_normalize_legacy_google_reviews($data)
{
    $result = isset($data['result']) && is_array($data['result']) ? $data['result'] : array();

    $output = array(
        'name' => isset($result['name']) ? $result['name'] : '',
        'rating' => isset($result['rating']) ? $result['rating'] : null,
        'reviewCount' => isset($result['user_ratings_total']) ? $result['user_ratings_total'] : null,
        'reviews' => array(),
    );

    if (empty($result['reviews']) || !is_array($result['reviews'])) {
        return $output;
    }

    foreach ($result['reviews'] as $review) {
        $text = '';
        if (!empty($review['text'])) {
            $text = $review['text'];
        } elseif (!empty($review['original_text'])) {
            $text = $review['original_text'];
        }

        $output['reviews'][] = array(
            'author_name' => !empty($review['author_name']) ? $review['author_name'] : 'Google user',
            'profile_photo_url' => !empty($review['profile_photo_url']) ? $review['profile_photo_url'] : '',
            'relative_time_description' => !empty($review['relative_time_description'])
                ? $review['relative_time_description']
                : '',
            'publish_time' => !empty($review['time'])
                ? gmdate('c', (int) $review['time'])
                : '',
            'text' => $text,
            'rating' => !empty($review['rating']) ? (int) $review['rating'] : 5,
            'review_url' => !empty($review['author_url']) ? $review['author_url'] : '',
        );
    }

    return $output;
}

function resteasy_google_reviews_http_get($url, $headers)
{
    $response = null;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opts = array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => true,
        );

        // XAMPP/Windows often lacks a CA bundle; retry without verify if needed.
        $opts[CURLOPT_SSL_VERIFYPEER] = true;
        $opts[CURLOPT_SSL_VERIFYHOST] = 2;
        curl_setopt_array($ch, $opts);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_errno($ch);
        curl_close($ch);

        if ($response === false || $curlErr === 60 || $httpCode === 0) {
            $ch = curl_init($url);
            $opts[CURLOPT_SSL_VERIFYPEER] = false;
            $opts[CURLOPT_SSL_VERIFYHOST] = 0;
            curl_setopt_array($ch, $opts);
            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }

        // Keep JSON error bodies (e.g. 403 PERMISSION_DENIED) so callers can detect API issues.
        if ($response === false || $response === '') {
            $response = null;
        }
    }

    if ($response === null) {
        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => 20,
                'ignore_errors' => true,
            ),
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
            ),
        ));
        $response = @file_get_contents($url, false, $context);
    }

    if ($response === false || $response === null || $response === '') {
        return null;
    }

    return $response;
}

function resteasy_get_curated_reviews_file()
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'google-reviews-curated.json';
}

function resteasy_load_curated_google_reviews()
{
    $file = resteasy_get_curated_reviews_file();
    if (!is_readable($file)) {
        return array();
    }

    $data = json_decode(@file_get_contents($file), true);
    if (!is_array($data)) {
        return array();
    }
    if (isset($data['reviews']) && is_array($data['reviews'])) {
        $data = $data['reviews'];
    }

    $reviews = array();
    foreach ($data as $review) {
        if (!is_array($review) || empty($review['text'])) {
            continue;
        }
        $reviews[] = array(
            'author_name' => !empty($review['author_name']) ? $review['author_name'] : 'Google user',
            'profile_photo_url' => !empty($review['profile_photo_url']) ? $review['profile_photo_url'] : '',
            'relative_time_description' => !empty($review['relative_time_description'])
                ? $review['relative_time_description']
                : '',
            'publish_time' => !empty($review['publish_time']) ? (string) $review['publish_time'] : '',
            'text' => $review['text'],
            'rating' => !empty($review['rating']) ? (int) $review['rating'] : 5,
            'review_url' => !empty($review['review_url']) ? $review['review_url'] : '',
        );
    }

    return $reviews;
}

function resteasy_load_google_reviews_store()
{
    $file = resteasy_get_google_reviews_store_file();
    if (!is_readable($file)) {
        return array('name' => '', 'rating' => null, 'reviewCount' => null, 'reviews' => array());
    }

    $data = json_decode(@file_get_contents($file), true);
    if (!is_array($data)) {
        return array('name' => '', 'rating' => null, 'reviewCount' => null, 'reviews' => array());
    }

    return array(
        'name' => isset($data['name']) ? $data['name'] : '',
        'rating' => isset($data['rating']) ? $data['rating'] : null,
        'reviewCount' => isset($data['reviewCount']) ? $data['reviewCount'] : null,
        'reviews' => (!empty($data['reviews']) && is_array($data['reviews'])) ? $data['reviews'] : array(),
    );
}

function resteasy_save_google_reviews_store($data)
{
    $file = resteasy_get_google_reviews_store_file();
    $json = json_encode($data);
    if ($json !== false) {
        @file_put_contents($file, $json);
    }
}

function resteasy_google_review_dedupe_key($review)
{
    $name = isset($review['author_name']) ? strtolower(trim($review['author_name'])) : '';
    $text = isset($review['text']) ? strtolower(trim(preg_replace('/\s+/', ' ', $review['text']))) : '';
    if (function_exists('mb_substr')) {
        $text = mb_substr($text, 0, 40);
    } else {
        $text = substr($text, 0, 40);
    }
    return $name . '|' . $text;
}

function resteasy_merge_google_reviews($primary, $secondary, $limit = 15)
{
    $merged = array();
    $seen = array();

    foreach (array_merge($primary, $secondary) as $review) {
        if (!is_array($review) || empty($review['text'])) {
            continue;
        }
        $key = resteasy_google_review_dedupe_key($review);
        if (isset($seen[$key])) {
            // Prefer the copy that has a publish_time / fresher relative time.
            $existingIndex = $seen[$key];
            $existing = $merged[$existingIndex];
            $incomingHasTime = !empty($review['publish_time']);
            $existingHasTime = !empty($existing['publish_time']);
            if ($incomingHasTime && !$existingHasTime) {
                $merged[$existingIndex] = $review;
            } elseif ($incomingHasTime && $existingHasTime
                && strtotime((string) $review['publish_time']) > strtotime((string) $existing['publish_time'])) {
                $merged[$existingIndex] = $review;
            } elseif (!empty($review['relative_time_description']) && empty($existing['relative_time_description'])) {
                $merged[$existingIndex]['relative_time_description'] = $review['relative_time_description'];
            } elseif (!empty($review['profile_photo_url']) && empty($existing['profile_photo_url'])) {
                $merged[$existingIndex]['profile_photo_url'] = $review['profile_photo_url'];
            } elseif (!empty($review['review_url']) && empty($existing['review_url'])) {
                $merged[$existingIndex]['review_url'] = $review['review_url'];
            }
            continue;
        }
        $seen[$key] = count($merged);
        $merged[] = $review;
    }

    usort($merged, static function (array $a, array $b): int {
        $aTime = !empty($a['publish_time']) ? strtotime((string) $a['publish_time']) : 0;
        $bTime = !empty($b['publish_time']) ? strtotime((string) $b['publish_time']) : 0;
        if ($aTime === $bTime) {
            return 0;
        }
        return ($aTime > $bTime) ? -1 : 1;
    });

    if ($limit > 0 && count($merged) > $limit) {
        $merged = array_slice($merged, 0, $limit);
    }

    return $merged;
}

function resteasy_fetch_legacy_newest_reviews($placeId, $legacyApiKey)
{
    if ($legacyApiKey === '') {
        return null;
    }

    $legacyUrl = 'https://maps.googleapis.com/maps/api/place/details/json?' . http_build_query(array(
        'place_id' => $placeId,
        'reviews_sort' => 'newest',
        'reviews_no_translations' => 'true',
        'fields' => 'name,rating,user_ratings_total,reviews',
        'key' => $legacyApiKey,
    ));

    $legacyResponse = resteasy_google_reviews_http_get($legacyUrl, array(
        'Accept: application/json',
    ));
    if ($legacyResponse === null) {
        return null;
    }

    $legacyData = json_decode($legacyResponse, true);
    if (!is_array($legacyData) || empty($legacyData['status']) || $legacyData['status'] !== 'OK') {
        return null;
    }

    $normalized = resteasy_normalize_legacy_google_reviews($legacyData);
    if (empty($normalized['reviews'])) {
        return null;
    }

    return $normalized;
}

function resteasy_fetch_places_new_reviews($placeId, $apiKey, $referer)
{
    $url = 'https://places.googleapis.com/v1/places/' . rawurlencode($placeId);
    $headers = array(
        'X-Goog-Api-Key: ' . $apiKey,
        'X-Goog-FieldMask: displayName,rating,userRatingCount,reviews',
        'Referer: ' . $referer,
        'Accept: application/json',
    );

    $response = resteasy_google_reviews_http_get($url, $headers);
    if ($response === null) {
        return null;
    }

    $data = json_decode($response, true);
    if (!is_array($data) || isset($data['error'])) {
        return null;
    }

    $normalized = resteasy_normalize_google_reviews($data);
    if (empty($normalized['reviews'])) {
        return null;
    }

    return $normalized;
}

function resteasy_fetch_google_reviews($forceRefresh = false)
{
    static $cachedResult = null;

    if ($cachedResult !== null && !$forceRefresh) {
        return resteasy_refresh_review_relative_times($cachedResult);
    }

    $cacheFile = resteasy_get_google_reviews_cache_file();
    $cacheTtl = 900; // 15 minutes

    if (!$forceRefresh && is_readable($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
        $cachedJson = @file_get_contents($cacheFile);
        $cachedData = json_decode($cachedJson, true);
        if (is_array($cachedData) && !empty($cachedData['reviews'])) {
            $cachedResult = resteasy_refresh_review_relative_times($cachedData);
            return $cachedResult;
        }
    }

    $config = resteasy_get_google_places_config();
    $placeId = !empty($config['place_id']) ? $config['place_id'] : 'ChIJ20vQ2H_K1WoROevGTy-Tj8Y';
    $apiKey = !empty($config['places_api_key']) ? $config['places_api_key'] : '';
    $referer = !empty($config['referer']) ? $config['referer'] : 'https://resteasyservices.com.au/';

    // Legacy Place Details is the only Google endpoint that supports reviews_sort=newest.
    // Needs Places API (legacy) enabled + an unrestricted or IP-restricted key.
    $legacyApiKey = resteasy_env_value('GOOGLE_PLACES_LEGACY_KEY');
    if ($legacyApiKey === '' && !empty($config['places_legacy_api_key'])) {
        $legacyApiKey = (string) $config['places_legacy_api_key'];
    }

    $newest = resteasy_fetch_legacy_newest_reviews($placeId, $legacyApiKey);
    $relevant = ($apiKey !== '')
        ? resteasy_fetch_places_new_reviews($placeId, $apiKey, $referer)
        : null;

    $store = resteasy_load_google_reviews_store();
    $curated = resteasy_load_curated_google_reviews();

    $liveReviews = array();
    if ($newest !== null) {
        $liveReviews = resteasy_merge_google_reviews($liveReviews, $newest['reviews'], 0);
    }
    if ($relevant !== null) {
        $liveReviews = resteasy_merge_google_reviews($liveReviews, $relevant['reviews'], 0);
    }

    // Keep every review Google has ever returned so newly seen reviews don't disappear
    // when Places API (New) rotates its "most relevant" set.
    if (!empty($liveReviews)) {
        $store['reviews'] = resteasy_merge_google_reviews($liveReviews, $store['reviews'], 0);
    }

    $metaSource = ($newest !== null) ? $newest : $relevant;
    if ($metaSource !== null) {
        if (!empty($metaSource['name'])) {
            $store['name'] = $metaSource['name'];
        }
        if ($metaSource['rating'] !== null) {
            $store['rating'] = $metaSource['rating'];
        }
        if ($metaSource['reviewCount'] !== null) {
            $store['reviewCount'] = $metaSource['reviewCount'];
        }
    }

    if (!empty($store['reviews'])) {
        resteasy_save_google_reviews_store($store);
    }

    $output = array(
        'name' => isset($store['name']) ? $store['name'] : '',
        'rating' => isset($store['rating']) ? $store['rating'] : null,
        'reviewCount' => isset($store['reviewCount']) ? $store['reviewCount'] : null,
        'reviews' => array(),
    );

    $combined = resteasy_merge_google_reviews(
        !empty($store['reviews']) ? $store['reviews'] : array(),
        $curated,
        0
    );

    // Homepage carousel: newest first, but only show strong reviews (4–5★).
    $display = array();
    foreach ($combined as $review) {
        $stars = !empty($review['rating']) ? (int) $review['rating'] : 5;
        if ($stars >= 4) {
            $display[] = $review;
        }
        if (count($display) >= 15) {
            break;
        }
    }
    // Fallback if every stored review is below 4★.
    if (empty($display)) {
        $display = array_slice($combined, 0, 15);
    }

    if (empty($display)) {
        if (is_readable($cacheFile)) {
            $cachedJson = @file_get_contents($cacheFile);
            $cachedData = json_decode($cachedJson, true);
            if (is_array($cachedData) && !empty($cachedData['reviews'])) {
                $cachedResult = resteasy_refresh_review_relative_times($cachedData);
                return $cachedResult;
            }
        }
        return null;
    }

    $output['reviews'] = $display;
    $output = resteasy_refresh_review_relative_times($output);

    $json = json_encode($output);
    if ($json !== false) {
        @file_put_contents($cacheFile, $json);
    }

    $cachedResult = $output;
    return $cachedResult;
}

function resteasy_truncate_review_text($text, $max = 320)
{
    if ($text === '') {
        return '';
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $max)) . '…';
    }
    if (strlen($text) <= $max) {
        return $text;
    }
    return rtrim(substr($text, 0, $max)) . '…';
}

/**
 * Recompute Google-style relative times from publish_time so cached reviews
 * don't stay stuck on stale labels like "a month ago".
 */
function resteasy_relative_time_from_publish($publishTime)
{
    $ts = is_numeric($publishTime) ? (int) $publishTime : strtotime((string) $publishTime);
    if (!$ts) {
        return '';
    }

    try {
        $then = new DateTimeImmutable('@' . $ts);
        $now = new DateTimeImmutable('now');
    } catch (Exception $e) {
        return '';
    }

    if ($then > $now) {
        return 'just now';
    }

    $diff = $now->diff($then);
    $days = (int) $diff->days;

    if ($days < 1) {
        $hours = (int) $diff->h;
        if ($hours < 1) {
            $mins = max(1, (int) $diff->i);
            return $mins === 1 ? 'a minute ago' : ($mins . ' minutes ago');
        }
        return $hours === 1 ? 'an hour ago' : ($hours . ' hours ago');
    }
    if ($days < 7) {
        return $days === 1 ? 'a day ago' : ($days . ' days ago');
    }
    if ($days < 30) {
        $weeks = (int) floor($days / 7);
        return $weeks === 1 ? 'a week ago' : ($weeks . ' weeks ago');
    }

    $months = ((int) $diff->y * 12) + (int) $diff->m;
    if ($diff->d >= 15) {
        $months++;
    }
    if ($months < 1) {
        $months = 1;
    }
    if ($months < 12) {
        return $months === 1 ? 'a month ago' : ($months . ' months ago');
    }

    $years = (int) $diff->y;
    if ($diff->m >= 6) {
        $years++;
    }
    if ($years < 1) {
        $years = 1;
    }
    return $years === 1 ? 'a year ago' : ($years . ' years ago');
}

function resteasy_refresh_review_relative_times(array $data)
{
    if (empty($data['reviews']) || !is_array($data['reviews'])) {
        return $data;
    }

    foreach ($data['reviews'] as &$review) {
        if (!is_array($review) || empty($review['publish_time'])) {
            continue;
        }
        $fresh = resteasy_relative_time_from_publish($review['publish_time']);
        if ($fresh !== '') {
            $review['relative_time_description'] = $fresh;
        }
    }
    unset($review);

    return $data;
}
