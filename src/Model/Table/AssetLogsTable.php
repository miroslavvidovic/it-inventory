<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class AssetLogsTable extends Table
{
    public const ACTIONS = [
        'kreirano' => 'Uneto',
        'izmenjeno' => 'Izmenjeno',
        'obrisano' => 'Obrisano',
        'zaduzeno' => 'Zaduženo',
        'razduzeno' => 'Razduženo',
        'servis' => 'Servis',
        'prilog' => 'Prilog',
        'toner' => 'Toner',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('asset_logs');
        $this->addBehavior('Timestamp', [
            'events' => ['Model.beforeSave' => ['created' => 'new']],
        ]);
        $this->belongsTo('Assets');
        $this->belongsTo('Users');
    }
}
