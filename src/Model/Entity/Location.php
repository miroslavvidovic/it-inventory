<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Location extends Entity
{
    protected array $_accessible = [
        'name' => true,
        'note' => true,
    ];
}
