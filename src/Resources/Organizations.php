<?php

namespace Geliver\Resources;

use Geliver\Client;
use Geliver\Models\CurrentOrganization;

class Organizations
{
    public function __construct(private Client $client) {}

    /** Get the organization and default sender address IDs for this API token. */
    public function getCurrent(): CurrentOrganization
    {
        $data = $this->client->request('GET', '/organizations/me')['data'];
        $organization = new CurrentOrganization();
        $organization->organizationID = $data['organizationID'];
        $organization->defaultSenderAddressID = $data['defaultSenderAddressID'];
        return $organization;
    }

    public function getBalance(string $organizationId): array { return $this->client->request('GET', '/organizations/' . rawurlencode($organizationId) . '/balance'); }
}

