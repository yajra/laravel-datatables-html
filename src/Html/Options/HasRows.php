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
                $cells = $value['cells'] ?? null;

                // Only an array or collection under "cells" makes a structured row; otherwise "cells" is a column.
                if (is_array($cells) || $cells instanceof Collection) {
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
     * Set the static rows from an array or a collection, normalized like rows().
     *
     * @param  Collection<array-key, mixed>|array<array-key, mixed>  $rows
     * @return $this
     */
    public function setRows(Collection|array $rows): static
    {
        return $this->rows(Collection::unwrap($rows));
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
