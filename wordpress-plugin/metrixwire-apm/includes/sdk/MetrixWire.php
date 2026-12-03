<?php

declare(strict_types=1);

namespace MetrixWire;

/**
 * Singleton facade for the SDK. Holds config + the current trace, buffers spans,
 * and sends everything at the end of the request. All public methods are
 * defensive: instrumentation must never throw into the host application.
 */
final class MetrixWire
{
    private static ?MetrixWire $instance = null;

    private bool $enabled = false;

    private string $apiKey = '';

    private string $endpoint = 'https://metrixwire.com/ingest';

    private int $timeoutMs = 3000;

    /** Free-form label for where this app runs (production, staging, …). */
    private string $environment = '';

    /** Forward request context (client IP, user agent, …) so the dashboard can show who the traffic is. */
    private bool $captureVisitor = true;

    private ?Trace $trace = null;

    private bool $sent = false;

    /** @var array<string, mixed>|null First exception the app logged during this trace (see noteLoggedException). */
    private ?array $logged = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * @param array{apiKey?: string, endpoint?: string, enabled?: bool, timeoutMs?: int, environment?: string, captureVisitor?: bool} $config
     */
    public static function init(array $config): void
    {
        $i = self::instance();
        $i->apiKey = (string) ($config['apiKey'] ?? '');
        $i->endpoint = (string) ($config['endpoint'] ?? $i->endpoint);
        $i->timeoutMs = (int) ($config['timeoutMs'] ?? $i->timeoutMs);
        $i->enabled = ($config['enabled'] ?? true) && $i->apiKey !== '';
        // Zero-config: METRIXWIRE_ENVIRONMENT / METRIXWIRE_VISITOR are picked up wherever the app keeps its env.
        $i->environment = substr(trim((string) ($config['environment'] ?? self::envVar('METRIXWIRE_ENVIRONMENT'))), 0, 64);
        $i->captureVisitor = (bool) ($config['captureVisitor'] ?? ! in_array(strtolower(trim(self::envVar('METRIXWIRE_VISITOR'))), ['off', 'false', '0', 'no'], true));
    }

    private static function envVar(string $name): string
    {
        $v = getenv($name);
        if ($v === false || $v === '') {
            $v = $_ENV[$name] ?? $_SERVER[$name] ?? '';
        }

        return is_string($v) ? $v : '';
    }

    public static function isEnabled(): bool
    {
        return self::instance()->enabled;
    }

    /** Open a trace for the current request. */
    public static function startTrace(string $route, ?string $method): void
    {
        $i = self::instance();
        if (! $i->enabled) {
            return;
        }
        $now = microtime(true);
        $i->trace = new Trace($route, $method, self::iso($now), $now);
        if ($i->captureVisitor && PHP_SAPI !== 'cli') {
            $visitor = Visitor::fromServer($_SERVER);
            if ($visitor !== null) {
                $i->trace->meta = ['visitor' => $visitor];
            }
        }
        $i->sent = false;
        $i->logged = null;
    }

    /**
     * Record a span against the active trace. Durations are in milliseconds.
     *
     * @param array<string, mixed>|null $meta Optional signal (e.g. rowCount, statusCode).
     */
    public static function addSpan(string $type, string $description, float $durationMs, ?string $sourceLocation = null, ?array $meta = null): void
    {
        $i = self::instance();
        if (! $i->enabled || $i->trace === null || $description === '') {
            return;
        }
        // Approximate the span start relative to now minus its duration.
        $startedAt = self::iso(microtime(true) - ($durationMs / 1000));
        $i->trace->addSpan(new Span($type, $description, $startedAt, (int) round(max(0, $durationMs)), $sourceLocation, $meta));
    }

    /**
     * Set a trace-level meta value (e.g. `responseBytes`). No-op when disabled or
     * outside a trace. Used by detectors like large_response_payload.
     */
    public static function addTraceMeta(string $key, mixed $value): void
    {
        $i = self::instance();
        if (! $i->enabled || $i->trace === null || $key === '') {
            return;
        }
        $meta = $i->trace->meta ?? [];
        $meta[$key] = $value;
        $i->trace->meta = $meta;
    }

    /**
     * Record a cache operation as a `custom` span tagged `meta.kind='cache'` so
     * the `slow_cache_op` detector can flag slow lookups. Time the operation
     * yourself and pass the duration in milliseconds; `hit` is optional.
     */
    public static function cacheSpan(string $op, float $durationMs, ?bool $hit = null): void
    {
        $meta = ['kind' => 'cache', 'op' => $op];
        if ($hit !== null) {
            $meta['hit'] = $hit;
        }
        self::addSpan('custom', $op, $durationMs, null, $meta);
    }

    /**
     * Record a database transaction as a `custom` span tagged
     * `meta.kind='transaction'` for the long_transaction detector.
     */
    public static function recordTransaction(float $durationMs, string $label = 'DB transaction'): void
    {
        self::addSpan('custom', $label, $durationMs, null, ['kind' => 'transaction']);
    }

    /**
     * Attach an exception to the active trace so the `unhandled_exception`
     * detector can surface it. Also flags the trace as an error. Never throws.
     */
    public static function captureException(\Throwable $e): void
    {
        $i = self::instance();
        if (! $i->enabled || $i->trace === null) {
            return;
        }
        $meta = $i->trace->meta ?? [];
        $meta['exception'] = self::exceptionMeta($e);
        $i->trace->meta = $meta;
        $i->trace->status = 'error';
    }

