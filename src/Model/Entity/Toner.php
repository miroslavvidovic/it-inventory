<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Table\TonersTable;
use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $name
 * @property string|null $part_number
 * @property string $color
 * @property string $kind
 * @property int $stock
 * @property int $min_stock
 * @property bool $is_low
 */
class Toner extends Entity
{
    protected array $_accessible = [
        'name' => true,
        'part_number' => true,
        'color' => true,
        'kind' => true,
        'min_stock' => true,
        'page_yield' => true,
        'unit_price' => true,
        'note' => true,
        'assets' => true,
    ];

    protected array $_virtual = ['is_low', 'label', 'color_label', 'kind_label'];

    /** Stanje je na minimumu ili ispod njega. */
    protected function _getIsLow(): bool
    {
        return (int)$this->stock <= (int)$this->min_stock;
    }

    protected function _getLabel(): string
    {
        return trim($this->name . ($this->part_number ? ' (' . $this->part_number . ')' : ''));
    }

    protected function _getColorLabel(): string
    {
        return TonersTable::COLORS[$this->color] ?? (string)$this->color;
    }

    protected function _getKindLabel(): string
    {
        return TonersTable::KINDS[$this->kind] ?? (string)$this->kind;
    }
}
