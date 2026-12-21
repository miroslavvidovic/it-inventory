<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class TonerMovementsTable extends Table
{
    public const TYPES = [
        'prijem' => 'Prijem',
        'izdavanje' => 'Izdavanje',
        'korekcija' => 'Korekcija stanja',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('toner_movements');
        $this->addBehavior('Timestamp', ['events' => ['Model.beforeSave' => ['created' => 'new']]]);
        $this->belongsTo('Toners');
        $this->belongsTo('Assets');
        $this->belongsTo('Users');
    }
}
