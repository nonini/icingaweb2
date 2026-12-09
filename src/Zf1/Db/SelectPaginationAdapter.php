<?php

namespace nonini\IcingaWeb2\Zf1\Db;

use nonini\IcingaWeb2\Data\Paginatable;
use nonini\ZfDb\Select;
use nonini\ZfDb\Exception\SelectException;
use Icinga\Application\Benchmark;
use RuntimeException;
use Zend_Db_Select as ZfSelect;
use Zend_Db_Select_Exception as ZfDbSelectException;

class SelectPaginationAdapter implements Paginatable
{
    /** @var Select|ZfSelect */
    private $query;

    /** @var Select|ZfSelect|null */
    private $countQuery;

    /** @var Select|ZfSelect|null */
    private $cachedCount = null;

    /** @var Select|ZfSelect|null */
    private $cachedCountQuery = null;

    /**
     * @param Select|ZfSelect $query
     */
    public function __construct($query)
    {
        if ($query instanceof Select || $query instanceof ZfSelect) {
            $this->query = $query;
        } else {
            throw new RuntimeException('Got no supported ZF1 Select object');
        }
    }

    /**
     * @return Select|ZfSelect
     */
    public function getCountQuery()
    {
        return $this->countQuery ??= (new CountQuery($this->query))->getQuery();
    }

    public function count(): int
    {
        $queryString = (string) $this->getCountQuery();
        if ($this->cachedCountQuery !== $queryString) {
            Benchmark::measure('Running count() for pagination');
            $this->cachedCountQuery = $queryString;
            $count = $this->query->getAdapter()->fetchOne(
                $queryString
            );
            $this->cachedCount = $count;
            Benchmark::measure("Counted $count rows");
        }

        return $this->cachedCount;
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
        return $this->getQueryPart(Select::LIMIT_COUNT);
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
        return $this->getQueryPart(Select::LIMIT_OFFSET);
    }

    protected function getQueryPart($part)
    {
        try {
            return $this->query->getPart($part);
        } catch (SelectException $e) {
            // Will not happen if $part is correct.
            throw new RuntimeException($e);
        } catch (ZfDbSelectException $e) {
            // Will not happen if $part is correct.
            throw new RuntimeException($e);
        }
    }

    public function setOffset(?int $offset): void
    {
        $this->query->limit(
            $this->getLimit(),
            $offset
        );
    }
}