    /**
     * Record a fatal error from error_get_last() as the trace's exception.
     *
     * For an uncaught throwable PHP folds everything into the message —
     * "Uncaught TypeError: msg in file:line\nStack trace:\n#0 …\n  thrown" —
     * and an ErrorException built at shutdown only carries the shutdown
     * handler's own frames. The type, message and the original stack are
     * taken back out of the message instead.
     *
     * @param array{type: int, message: string, file: string, line: int} $err
     */
    public static function captureFatalError(array $err): void
    {
        $i = self::instance();
        if (! $i->enabled || $i->trace === null) {
            return;
        }
        $message = (string) ($err['message'] ?? '');
        $type = 'FatalError';
        $frames = [];
        $parts = preg_split('/\R\s*Stack trace:\R/', $message, 2);
        if (is_array($parts) && count($parts) === 2) {
            $message = $parts[0];
            foreach (preg_split('/\R/', $parts[1]) ?: [] as $frame) {
                $frame = trim($frame);
                if ($frame !== '' && $frame !== 'thrown' && count($frames) < 7) {
                    $frames[] = $frame;
                }
            }
        }
        if (preg_match('/^Uncaught ([\w\\\\]+):\s*(.*)$/s', $message, $m) === 1) {
            $type = substr((string) strrchr('\\'.$m[1], '\\'), 1);
            $message = $m[2];
        }
        // "… in /path/file.php:12" names the throw site; keep it in the stack, not the message.
        $message = (string) preg_replace('/ in \S+:\d+$/', '', trim($message));

        $meta = $i->trace->meta ?? [];
        $meta['exception'] = [
            'type' => $type,
            'message' => $message,
            'stack' => implode("\n", array_merge(['at '.($err['file'] ?? '').':'.($err['line'] ?? 0)], $frames)),
        ];
        $i->trace->meta = $meta;
        $i->trace->status = 'error';
    }

    /**
     * Remember an exception the framework caught and logged (Laravel's handler
     * reports through the logger, then renders a 500). It is attached as the
     * trace's exception — marked `handled` — only if the request ends with a
     * 5xx and nothing was captured directly. Only the first one counts.
     */
    public static function noteLoggedException(\Throwable $e): void
    {
        $i = self::instance();
        if (! $i->enabled || $i->trace === null || $i->logged !== null) {
            return;
        }
        $i->logged = self::exceptionMeta($e) + ['handled' => true];
    }

    /**
     * Close the trace, compute its duration, set status, record the status
     * code and peak memory. Without a status code the current response code is
     * used (none on the CLI).
     */
    public static function endTrace(?int $statusCode = null): void
    {
        $i = self::instance();
        if (! $i->enabled || $i->trace === null) {
            return;
        }
        if ($statusCode === null) {
            $code = PHP_SAPI !== 'cli' && function_exists('http_response_code') ? http_response_code() : false;
            $statusCode = is_int($code) ? $code : 0;
        }
        $i->trace->durationMs = (int) round((microtime(true) - $i->trace->startMicro) * 1000);
        $meta = $i->trace->meta ?? [];
        if ($statusCode > 0) {
            $meta['statusCode'] = $statusCode;
        }
        // captureException() may already have flagged this as an error — keep it.
        if ($statusCode >= 500) {
            $i->trace->status = 'error';
            if (! isset($meta['exception']) && $i->logged !== null) {
                $meta['exception'] = $i->logged;
            }
        }
        // Peak memory this request touched (PHP is process-per-request, so peak ≈ request cost).
        $memoryMb = (int) round(memory_get_peak_usage(true) / (1024 * 1024));
        if ($memoryMb > 0) {
            $meta['memoryMb'] = $memoryMb;
        }
        $i->trace->meta = $meta;
    }

    /** @return array{type: string, message: string, stack: string} */
    private static function exceptionMeta(\Throwable $e): array
    {
        // Where it was thrown, then the top frames — enough for fingerprinting
        // and fix guidance. getTraceAsString() alone omits the throw site.
        $frames = array_slice(explode("\n", $e->getTraceAsString()), 0, 7);

        return [
            'type' => (new \ReflectionClass($e))->getShortName(),
            'message' => $e->getMessage(),
            'stack' => implode("\n", array_merge(['at '.$e->getFile().':'.$e->getLine()], $frames)),
        ];
    }

    /**
     * Flush the trace to the ingest endpoint. Safe to call multiple times — it
     * sends at most once per trace. Intended for a shutdown/terminate hook so it
     * doesn't add to the latency the user perceives.
     */
    public static function flush(): void
    {
        $i = self::instance();
        if (! $i->enabled || $i->trace === null || $i->sent) {
            return;
        }
        if ($i->trace->durationMs === 0) {
            self::endTrace();
        }
        $i->sent = true;
        try {
            (new Transport($i->endpoint, $i->apiKey, $i->timeoutMs, $i->environment))->send([$i->trace->toArray()]);
        } catch (\Throwable $e) {
            // swallow
        }
        $i->trace = null;
    }

    private static function iso(float $micro): string
    {
        $sec = (int) floor($micro);
        $ms = (int) round(($micro - $sec) * 1000);
        return gmdate('Y-m-d\TH:i:s', $sec).sprintf('.%03dZ', $ms);
    }
}
