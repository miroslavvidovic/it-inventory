<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Table\TonerMovementsTable;
use Cake\ORM\Entity;

/**
 * Promena stanja tonera. quantity je sa znakom: + prijem, - izdavanje, ± korekcija.
 *
 * @property string $type
 * @property int $quantity
 */
class TonerMovement extends Entity
{
    protected array $_accessible = [];

    protected array $_virtual = ['type_label'];

    protected function _getTypeLabel(): string
    {
        return TonerMovementsTable::TYPES[$this->type] ?? (string)$this->type;
    }
}
