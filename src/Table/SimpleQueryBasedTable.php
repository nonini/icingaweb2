<?php

namespace nonini\IcingaWeb2\Table;

use Icinga\Data\SimpleQuery;
use nonini\IcingaWeb2\Data\SimpleQueryPaginationAdapter;

abstract class SimpleQueryBasedTable extends QueryBasedTable
{
    private ?SimpleQuery $query = null;

    protected function getPaginationAdapter()
    {
        return new SimpleQueryPaginationAdapter($this->getQuery());
    }

    protected function fetchQueryRows()
    {
        return $this->query->fetchAll();
    }

    /**
     * @return SimpleQuery
     */
    public function getQuery()
    {
        return $this->query ??= $this->prepareQuery();
    }
}
