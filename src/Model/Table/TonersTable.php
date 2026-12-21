<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Toneri i drugi potrošni materijal za štampače.
 */
class TonersTable extends Table
{
    public const COLORS = [
        'black' => 'Crni',
        'cyan' => 'Cijan (plavi)',
        'magenta' => 'Magenta (crveni)',
        'yellow' => 'Žuti',
        'other' => 'Ostalo',
    ];

    public const KINDS = [
        'toner' => 'Toner',
        'drum' => 'Bubanj (drum)',
        'ink' => 'Kertridž sa mastilom',
        'other' => 'Ostalo',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('toners');
        $this->setDisplayField('name');
        $this->addBehavior('Timestamp');
        $this->belongsToMany('Assets', [
            'joinTable' => 'assets_toners',
            'sort' => ['Assets.inventory_number' => 'ASC'],
        ]);
        $this->hasMany('TonerMovements', [
            'dependent' => true,
            'sort' => ['TonerMovements.movement_date' => 'DESC', 'TonerMovements.id' => 'DESC'],
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('name')->maxLength('name', 100)
            ->requirePresence('name', 'create')
            ->notEmptyString('name', 'Unesite naziv, npr. HP 59A.')
            ->scalar('part_number')->maxLength('part_number', 50)->allowEmptyString('part_number')
            ->inList('color', array_keys(self::COLORS))
            ->inList('kind', array_keys(self::KINDS))
            ->integer('min_stock', 'Unesite ceo broj.')
            ->greaterThanOrEqual('min_stock', 0, 'Minimum ne može biti negativan.')
            ->integer('page_yield', 'Unesite ceo broj.')->allowEmptyString('page_yield')
            ->decimal('unit_price', null, 'Unesite iznos, npr. 85.00')->allowEmptyString('unit_price')
            ->greaterThanOrEqual('unit_price', 0, 'Cena ne može biti negativna.')
            ->scalar('note')->maxLength('note', 255)->allowEmptyString('note');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['name'], 'Toner sa ovim nazivom već postoji.'));

        return $rules;
    }

    public function findLow(SelectQuery $query): SelectQuery
    {
        return $query->where(['Toners.stock <= Toners.min_stock']);
    }
}
