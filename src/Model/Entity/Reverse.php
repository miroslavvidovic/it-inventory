<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Table\ReversesTable;
use Cake\ORM\Entity;

/**
 * @property string $number
 * @property string $type
 */
class Reverse extends Entity
{
    protected array $_accessible = [
        'type' => true,
        'issue_date' => true,
        'employee_id' => true,
        'note' => true,
        'reverse_items' => true,
    ];

    protected array $_virtual = ['type_label'];

    protected function _getTypeLabel(): string
    {
        return ReversesTable::TYPES[$this->type] ?? (string)$this->type;
    }
}
