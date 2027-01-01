<?php

namespace App\Support;

/** Pemeriksa dan pengurai amplop webhook. Tidak menulis database dan tidak mengotorisasi anggota. */
final class WhatsAppEnvelope
{
    /** Kontrak WA02: hanya pin lokasi. */
    public static function parse(string $body, string $signature, string $secret, string $account, string $phone): array
    {
        $out = [];
        foreach (self::messages($body, $signature, $secret, $account, $phone) as $m) {
            if ($m['type'] === 'location') {
                $out[] = ['message_id' => $m['message_id'], 'sender' => $m['sender'], 'location' => $m['data']];
            }
        }

        return $out;
    }

    /** @return list<array{message_id:string,sender:string,timestamp:int,type:string,data:array}> */
    public static function messages(string $body, string $signature, string $secret, string $account, string $phone): array
    {
        if (strlen($body) > 1048576 || $account === '' || $phone === '' || ! WhatsAppIngress::authentic($body, $signature, $secret)) {
            throw new \InvalidArgumentException('Webhook ditolak');
        }
        $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        if (! is_array($data) || ($data['object'] ?? null) !== 'whatsapp_business_account' || ! is_array($data['entry'] ?? null)) {
            throw new \InvalidArgumentException('Envelope tidak valid');
        }
        $out = [];
        foreach ($data['entry'] as $entry) {
            if (! is_array($entry) || ($entry['id'] ?? null) !== $account || ! is_array($entry['changes'] ?? null)) {
                continue;
            }
            foreach ($entry['changes'] as $change) {
                $v = is_array($change) && ($change['field'] ?? null) === 'messages' ? ($change['value'] ?? null) : null;
                if (! is_array($v) || ($v['metadata']['phone_number_id'] ?? null) !== $phone || ($v['messaging_product'] ?? null) !== 'whatsapp' || ! is_array($v['messages'] ?? [])) {
                    continue;
                }
                foreach ($v['messages'] ?? [] as $m) {
                    if (is_array($m) && $n = self::message($m)) {
                        $out[$n['message_id']] = $n;
                    }
                }
            }
        }

        return array_values($out);
    }

    private static function message(array $m): ?array
    {
        $id = $m['id'] ?? null;
        $from = $m['from'] ?? null;
        if (! is_string($id) || ! preg_match('/^wamid\.[A-Za-z0-9_+\/=.-]{1,500}$/D', $id) || ! is_string($from) || ! preg_match('/^[1-9][0-9]{6,14}$/D', $from)) {
            return null;
        }
        $type = $m['type'] ?? null;
        [$kind, $data] = match ($type) {
            'text' => is_string($m['text']['body'] ?? null) ? ['text', ['text' => mb_substr($m['text']['body'], 0, 4096)]] : ['unsupported', []],
            'interactive' => self::choice($m['interactive'] ?? null),
            'button' => is_string($m['button']['payload'] ?? null) ? ['text', ['text' => mb_substr($m['button']['payload'], 0, 200)]] : ['unsupported', []],
            'image' => self::image($m['image'] ?? null),
            'location' => ['location', WhatsAppIngress::location($m)],
            default => ['unsupported', []],
        };
        if ($data === null) {
            // Pin dengan koordinat rusak dibuang oleh pengurai WA01/WA02; tetap begitu.
            return null;
        }
        $ts = $m['timestamp'] ?? null;

        return ['message_id' => $id, 'sender' => $from, 'timestamp' => is_string($ts) && ctype_digit($ts) ? (int) substr($ts, 0, 12) : 0, 'type' => $kind, 'data' => $data];
    }

    private static function choice(mixed $i): array
    {
        $id = is_array($i) ? ($i['list_reply']['id'] ?? $i['button_reply']['id'] ?? null) : null;

        return is_string($id) ? ['text', ['text' => mb_substr($id, 0, 200)]] : ['unsupported', []];
    }

    private static function image(mixed $i): array
    {
        $id = is_array($i) ? ($i['id'] ?? null) : null;
        if (! is_string($id) || ! preg_match('/^[0-9A-Za-z_-]{1,191}$/D', $id)) {
            return ['unsupported', []];
        }

        return ['image', ['media_id' => $id, 'caption' => is_string($i['caption'] ?? null) ? mb_substr($i['caption'], 0, 1024) : null]];
    }
}
