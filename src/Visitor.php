<?php

declare(strict_types=1);

namespace MetrixWire;

/**
 * Who sent a request, as far as the request itself says: client IP, user agent,
 * language, referrer and whatever location / connection hints a CDN or browser
 * attached. Nothing is parsed here — the collector turns this into device,
 * browser, location and network and drops the IP. Collected automatically;
 * METRIXWIRE_VISITOR=off disables it.
 */
final class Visitor
{
    /**
     * @param array<string, mixed> $server A $_SERVER-shaped array.
     *
     * @return array<string, mixed>|null
     */
    public static function fromServer(array $server): ?array
    {
        try {
            $get = static function (string $name) use ($server): ?string {
                $v = $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] ?? null;

                return is_string($v) && trim($v) !== '' ? substr(trim($v), 0, 512) : null;
            };
            $first = static function (string ...$names) use ($get): ?string {
                foreach ($names as $n) {
                    $v = $get($n);
                    if ($v !== null) {
                        return $v;
                    }
                }

                return null;
            };
            $num = static fn (?string $v): ?float => $v !== null && is_numeric($v) ? (float) $v : null;
            $unq = static fn (?string $v): ?string => $v === null ? null : urldecode($v);

            $ip = $first('cf-connecting-ip', 'true-client-ip', 'x-real-ip', 'fly-client-ip', 'fastly-client-ip', 'x-client-ip');
            if ($ip === null) {
                $xff = $get('x-forwarded-for');
                $ip = $xff !== null ? $xff : (is_string($server['REMOTE_ADDR'] ?? null) ? $server['REMOTE_ADDR'] : null);
            }
            $ip = $ip !== null ? trim(explode(',', $ip)[0]) : null;
            $ua = $get('user-agent');
            $https = $server['HTTPS'] ?? null;
            $proto = $get('x-forwarded-proto');
            $secure = ($https !== null && $https !== '' && $https !== 'off') ? true : ($proto !== null ? trim(explode(',', $proto)[0]) === 'https' : null);
            $protocol = is_string($server['SERVER_PROTOCOL'] ?? null) ? $server['SERVER_PROTOCOL'] : '';

            $v = [
                'ip' => $ip !== null ? substr($ip, 0, 64) : null,
                'ua' => $ua,
                'acceptLanguage' => $get('accept-language') !== null ? substr((string) $get('accept-language'), 0, 200) : null,
                'referer' => $get('referer'),
                'secure' => $secure,
                'httpVersion' => str_contains($protocol, '/') ? substr($protocol, (int) strpos($protocol, '/') + 1) : null,
                'dnt' => $get('dnt') === '1' ? true : null,
                'saveData' => $get('save-data') === 'on' ? true : null,
                'country' => $first('cf-ipcountry', 'cloudfront-viewer-country', 'x-vercel-ip-country', 'x-country-code', 'x-appengine-country'),
                'region' => $unq($first('cf-region', 'cloudfront-viewer-country-region-name', 'x-vercel-ip-country-region', 'x-appengine-region')),
                'city' => $unq($first('cf-ipcity', 'cloudfront-viewer-city', 'x-vercel-ip-city', 'x-appengine-city')),
                'timezone' => $first('cf-timezone', 'cloudfront-viewer-time-zone', 'x-vercel-ip-timezone'),
                'latitude' => $num($first('cf-iplatitude', 'cloudfront-viewer-latitude', 'x-vercel-ip-latitude')),
                'longitude' => $num($first('cf-iplongitude', 'cloudfront-viewer-longitude', 'x-vercel-ip-longitude')),
            ];
            $conn = array_filter(['type' => $first('ect'), 'downlink' => $num($first('downlink')), 'rtt' => $num($first('rtt'))], static fn ($x) => $x !== null);
            if ($conn !== []) {
                $v['connection'] = $conn;
            }
            $mobile = $get('sec-ch-ua-mobile');
            $hints = array_filter([
                'model' => ($m = $first('sec-ch-ua-model')) !== null ? trim($m, '"') : null,
                'platform' => ($p = $first('sec-ch-ua-platform')) !== null ? trim($p, '"') : null,
                'platformVersion' => ($pv = $first('sec-ch-ua-platform-version')) !== null ? trim($pv, '"') : null,
                'mobile' => $mobile === '?1' ? true : ($mobile === '?0' ? false : null),
            ], static fn ($x) => $x !== null);
            if ($hints !== []) {
                $v['hints'] = $hints;
            }
            $v = array_filter($v, static fn ($x) => $x !== null);

            return ($ip !== null || $ua !== null) ? $v : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
