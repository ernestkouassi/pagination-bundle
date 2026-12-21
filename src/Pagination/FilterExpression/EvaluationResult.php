<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Pagination\FilterExpression;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
class EvaluationResult
{
    private mixed $expr;

    /**
     * @var array<int|string, mixed>
     */
    private array $parameters;

    /**
     * @param array<int|string, mixed> $parameters
     */
    public function __construct(mixed $expr, array $parameters = [])
    {
        $this->expr = $expr;
        $this->parameters = $parameters;
    }

    /**
     * @return mixed
     */
    public function getExpr()
    {
        return $this->expr;
    }

    /**
     * @return array<int|string, mixed>
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    /**
     * @param int|string $name
     */
    public function addParameter($name, mixed $value): self
    {
        $this->parameters[$name] = $value;

        return $this;
    }

    /**
     * @param array<int|string, mixed> $parameters
     */
    public function setParameters(array $parameters): self
    {
        $this->parameters = $parameters;

        return $this;
    }
}
