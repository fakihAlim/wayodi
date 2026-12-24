<?php

namespace App\Services;

use App\Models\AutoReplyRule;
use App\Models\Contact;
use App\Models\Device;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class AutoReplyService
{
    public function __construct(
        protected MessageDispatcher $dispatcher,
        protected QuotaGuardService $quotaGuard,
    ) {
    }

    public function handleInboundText(Device $device, string $chatKey, string $text, ?Contact $contact = null): bool
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return false;
        }

        // Handle opt-out keywords automatically for direct personal chats.
        if (! str_ends_with($chatKey, '@g.us') && $this->isOptOutKeyword($trimmed)) {
            $optContact = $contact ?: Contact::query()->firstOrCreate(
                ['tenant_id' => $device->tenant_id, 'phone_number' => $chatKey],
                ['name' => $chatKey],
            );
            $optContact->update([
                'is_opted_out' => true,
                'opted_out_at' => now(),
            ]);

            return false;
        }

        $rules = AutoReplyRule::query()
            ->where('tenant_id', $device->tenant_id)
            ->where('is_active', true)
            ->where(function ($q) use ($device): void {
                $q->whereNull('device_id')->orWhere('device_id', $device->id);
            })
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        if ($rules->isEmpty()) {
            return false;
        }

        $matchedAny = false;
        $vars = [
            '{name}' => $contact?->name ?: 'Pelanggan',
            '{nama}' => $contact?->name ?: 'Pelanggan',
            '{phone}' => $chatKey,
            '{nomor}' => $chatKey,
        ];

        foreach ($rules as $rule) {
            $reply = $this->resolveReplyForRule($rule, $trimmed);
            if ($reply === null || $reply === '') {
                continue;
            }

            $rendered = str_replace(array_keys($vars), array_values($vars), $reply);

            try {
                $this->dispatcher->queueOutbound($device, [
                    'to' => $chatKey,
                    'type' => 'text',
                    'text' => $rendered,
                    'source' => 'autoreply',
                    'metadata' => [
                        'auto_reply_rule_id' => $rule->id,
                        'auto_reply_rule_name' => $rule->name,
                    ],
                ]);
                $matchedAny = true;
            } catch (Throwable) {
                // Swallow quota/disconnect failures so inbound webhook callback stays 200 OK.
            }

            if ($rule->stop_on_match) {
                break;
            }
        }

        return $matchedAny;
    }

    public function isOptOutKeyword(string $text): bool
    {
        $normalized = strtolower(trim($text));
        $keywords = (array) config('wagateway.opt_out_keywords', ['stop', 'unsub', 'unsubscribe', 'berhenti']);

        return in_array($normalized, array_map('strtolower', $keywords), true);
    }

    public static function matchesRule(string $text, string $matchType, string $keyword): bool
    {
        $kw = trim($keyword);
        if ($kw === '') {
            return false;
        }

        $lowerText = mb_strtolower(trim($text));
        $lowerKw = mb_strtolower($kw);

        return match ($matchType) {
            'exact' => $lowerText === $lowerKw,
            'starts_with' => str_starts_with($lowerText, $lowerKw),
            'regex' => self::safeRegexMatch($kw, $text),
            default => str_contains($lowerText, $lowerKw),
        };
    }

    protected static function safeRegexMatch(string $pattern, string $text): bool
    {
        if (strlen($pattern) > 200) {
            return false;
        }

        $delimited = str_starts_with($pattern, '/') ? $pattern : '/' . str_replace('/', '\/', $pattern) . '/iu';

        return @preg_match($delimited, $text) === 1;
    }

    protected function resolveReplyForRule(AutoReplyRule $rule, string $text): ?string
    {
        if (! empty($rule->sheet_csv_url)) {
            try {
                if ($rule->tenant) {
                    $this->quotaGuard->ensureCanUseAutoreplySpreadsheet($rule->tenant);
                }
            } catch (Throwable) {
                return null;
            }

            $sheetReply = $this->lookupSpreadsheetReply((string) $rule->sheet_csv_url, $text, $rule->match_type);
            if ($sheetReply !== null) {
                return $sheetReply;
            }
        }

        if (self::matchesRule($text, $rule->match_type, $rule->keyword)) {
            return $rule->response_text;
        }

        return null;
    }

    protected function lookupSpreadsheetReply(string $url, string $text, string $matchType): ?string
    {
        $guard = WebhookUrlGuard::check($url, (bool) config('wagateway.allow_private_webhooks', false));
        if (! $guard['allowed']) {
            return null;
        }

        $cacheKey = 'autoreply_sheet_' . md5($url);
        $rows = Cache::remember($cacheKey, 300, function () use ($url): array {
            try {
                $resp = Http::timeout(5)->connectTimeout(2)->get($url);
                if (! $resp->successful()) {
                    return [];
                }

                $lines = preg_split('/\r\n|\r|\n/', (string) $resp->body()) ?: [];
                $pairs = [];
                foreach ($lines as $i => $line) {
                    $line = trim($line);
                    if ($line === '') {
                        continue;
                    }
                    $cols = str_getcsv($line);
                    if (count($cols) === 1 && str_contains($line, ';')) {
                        $cols = str_getcsv($line, ';');
                    }
                    if (count($cols) < 2) {
                        continue;
                    }
                    $k = trim((string) $cols[0]);
                    $v = trim((string) $cols[1]);
                    if ($i === 0 && in_array(strtolower($k), ['keyword', 'kata_kunci', 'pemicu'], true)) {
                        continue;
                    }
                    if ($k !== '' && $v !== '') {
                        $pairs[] = ['keyword' => $k, 'reply' => $v];
                    }
                }

                return $pairs;
            } catch (Throwable) {
                return [];
            }
        });

        foreach ($rows as $row) {
            if (self::matchesRule($text, $matchType, (string) $row['keyword'])) {
                return (string) $row['reply'];
            }
        }

        return null;
    }
}
