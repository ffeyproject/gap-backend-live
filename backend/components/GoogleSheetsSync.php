<?php

namespace backend\components;

/**
 * Lightweight Google Sheets & Drive API client using PHP OpenSSL + cURL (zero Composer deps).
 */
class GoogleSheetsSync
{
    /** @var string */
    private $credentialsPath;

    /** @var string|null */
    private $accessToken;

    public function __construct($credentialsPath = null)
    {
        $this->credentialsPath = $credentialsPath ?: \Yii::getAlias('@backend/config/google-credentials.json');
    }

    private static function base64UrlEncode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function httpRequest($method, $url, $headers = [], $body = null)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $caBundle = dirname($this->credentialsPath) . DIRECTORY_SEPARATOR . 'cacert.pem';
        if (file_exists($caBundle)) {
            curl_setopt($ch, CURLOPT_CAINFO, $caBundle);
        }
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false) {
            throw new \RuntimeException('cURL error: ' . $err);
        }
        $decoded = json_decode($resp, true);
        if ($code >= 400) {
            $msg = isset($decoded['error']['message']) ? $decoded['error']['message'] : $resp;
            throw new \RuntimeException("Google API HTTP {$code}: {$msg}");
        }
        return is_array($decoded) ? $decoded : [];
    }

    private function getAccessToken()
    {
        if ($this->accessToken !== null) {
            return $this->accessToken;
        }
        if (!file_exists($this->credentialsPath)) {
            throw new \RuntimeException('File credentials tidak ditemukan: ' . $this->credentialsPath);
        }
        $cred = json_decode(file_get_contents($this->credentialsPath), true);
        if (empty($cred['client_email']) || empty($cred['private_key'])) {
            throw new \RuntimeException('Format google-credentials.json tidak valid.');
        }

        $now = time();
        $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = self::base64UrlEncode(json_encode([
            'iss'   => $cred['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets https://www.googleapis.com/auth/drive',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'exp'   => $now + 3600,
            'iat'   => $now,
        ]));

        $signature = '';
        if (!openssl_sign("{$header}.{$claims}", $signature, $cred['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Gagal menandatangani JWT dengan private_key.');
        }
        $jwt = "{$header}.{$claims}." . self::base64UrlEncode($signature);

        $res = $this->httpRequest(
            'POST',
            'https://oauth2.googleapis.com/token',
            ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ])
        );
        if (empty($res['access_token'])) {
            throw new \RuntimeException('Gagal mendapatkan access_token Google.');
        }
        $this->accessToken = $res['access_token'];
        return $this->accessToken;
    }

    private function authHeaders()
    {
        return [
            'Authorization: Bearer ' . $this->getAccessToken(),
            'Content-Type: application/json',
        ];
    }

    /**
     * Find spreadsheet ID by exact title (e.g. "wo-qr-code-2026").
     */
    public function findSpreadsheetByName($name)
    {
        $q = sprintf(
            "name = '%s' and mimeType = 'application/vnd.google-apps.spreadsheet' and trashed = false",
            str_replace("'", "\\'", $name)
        );
        $url = 'https://www.googleapis.com/drive/v3/files?q=' . urlencode($q) . '&fields=files(id,name)&pageSize=5';
        $res = $this->httpRequest('GET', $url, $this->authHeaders());
        return !empty($res['files'][0]['id']) ? $res['files'][0]['id'] : null;
    }

    /**
     * Ensure worksheet tab exists inside spreadsheet; create it if missing.
     */
    public function ensureSheet($spreadsheetId, $sheetTitle)
    {
        $metaUrl = 'https://sheets.googleapis.com/v4/spreadsheets/' . urlencode($spreadsheetId) . '?fields=sheets.properties.title';
        $meta = $this->httpRequest('GET', $metaUrl, $this->authHeaders());
        foreach (($meta['sheets'] ?? []) as $sh) {
            if (strcasecmp($sh['properties']['title'] ?? '', $sheetTitle) === 0) {
                return $sh['properties']['title'];
            }
        }

        $batchUrl = 'https://sheets.googleapis.com/v4/spreadsheets/' . urlencode($spreadsheetId) . ':batchUpdate';
        $this->httpRequest(
            'POST',
            $batchUrl,
            $this->authHeaders(),
            json_encode([
                'requests' => [
                    ['addSheet' => ['properties' => ['title' => $sheetTitle]]],
                ],
            ])
        );
        return $sheetTitle;
    }

    /**
     * Upsert rows into worksheet by unique key (No. WO + Color + No. Lot + Artikel/Design).
     */
    public function upsertSheetRows($spreadsheetId, $sheetTitle, array $headers, array $newRows)
    {
        return $this->upsertByKey(
            $spreadsheetId,
            $sheetTitle,
            $headers,
            $newRows,
            function (array $row) {
                $wo      = strtoupper(trim((string)($row[2] ?? '')));
                $artikel = strtoupper(trim((string)($row[4] ?? '')));
                $color   = strtoupper(trim((string)($row[6] ?? '')));
                $lot     = strtoupper(trim((string)($row[7] ?? '')));
                return "{$wo}|{$color}|{$lot}|{$artikel}";
            },
            function (array $row) {
                $wo = trim((string)($row[2] ?? ''));
                return $wo !== '' && strcasecmp($wo, 'No. WO') !== 0;
            },
            true
        );
    }

    /**
     * Upsert Packing_List rows into worksheet by Qr-Data (col 22) or fallback No.WO|Color|No.Packing.
     */
    public function upsertPackingListRows($spreadsheetId, $sheetTitle, array $headers, array $newRows)
    {
        $qrIdx = array_search('Qr-Data', $headers, true);
        if ($qrIdx === false) {
            $qrIdx = 22;
        }
        return $this->upsertByKey(
            $spreadsheetId,
            $sheetTitle,
            $headers,
            $newRows,
            function (array $row) use ($qrIdx) {
                $qr = strtoupper(trim((string)($row[$qrIdx] ?? '')));
                if ($qr !== '') {
                    return $qr;
                }
                return strtoupper(trim((string)($row[0] ?? ''))) . '|'
                    . strtoupper(trim((string)($row[1] ?? ''))) . '|'
                    . strtoupper(trim((string)($row[2] ?? ''))) . '|'
                    . strtoupper(trim((string)($row[3] ?? '')));
            },
            function (array $row) {
                $wo = trim((string)($row[0] ?? ''));
                return $wo !== '' && strcasecmp($wo, 'No. WO') !== 0;
            },
            false
        );
    }

    private function upsertByKey(
        $spreadsheetId,
        $sheetTitle,
        array $headers,
        array $newRows,
        callable $makeKey,
        callable $isValidExisting,
        $renumberFirstCol = true
    ) {
        $actualTitle = $this->ensureSheet($spreadsheetId, $sheetTitle);
        $rangeBase = "'" . str_replace("'", "''", $actualTitle) . "'";

        $colCount = count($headers);
        $endCol = $colCount <= 26
            ? chr(64 + $colCount)
            : chr(64 + intdiv($colCount - 1, 26)) . chr(65 + (($colCount - 1) % 26));

        $getUrl = 'https://sheets.googleapis.com/v4/spreadsheets/' . urlencode($spreadsheetId)
            . '/values/' . rawurlencode($rangeBase . '!A1:' . $endCol);
        $existingResp = $this->httpRequest('GET', $getUrl, $this->authHeaders());
        $existingValues = $existingResp['values'] ?? [];

        $merged = [];
        $keyToIndex = [];

        if (count($existingValues) > 1) {
            for ($i = 1; $i < count($existingValues); $i++) {
                $r = array_pad($existingValues[$i], $colCount, '');
                if (!$isValidExisting($r)) {
                    continue;
                }
                $k = $makeKey($r);
                if (!isset($keyToIndex[$k])) {
                    $keyToIndex[$k] = count($merged);
                    $merged[] = array_slice($r, 0, $colCount);
                } else {
                    $merged[$keyToIndex[$k]] = array_slice($r, 0, $colCount);
                }
            }
        }

        foreach ($newRows as $nr) {
            $r = array_pad($nr, $colCount, '');
            $k = $makeKey($r);
            if (isset($keyToIndex[$k])) {
                $merged[$keyToIndex[$k]] = array_slice($r, 0, $colCount);
            } else {
                $keyToIndex[$k] = count($merged);
                $merged[] = array_slice($r, 0, $colCount);
            }
        }

        if ($renumberFirstCol) {
            foreach ($merged as $idx => &$rowRef) {
                $rowRef[0] = $idx + 1;
            }
            unset($rowRef);
        }

        $clearUrl = 'https://sheets.googleapis.com/v4/spreadsheets/' . urlencode($spreadsheetId)
            . '/values/' . rawurlencode($rangeBase) . ':clear';
        $this->httpRequest('POST', $clearUrl, $this->authHeaders(), '{}');

        $values = array_merge([$headers], $merged);
        $updateUrl = 'https://sheets.googleapis.com/v4/spreadsheets/' . urlencode($spreadsheetId)
            . '/values/' . rawurlencode($rangeBase . '!A1') . '?valueInputOption=USER_ENTERED';
        $this->httpRequest(
            'PUT',
            $updateUrl,
            $this->authHeaders(),
            json_encode(['values' => $values])
        );

        return count($merged);
    }

    /**
     * Clear worksheet and write headers + rows.
     */
    public function replaceSheetRows($spreadsheetId, $sheetTitle, array $headers, array $rows)
    {
        $actualTitle = $this->ensureSheet($spreadsheetId, $sheetTitle);
        $rangeBase = "'" . str_replace("'", "''", $actualTitle) . "'";

        $clearUrl = 'https://sheets.googleapis.com/v4/spreadsheets/' . urlencode($spreadsheetId)
            . '/values/' . rawurlencode($rangeBase) . ':clear';
        $this->httpRequest('POST', $clearUrl, $this->authHeaders(), '{}');

        $values = array_merge([$headers], $rows);
        $updateUrl = 'https://sheets.googleapis.com/v4/spreadsheets/' . urlencode($spreadsheetId)
            . '/values/' . rawurlencode($rangeBase . '!A1') . '?valueInputOption=USER_ENTERED';
        $this->httpRequest(
            'PUT',
            $updateUrl,
            $this->authHeaders(),
            json_encode(['values' => $values])
        );
    }
}
