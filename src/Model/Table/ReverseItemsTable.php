<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class ReverseItemsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('reverse_items');
        $this->belongsTo('Reverses');
        $this->belongsTo('Assets');
    }
}
