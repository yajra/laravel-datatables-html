<?php

namespace Yajra\DataTables\Html\Tests\Html\Builder;

use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\Test;
use Yajra\DataTables\Html\Cell;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Row;
use Yajra\DataTables\Html\Tests\TestCase;

class StaticRowsTest extends TestCase
{
    #[Test]
    public function it_renders_static_rows_when_server_side_is_off()
    {
        $html = $this->table([
            ['id' => 1, 'name' => 'Alice'],
            Row::make(['id' => 'user-2', 'class' => 'active'], [Cell::make('id', 2), Cell::make('name', 'Bob')->set('attributes', ['data-order' => 'b'])]),
            ['cells' => ['id' => 3, 'name' => ['content' => 'Carol', 'attributes' => ['class' => 'x']]], 'attributes' => ['data-id' => 3]],
        ]);

        $this->assertStringContainsString('<tbody><tr><td>1</td><td>Alice</td></tr>', $html);
        $this->assertStringContainsString('<tr id="user-2" class="active"><td>2</td><td data-order="b">Bob</td></tr>', $html);
        $this->assertStringContainsString('<tr data-id="3"><td>3</td><td class="x">Carol</td></tr></tbody>', $html);
    }

    #[Test]
    public function it_escapes_cell_content_unless_it_is_htmlable()
    {
        $html = $this->table([
            ['id' => 1, 'name' => '<img src=x onerror=alert(1)>'],
            ['id' => 2, 'name' => new HtmlString('<b>Bob</b>')],
        ]);

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        $this->assertStringContainsString('<td><b>Bob</b></td>', $html);
    }

    #[Test]
    public function the_fluent_cells_setter_keys_cells_by_column()
    {
        $html = $this->table([
            Row::make()->cells([Cell::make('name', 'Alice'), Cell::make('id', 1)]),
            Row::make()->cells(['id' => 2, 'name' => 'Bob']),
        ]);

        $this->assertStringContainsString('<tr><td>1</td><td>Alice</td></tr><tr><td>2</td><td>Bob</td></tr>', $html);
    }

    #[Test]
    public function it_leaves_missing_cells_empty_and_skips_the_body_for_server_side_tables()
    {
        $this->assertStringContainsString('<tr><td>1</td><td></td></tr>', $this->table([['id' => 1]]));

        $html = $this->getHtmlBuilder()->columns([Column::make('id')])->rows([['id' => 1]])->table()->toHtml();
        $this->assertStringNotContainsString('<tbody>', $html);
    }

    #[Test]
    public function set_rows_normalizes_an_array_of_arrays()
    {
        $html = $this->getHtmlBuilder()
            ->serverSide(false)
            ->columns([Column::make('name')])
            ->setRows([['name' => 'Ada']])
            ->table()
            ->toHtml();

        $this->assertStringContainsString('<tbody><tr><td>Ada</td></tr></tbody>', $html);
    }

    #[Test]
    public function set_rows_normalizes_a_collection_of_arrays_and_rows()
    {
        $html = $this->getHtmlBuilder()
            ->serverSide(false)
            ->columns([Column::make('name')])
            ->setRows(collect([['name' => 'Ada'], Row::make([], ['name' => 'Bob'])]))
            ->table()
            ->toHtml();

        $this->assertStringContainsString('<tbody><tr><td>Ada</td></tr><tr><td>Bob</td></tr></tbody>', $html);
    }

    #[Test]
    public function it_renders_the_default_key_of_orthogonal_column_data()
    {
        $html = $this->getHtmlBuilder()
            ->serverSide(false)
            ->columns([Column::make('price')->data(['_' => 'price.display', 'sort' => 'price.@data-order'])])
            ->rows([['price.display' => '$10']])
            ->table()
            ->toHtml();

        $this->assertStringContainsString('<tbody><tr><td>$10</td></tr></tbody>', $html);
    }

    #[Test]
    public function a_regular_column_named_cells_is_not_a_structured_row()
    {
        $html = $this->getHtmlBuilder()
            ->serverSide(false)
            ->columns([Column::make('name'), Column::make('cells')])
            ->rows([['name' => 'Example', 'cells' => 42]])
            ->table()
            ->toHtml();

        $this->assertStringContainsString('<tbody><tr><td>Example</td><td>42</td></tr></tbody>', $html);
    }

    /**
     * @param  array<array-key, mixed>  $rows
     */
    protected function table(array $rows): string
    {
        return $this->getHtmlBuilder()
            ->serverSide(false)
            ->columns([Column::make('id'), Column::make('name')])
            ->rows($rows)
            ->table()
            ->toHtml();
    }
}
