<?php

namespace Yajra\DataTables\Html;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Fluent;

/**
 * A cell of a static (client-side) row.
 *
 * @property string $column
 * @property mixed $content
 * @property array<string, mixed> $attributes
 */
class Cell extends Fluent implements Htmlable
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        $attributes['attributes'] ??= [];

        parent::__construct($attributes);
    }

    /**
     * Make a new cell instance.
     *
     * Content is escaped when rendered; pass an Htmlable (e.g. HtmlString) for trusted markup.
     *
     * @param  array<string, mixed>|string  $data
     */
    public static function make($data = [], mixed $content = ''): static
    {
        // Untyped like Fluent::make(), which this overrides.
        $attributes = is_string($data) ? ['column' => $data, 'content' => $content] : $data;

        return new static($attributes);
    }

    /**
     * @return $this
     */
    public function column(string $value): static
    {
        $this->attributes['column'] = $value;

        return $this;
    }

    /**
     * @return $this
     */
    public function content(mixed $value): static
    {
        $this->attributes['content'] = $value;

        return $this;
    }

    /**
     * The cell content as HTML: escaped unless it is already Htmlable.
     */
    public function toHtml(): string
    {
        $content = $this->attributes['content'] ?? null;

        return match (true) {
            $content instanceof Htmlable => $content->toHtml(),
            is_scalar($content), $content instanceof \Stringable => e((string) $content),
            default => '',
        };
    }
}
