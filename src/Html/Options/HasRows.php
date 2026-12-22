<?php

namespace Yajra\DataTables\Html\Options;

use Illuminate\Support\Collection;
use Yajra\DataTables\Html\Row;

/**
 * DataTables - Row option builder.
 */
trait HasRows
{
    /**
     * Set the static rows rendered into the table body when serverSide is false.
     *
     * Each row is a Row, an array of cells keyed by column data, or an array with "cells" and "attributes".
     *
     * @param  array<array-key, mixed>  $rows
     * @return $this
     */
    public function rows(array $rows): static
    {
        $this->rows = new Collection;

        foreach ($rows as $key => $value) {
            if (! $value instanceof Row) {
                if (array_key_exists('cells', $value)) {
                    $cells = $value['cells'];
                    $attributes = $value['attributes'] ?? [];
                } else {
                    $cells = $value;
                    $attributes = [];
                }

                $this->rows->push(new Row($attributes, $cells));
            } else {
                $this->rows->push($value);
            }
        }

        return $this;
    }

    /**
     * @param  Collection<array-key, Row>|array<array-key, Row>  $rows
     * @return $this
     */
    public function setRows(Collection|array $rows): static
    {
        $this->rows = collect($rows)->values();

        return $this;
    }

    /**
     * Get collection of rows.
     *
     * @return Collection<int, Row>
     */
    public function getRows(): Collection
    {
        return $this->rows;
    }
}
