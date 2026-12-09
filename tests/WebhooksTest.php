<?php

use Geliver\Client;
use Geliver\Webhooks;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class WebhooksTest extends TestCase
{
    public function testVerifiesRawBodyAndRejectsInvalidDeliveries(): void
    {
        $body = "{\"şehir\": \"İzmir\"}\n";
        $secret = 'deadbeef';
        $now = time();
        foreach ([0, -360, 360] as $offset) {
            $timestamp = (string) ($now + $offset);
            $mac = hash_hmac('sha256', $timestamp . '.delivery.' . $body, $secret);
            $headers = ['x-geliver-timestamp' => $timestamp, 'X-Geliver-Delivery-Id' => 'delivery', 'X-Geliver-Signature' => 'v1=' . $mac];
            self::assertSame($offset === 0, Webhooks::verify($body, $headers, secret: $secret));
        }
        $headers['x-geliver-timestamp'] = (string) $now;
        $headers['X-Geliver-Signature'] = 'v1=' . hash_hmac('sha256', $now . '.delivery.' . $body, $secret);
        self::assertFalse(Webhooks::verify(trim($body), $headers, secret: $secret));
        self::assertFalse(Webhooks::verify($body, $headers, secret: 'wrong'));
        self::assertFalse(Webhooks::verify($body, [], secret: $secret));
        self::assertFalse(Webhooks::verify($body, $headers));
        self::assertTrue(Webhooks::verify($body, [], false));
        foreach (['v2=' . $mac, 'v1=' . str_repeat('z', 64)] as $invalid) {
            self::assertFalse(Webhooks::verify($body, array_replace($headers, ['X-Geliver-Signature' => $invalid]), secret: $secret));
        }
        $headers['X-Geliver-Delivery-Id'] = 'other';
        self::assertFalse(Webhooks::verify($body, $headers, secret: $secret));
    }

    public function testSignedDeliveryRequest(): void
    {
        $mock = new MockHandler([new Response(200, [], '{"result":true}')]);
        $client = new Client('test', null, new GuzzleClient(['handler' => $mock]));
        $client->webhooks()->testById('hook-1');
        $request = $mock->getLastRequest();
        self::assertSame('PUT', $request->getMethod());
        self::assertSame('/api/v1/webhook', $request->getUri()->getPath());
        self::assertSame(['id' => 'hook-1'], json_decode($request->getBody(), true));
    }
}
