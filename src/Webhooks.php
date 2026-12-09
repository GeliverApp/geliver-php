<?php

namespace Geliver;

final class Webhooks
{
    /** Authenticate the raw request body with the subscription's signing secret. */
    public static function verify(string $body, array $headers, bool $enableVerification = true, ?string $secret = null): bool
    {
        if (!$enableVerification) {
            return true;
        }
        if ($secret === null || $secret === '') {
            return false;
        }
        $values = [];
        foreach ($headers as $name => $value) {
            $key = strtolower($name);
            if (in_array($key, ['x-geliver-timestamp', 'x-geliver-delivery-id', 'x-geliver-signature'], true)) {
                if (!is_string($value) || isset($values[$key])) {
                    return false;
                }
                $values[$key] = $value;
            }
        }
        $timestamp = $values['x-geliver-timestamp'] ?? '';
        $id = $values['x-geliver-delivery-id'] ?? '';
        $signature = $values['x-geliver-signature'] ?? '';
        if ($id === '' || !preg_match('/^[+-]?[0-9]+$/D', $timestamp) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }
        if (!preg_match('/^v1=([a-fA-F0-9]{64})$/D', $signature, $matches)) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $id . '.' . $body, $secret, true);
        return hash_equals($expected, hex2bin($matches[1]));
    }
}
