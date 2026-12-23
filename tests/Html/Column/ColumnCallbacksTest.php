<?php

namespace Yajra\DataTables\Html\Tests\Html\Column;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Yajra\DataTables\CollectionDataTable;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Tests\TestCase;
use Yajra\DataTables\QueryDataTable;

class ColumnCallbacksTest extends TestCase
{
    #[Test]
    public function it_keeps_server_side_callbacks_out_of_the_column_and_script_options(): void
    {
        $plain = Column::make('name')->render('data.toUpperCase()');
        $column = (clone $plain)
            ->editColumn(fn ($row) => $row->name)
            ->filterColumn(fn ($query, $keyword) => $query->where('name', $keyword))
            ->orderColumn(fn ($query, $direction) => $query->orderBy('name', $direction));

        $this->assertSame($plain->toArray(), $column->toArray());
        $this->assertSame($plain->toJson(), $column->toJson());
        $this->assertSame(
            $this->getHtmlBuilder()->columns([$plain])->generateJson(),
            $this->getHtmlBuilder()->columns([$column])->generateJson()
        );
    }

    #[Test]
    public function it_edits_the_data_key_and_filters_and_orders_by_the_column_name(): void
    {
        request()->merge([
            'columns' => [['data' => 'name', 'name' => 'users.name', 'search' => ['value' => '9']]],
            'order' => [['column' => 0, 'dir' => 'asc']],
        ]);

        $builder = $this->getHtmlBuilder()->columns([
            Column::make('name', 'users.name')
                ->editColumn(fn ($row) => strtoupper($row->name))
                ->filterColumn(fn (Builder $query, $keyword) => $query->where('id', '>=', $keyword))
                ->orderColumn(fn (Builder $query, $direction) => $query->orderBy('id', $direction)),
        ]);
        $table = new QueryDataTable(DB::table('users'));
        $builder->applyColumnCallbacks($table);

        $result = $table->toArray();
        $this->assertSame(12, $result['recordsFiltered']);
        $this->assertSame('RECORD-9', $result['data'][0]['name']);
        $this->assertSame('RECORD-10', $result['data'][1]['name']);
        $this->assertArrayNotHasKey('users', $result['data'][0]);
    }

    #[Test]
    #[TestWith([true])]
    #[TestWith([false])]
    public function it_filters_by_the_source_and_orders_by_the_alias_for_an_as_expression(bool $global): void
    {
        request()->merge([
            'columns' => [['data' => 'display', 'name' => 'users.name AS display', 'search' => ['value' => $global ? '' : '9']]],
            'search' => ['value' => $global ? '9' : ''],
            'order' => [['column' => 0, 'dir' => 'desc']],
        ]);

        $column = Column::make('display', 'users.name AS display')
            ->filter(fn (Builder $query, $keyword) => $query->where('id', '>=', $keyword))
            ->order(fn (Builder $query, $direction) => $query->orderBy('id', $direction));
        $table = new QueryDataTable(DB::table('users')->select('id', 'users.name as display'));
        $column->applyCallbacks($table);

        $result = $table->toArray();
        $this->assertSame(12, $result['recordsFiltered']);
        $this->assertSame('Record-20', $result['data'][0]['display']);
    }

    #[Test]
    public function it_preserves_fluent_attributes_and_macros_with_the_same_names_as_shortcuts(): void
    {
        $column = Column::make('name')->filter(false)->order('desc')->edit(true);
        $this->assertFalse($column->filter);
        $this->assertSame('desc', $column->order);
        $this->assertTrue($column->edit);

        Column::macro('filter', fn ($callback) => $callback());
        try {
            $this->assertSame('macro', $column->filter(fn () => 'macro'));
        } finally {
            Column::flushMacros();
        }
    }

    #[Test]
    public function it_applies_only_edits_to_a_collection_and_supports_orthogonal_data(): void
    {
        $builder = $this->getHtmlBuilder()->columns([
            Column::make('name')->data(['_' => 'profile.name', 'sort' => 'id'])
                ->edit(fn (array $row) => strtoupper($row['profile']['name']))
                ->filter(fn () => $this->fail('Collections cannot run a query filter.'))
                ->order(fn () => $this->fail('Collections cannot run a query order.')),
        ]);
        $table = new CollectionDataTable(collect([['id' => 1, 'profile' => ['name' => 'Ada']]]));
        $builder->applyColumnCallbacks($table);

        $this->assertSame('ADA', $table->toArray()['data'][0]['profile']['name']);
    }

    #[Test]
    public function it_uses_the_data_key_when_the_query_name_is_empty(): void
    {
        request()->merge([
            'columns' => [['data' => 'name', 'name' => '']],
            'search' => ['value' => '12'],
            'order' => [['column' => 0, 'dir' => 'desc']],
        ]);

        $column = Column::make('name')->name('')
            ->filter(fn (Builder $query, $keyword) => $query->where('id', '<=', $keyword))
            ->order(fn (Builder $query, $direction) => $query->orderBy('id', $direction));
        $table = new QueryDataTable(DB::table('users'));
        $column->applyCallbacks($table);

        $result = $table->toArray();
        $this->assertSame(12, $result['recordsFiltered']);
        $this->assertSame('Record-12', $result['data'][0]['name']);
    }

    #[Test]
    public function it_uses_the_name_for_edits_when_no_data_key_is_set(): void
    {
        $column = Column::make(['name' => 'name'])->editColumn(fn ($row) => strtoupper($row->name));
        $table = new QueryDataTable(DB::table('users'));
        $column->applyCallbacks($table);

        $this->assertSame('RECORD-1', $table->toArray()['data'][0]['name']);
    }

    #[Test]
    public function it_skips_unauthorized_columns_added_directly_to_the_builder(): void
    {
        $builder = $this->getHtmlBuilder()->add(
            Column::make('name')->authorized(false)
                ->editColumn(fn () => 'Hidden')
                ->filterColumn(fn ($query) => $query->whereNull('name'))
        );
        $table = new QueryDataTable(DB::table('users'));
        $builder->applyColumnCallbacks($table);

        $this->assertFalse($table->hasFilterColumn('name'));
        $this->assertSame('Record-1', $table->toArray()['data'][0]['name']);
    }
}
