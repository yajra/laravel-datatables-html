<?php

namespace Yajra\DataTables\Html;

use Closure;
use Yajra\DataTables\DataTableAbstract;
use Yajra\DataTables\QueryDataTable;
use Yajra\DataTables\Utilities\Helper;

trait HasColumnCallbacks
{
    /** @var list<Closure> */
    private array $editCallbacks = [];

    private ?Closure $filterCallback = null;

    private ?Closure $orderCallback = null;

    /**
     * Edit the response value using the original row.
     */
    public function editColumn(callable $callback): static
    {
        $this->editCallbacks[] = $callback(...);

        return $this;
    }

    /**
     * Customize the query for a search keyword.
     */
    public function filterColumn(callable $callback): static
    {
        $this->filterCallback = $callback(...);

        return $this;
    }

    /**
     * Customize the query for the requested sort direction.
     */
    public function orderColumn(callable $callback): static
    {
        $this->orderCallback = $callback(...);

        return $this;
    }

    /**
     * Keep existing macros and fluent attributes available under the short names.
     *
     * @param  string  $method
     * @param  array  $parameters
     */
    public function __call($method, $parameters)
    {
        if (in_array($method, ['edit', 'filter', 'order'], true) && ! static::hasMacro($method) && count($parameters) === 1) {
            $callback = reset($parameters);
            if (! is_string($callback) && is_callable($callback)) {
                return $this->{$method.'Column'}($callback);
            }
        }

        return parent::__call($method, $parameters);
    }

    /**
     * Edits target the response data key. Filters and ordering use the query name.
     */
    public function applyCallbacks(DataTableAbstract $dataTable): void
    {
        if (! $this->isAuthorized()) {
            return;
        }

        $data = $this->data ?? $this->name;
        if (is_array($data)) {
            $data = $data['_'] ?? $this->name;
        }

        if (is_string($data) && $data !== '') {
            foreach ($this->editCallbacks as $callback) {
                $dataTable->editColumn($data, $callback);
            }
        }

        $name = $this->name ?: $data;
        if (! $dataTable instanceof QueryDataTable || ! is_string($name) || $name === '') {
            return;
        }

        // Core resolves SQL aliases to the source for searches and the alias for sorting.
        $hasAlias = stripos($name, ' as ') !== false;
        if ($this->filterCallback !== null) {
            $dataTable->filterColumn($hasAlias ? Helper::extractColumnName($name, false) : $name, $this->filterCallback);
        }

        if ($this->orderCallback !== null) {
            $dataTable->orderColumn($hasAlias ? Helper::extractColumnName($name, true) : $name, $this->orderCallback);
        }
    }
}
