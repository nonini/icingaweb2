<?php

namespace nonini\IcingaWeb2\Data;

use Countable;

interface Paginatable extends Countable
{
    /**
     * Set a limit count and offset
     *
     * @param ?int $count Number of rows to return
     * @param ?int $offset Skip that many rows
     */
    public function limit(?int $count = null, ?int $offset = null): void;

    /**
     * Whether a limit is set
     */
    public function hasLimit(): bool;

    /**
     * Get the limit if any
     */
    public function getLimit(): ?int;

    /**
     * Set limit
     *
     * @param ?int $limit Number of rows to return
     */
    public function setLimit(?int $limit): void;

    /**
     * Whether an offset is set
     */
    public function hasOffset(): bool;

    /**
     * Get the offset if any
     */
    public function getOffset(): ?int;

    /**
     * Set offset
     *
     * @param ?int $offset Skip that many rows
     */
    public function setOffset(?int $offset): void;
}
