<?php

namespace Yajra\DataTables\Html;

use Closure;
use Yajra\DataTables\DataTableAbstract;
use Yajra\DataTables\QueryDataTable;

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

    public function edit(callable $callback): static
    {
        return $this->editColumn($callback);
    }

    public function filter(callable $callback): static
    {
        return $this->filterColumn($callback);
    }

    public function order(callable $callback): static
    {
        return $this->orderColumn($callback);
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

        if ($this->filterCallback !== null) {
            $dataTable->filterColumn($name, $this->filterCallback);
        }

        if ($this->orderCallback !== null) {
            $dataTable->orderColumn($name, $this->orderCallback);
        }
    }
}
