<?php
// Automatic data nikalne wala hissa: Google Places ya OpenStreetMap se
require_once __DIR__ . '/db.php';

function http_json(string $url, ?string $body, array $headers, int $timeout = 60): array {
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_USERAGENT => 'SirsaLeadAgent/1.0',
    ];
    if ($body !== null) { $opts[CURLOPT_POST] = true; $opts[CURLOPT_POSTFIELDS] = $body; }
    curl_setopt_array($ch, $opts);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false) return ['code' => 0, 'error' => $err, 'data' => null];
    return ['code' => $code, 'error' => '', 'data' => json_decode($res, true), 'raw' => $res];
}

// Website asli hai ya sirf social/directory link?  Returns [has_real_site(bool), label(string)]
function website_check(?string $url): array {
    $url = trim((string)$url);
    if ($url === '') return [false, 'Website nahi'];
    $host = strtolower((string)parse_url(preg_match('#^https?://#i', $url) ? $url : "http://$url", PHP_URL_HOST));
    foreach (WEAK_DOMAINS as $d) {
        if ($host === $d || str_ends_with($host, '.' . $d)) return [false, 'Sirf ' . $d . ' page'];
    }
    return [true, $url];
}

function clean_phone(?string $p): string {
    return trim((string)$p);
}

function save_lead(array $l): bool {
    $stmt = db()->prepare("INSERT OR IGNORE INTO leads
        (name, type, phone, address, website_status, source_id, rating, reviews, maps_url)
        VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $l['name'], $l['type'] ?? '', $l['phone'] ?? '', $l['address'] ?? '', $l['website_status'] ?? '',
        $l['source_id'] ?? null, $l['rating'] ?? null, (int)($l['reviews'] ?? 0), $l['maps_url'] ?? '',
    ]);
    return $stmt->rowCount() > 0;
}

// ---------------- GOOGLE PLACES ----------------
function fetch_google(): array {
    $queries = ['hospitals', 'nursing homes', 'clinics', 'maternity homes', 'eye hospitals', 'dental clinics',
                'diagnostic labs', 'schools', 'play schools', 'colleges', 'coaching institutes', 'ITI institutes'];
    $mask = 'places.id,places.displayName,places.formattedAddress,places.nationalPhoneNumber,places.websiteUri,'
          . 'places.googleMapsUri,places.rating,places.userRatingCount,places.primaryTypeDisplayName,nextPageToken';
    $seen = []; $added = 0; $skipped_site = 0; $found = 0;

    foreach ($queries as $q) {
        $token = null;
        for ($page = 0; $page < 3; $page++) {
            $body = ['textQuery' => "$q in " . CITY_NAME, 'pageSize' => 20,
                'locationBias' => ['circle' => ['center' => ['latitude' => CITY_LAT, 'longitude' => CITY_LNG], 'radius' => (float)min(RADIUS_M, 50000)]]];
            if ($token) $body['pageToken'] = $token;
            $r = http_json(PLACES_URL, json_encode($body), [
                'Content-Type: application/json',
                'X-Goog-Api-Key: ' . GOOGLE_PLACES_API_KEY,
                'X-Goog-FieldMask: ' . $mask,
            ]);
            if ($r['code'] !== 200) {
                $msg = $r['error'] ?: ($r['data']['error']['message'] ?? 'unknown error');
                throw new RuntimeException("Google Places error ({$r['code']}): $msg");
            }
            foreach ($r['data']['places'] ?? [] as $p) {
                if (isset($seen[$p['id']])) continue;
                $seen[$p['id']] = true; $found++;
                [$real, $label] = website_check($p['websiteUri'] ?? '');
                if ($real && ONLY_NO_WEBSITE) { $skipped_site++; continue; }
                $added += save_lead([
                    'name' => $p['displayName']['text'] ?? '',
                    'type' => $p['primaryTypeDisplayName']['text'] ?? '',
                    'phone' => clean_phone($p['nationalPhoneNumber'] ?? ''),
                    'address' => $p['formattedAddress'] ?? '',
                    'website_status' => $label,
                    'source_id' => 'g:' . $p['id'],
                    'rating' => $p['rating'] ?? null,
                    'reviews' => $p['userRatingCount'] ?? 0,
                    'maps_url' => $p['googleMapsUri'] ?? '',
                ]) ? 1 : 0;
            }
            $token = $r['data']['nextPageToken'] ?? null;
            if (!$token) break;
        }
    }
    return ['source' => 'Google Places', 'found' => $found, 'with_website' => $skipped_site, 'added' => $added];
}

