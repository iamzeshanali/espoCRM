<?php

namespace Espo\Custom\Classes\Select\Contact\BoolFilters;

use Espo\Core\Select\Bool\Filter;
use Espo\ORM\Query\Part\Condition as Cond;
use Espo\ORM\Query\Part\Where\OrGroupBuilder;
use Espo\ORM\Query\SelectBuilder;

class HasPhone implements Filter
{
    public function apply(SelectBuilder $queryBuilder, OrGroupBuilder $orGroupBuilder): void
    {
        $orGroupBuilder->add(
            Cond::and(
                Cond::notEqual(Cond::column('phoneNumber'), null),
                Cond::notEqual(Cond::column('phoneNumber'), '')
            )
        );
    }
}

