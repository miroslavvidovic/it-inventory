<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class ReverseItem extends Entity
{
    protected array $_accessible = [
        'asset_id' => true,
        'inventory_number' => true,
        'description' => true,
        'serial_number' => true,
    ];
}
