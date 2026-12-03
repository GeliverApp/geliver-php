<?php

use Geliver\Client;
use Geliver\Models\CurrentOrganization;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class OrganizationsTest extends TestCase
{
    public function testGetCurrent(): void
    {
        foreach (['sender-1', null] as $senderId) {
            $data = ['organizationID' => 'org-1', 'defaultSenderAddressID' => $senderId];
            $mock = new MockHandler([new Response(200, [], json_encode(['result' => true, 'data' => $data]))]);
            $client = new Client('test', null, new GuzzleClient(['handler' => $mock]));

            $org = $client->organizations()->getCurrent();
            $request = $mock->getLastRequest();
            self::assertSame('GET', $request->getMethod());
            self::assertSame('/api/v1/organizations/me', $request->getUri()->getPath());
            self::assertSame('Bearer test', $request->getHeaderLine('Authorization'));
            self::assertInstanceOf(CurrentOrganization::class, $org);
            self::assertSame('org-1', $org->organizationID);
            self::assertSame($senderId, $org->defaultSenderAddressID);
        }
    }
}
