<?php

namespace Espo\Custom\Hooks\Account;

use Espo\Core\Hook\Hook\AfterSave;
use Espo\Modules\Crm\Entities\Account;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Name\Attribute;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * @implements AfterSave<Account>
 */
class Description implements AfterSave
{
    public function __construct(private EntityManager $entityManager) {}

    /**
     * @param Account $entity
     */
    public function afterSave(Entity $entity, SaveOptions $options): void
    {
        // Get related contacts through AccountContact junction table
        $accountContacts = $this->entityManager
            ->getRDBRepository('AccountContact')
            ->select(['contactId', 'role'])
            ->where([
                'accountId' => $entity->getId(),
                Attribute::DELETED => false,
            ])
            ->find();

        $descriptionLines = [];
        
        if (count($accountContacts) > 0) {
            $descriptionLines[] = "Related Contacts:";
            $descriptionLines[] = "";

            // Collect all contact IDs to fetch in one query
            $contactIds = [];
            $contactRoles = [];
            foreach ($accountContacts as $accountContact) {
                $contactId = $accountContact->get('contactId');
                $role = $accountContact->get('role');
                if ($contactId) {
                    $contactIds[] = $contactId;
                    $contactRoles[$contactId] = $role;
                }
            }

            // Fetch all contacts in one query
            if (!empty($contactIds)) {
                $contacts = $this->entityManager
                    ->getRDBRepository('Contact')
                    ->select(['id', 'name'])
                    ->where([
                        'id' => $contactIds,
                        Attribute::DELETED => false,
                    ])
                    ->find();

                foreach ($contacts as $contact) {
                    $contactId = $contact->getId();
                    $contactName = $contact->get('name');
                    $role = $contactRoles[$contactId] ?? null;
                    $roleText = $role ? " - {$role}" : "";
                    $descriptionLines[] = "• {$contactName}{$roleText}";
                }
            }
        }

        $description = implode("\n", $descriptionLines);
        
        // Only update if description has changed to avoid infinite loops
        if ($entity->get('description') !== $description) {
            $entity->set('description', $description);
            $this->entityManager->saveEntity($entity, [
                'skipHooks' => true, // Prevent infinite loop
            ]);
        }
    }
}