// ---------------- OPENSTREETMAP (free, bina key) ----------------
function osm_type_label(array $t): string {
    $map = ['hospital' => 'Hospital', 'clinic' => 'Clinic', 'doctors' => 'Doctor clinic', 'dentist' => 'Dental clinic',
            'school' => 'School', 'kindergarten' => 'Play school', 'college' => 'College', 'university' => 'University',
            'pharmacy' => 'Pharmacy'];
    return $map[$t['amenity'] ?? ''] ?? ucfirst((string)($t['amenity'] ?? $t['healthcare'] ?? ''));
}

function fetch_osm(): array {
    $r = RADIUS_M; $lat = CITY_LAT; $lng = CITY_LNG;
    $query = "[out:json][timeout:60];("
        . "nwr[\"amenity\"~\"^(hospital|clinic|doctors|dentist|school|kindergarten|college|university)\$\"](around:$r,$lat,$lng);"
        . ");out center tags;";
    $res = null; $lastErr = '';
    foreach (OVERPASS_URLS as $url) {
        $res = http_json($url, 'data=' . urlencode($query), ['Content-Type: application/x-www-form-urlencoded'], 90);
        if ($res['code'] === 200 && isset($res['data']['elements'])) break;
        $lastErr = $res['error'] ?: ('HTTP ' . $res['code']);
        $res = null;
    }
    if (!$res) throw new RuntimeException("OpenStreetMap server se data nahi mila ($lastErr). Thodi der baad dobara try karo.");

    $found = 0; $skipped_site = 0; $added = 0;
    foreach ($res['data']['elements'] as $el) {
        $t = $el['tags'] ?? [];
        $name = trim($t['name:en'] ?? $t['name'] ?? '');
        if ($name === '') continue;
        $found++;
        $site = $t['website'] ?? $t['contact:website'] ?? $t['url'] ?? '';
        [$real, $label] = website_check($site);
        if ($real && ONLY_NO_WEBSITE) { $skipped_site++; continue; }
        $phone = $t['phone'] ?? $t['contact:phone'] ?? $t['contact:mobile'] ?? $t['mobile'] ?? '';
        $addr = trim(implode(', ', array_filter([
            $t['addr:housename'] ?? '', $t['addr:street'] ?? '', $t['addr:suburb'] ?? '', $t['addr:city'] ?? '',
        ])));
        $lat2 = $el['lat'] ?? $el['center']['lat'] ?? null;
        $lng2 = $el['lon'] ?? $el['center']['lon'] ?? null;
        $added += save_lead([
            'name' => $name,
            'type' => osm_type_label($t),
            'phone' => clean_phone(explode(';', $phone)[0]),
            'address' => $addr ?: (CITY_NAME),
            'website_status' => $label,
            'source_id' => 'osm:' . $el['type'] . '/' . $el['id'],
            'maps_url' => ($lat2 && $lng2) ? "https://www.google.com/maps/search/?api=1&query=$lat2,$lng2" : '',
        ]) ? 1 : 0;
    }
    return ['source' => 'OpenStreetMap', 'found' => $found, 'with_website' => $skipped_site, 'added' => $added];
}

function run_fetch(): array {
    @set_time_limit(300);
    $out = GOOGLE_PLACES_API_KEY !== '' ? fetch_google() : fetch_osm();
    meta_set('last_fetch', date('d-m-Y H:i'));
    meta_set('last_fetch_result', json_encode($out));
    return $out;
}
