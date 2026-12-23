<?php

namespace Yajra\DataTables\Html;

use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;

/**
 * A static (client-side) row, rendered into the table body when serverSide is false.
 *
 * @property array<string, mixed> $attributes
 */
class Row extends Fluent
{
    /**
     * @var Collection<string, Cell>
     */
    protected Collection $cells;

    /**
     * @param  array<string, mixed>  $attributes  HTML attributes of the <tr>
     * @param  array<array-key, mixed>|Collection<array-key, mixed>  $cells  cells keyed by column data, or Cell instances
     */
    public function __construct(array $attributes = [], array|Collection $cells = [])
    {
        parent::__construct(['attributes' => $attributes]);

        $this->cells($cells);
    }

    /**
     * Make a new row instance.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<array-key, mixed>|Collection<array-key, mixed>  $cells
     */
    public static function make($attributes = [], array|Collection $cells = []): static
    {
        // Untyped like Fluent::make(), which this overrides.
        return new static((array) $attributes, $cells);
    }

    /**
     * Set the cells: Cell instances, arrays with column/content/attributes, or scalars keyed by column data.
     *
     * @param  array<array-key, mixed>|Collection<array-key, mixed>  $cells
     * @return $this
     */
    public function cells(array|Collection $cells): static
    {
        $built = new Collection;

        foreach ($cells as $key => $value) {
            if ($value instanceof Cell) {
                $built->push($value);
            } elseif (is_array($value)) {
                $built->push(new Cell(array_merge($value, [
                    'column' => $value['column'] ?? $key,
                    'content' => $value['content'] ?? null,
                ])));
            } else {
                $built->push(new Cell(['column' => $key, 'content' => $value]));
            }
        }

        $this->cells = $built->keyBy('column');

        return $this;
    }

    /**
     * The cell for a column, matched by the column's data (the "_" key of orthogonal data).
     */
    public function getCell(Column $column): ?Cell
    {
        $data = $column->data;

        return $this->cells->get(is_array($data) ? ($data['_'] ?? $column->name) : $data);
    }

    /**
     * @return Collection<string, Cell>
     */
    public function getCells(): Collection
    {
        return $this->cells;
    }
}
