<?php

namespace Espo\Custom\Controllers;

use Espo\Core\Api\Request;
use Espo\Core\Controllers\Record;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Select\SearchParams;
use stdClass;

class Lead extends \Espo\Modules\Crm\Controllers\Lead
{
    /**
     * Find contacts that share the same email address as the specified lead.
     *
     * @throws BadRequest
     * @throws NotFound
     */
    public function getActionFindContacts(Request $request): stdClass
    {
        $leadId = $request->getQueryParam('id');

        if (!$leadId) {
            throw new BadRequest("No ID.");
        }

        $lead = $this->entityManager->getEntityById('Lead', $leadId);

        if (!$lead) {
            throw new NotFound("Lead not found.");
        }

        $email = $lead->get('emailAddress');

        if (!$email) {
            return (object) [
                'count' => 0,
                'items' => [],
                'email' => null,
            ];
        }

        $where = [
            [
                'type' => 'equals',
                'attribute' => 'emailAddress',
                'value' => $email,
            ],
        ];

        $searchParams = SearchParams::fromRaw([
            'where' => $where,
            'orderBy' => 'name',
            'order' => SearchParams::ORDER_ASC,
            'maxSize' => 50,
        ]);

        $collection = $this->getRecordService('Contact')->find($searchParams)->getCollection();

        $items = [];

        foreach ($collection as $contact) {
            $items[] = (object) [
                'id' => $contact->getId(),
                'name' => $contact->get('name'),
                'emailAddress' => $contact->get('emailAddress'),
            ];
        }

        return (object) [
            'count' => count($items),
            'items' => $items,
            'email' => $email,
        ];
    }
}

