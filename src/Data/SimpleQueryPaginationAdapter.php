<?php

namespace nonini\IcingaWeb2\Data;

use Icinga\Application\Benchmark;
use Icinga\Data\SimpleQuery;

class SimpleQueryPaginationAdapter implements Paginatable
{
    private SimpleQuery $query;

    public function __construct(SimpleQuery $query)
    {
        $this->query = $query;
    }

    public function count(): int
    {
        Benchmark::measure('Running count() for pagination');
        $count = $this->query->count();
        Benchmark::measure("Counted $count rows");

        return $count;
    }

    public function limit(?int $count = null, ?int $offset = null): void
    {
        $this->query->limit($count, $offset);
    }

    public function hasLimit(): bool
    {
        return $this->getLimit() !== null;
    }

    public function getLimit(): ?int
    {
        return $this->query->getLimit();
    }

    public function setLimit(?int $limit): void
    {
        $this->query->limit(
            $limit,
            $this->getOffset()
        );
    }

    public function hasOffset(): bool
    {
        return $this->getOffset() !== null;
    }

    public function getOffset(): ?int
    {
        return $this->query->getOffset();
    }

    public function setOffset($offset): void
    {
        $this->query->limit(
            $this->getLimit(),
            $offset
        );
    }
}
