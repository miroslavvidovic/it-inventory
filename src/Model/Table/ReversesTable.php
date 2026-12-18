<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\I18n\Date;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ReversesTable extends Table
{
    public const TYPES = [
        'zaduzenje' => 'Zaduženje',
        'razduzenje' => 'Razduženje',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('reverses');
        $this->setDisplayField('number');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees');
        $this->belongsTo('Users');
        $this->hasMany('ReverseItems', [
            'dependent' => true,
            'cascadeCallbacks' => false,
            'saveStrategy' => 'append',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->inList('type', array_keys(self::TYPES), 'Izaberite vrstu reversa.')
            ->requirePresence('type', 'create')
            ->date('issue_date', ['ymd'], 'Neispravan datum.')
            ->requirePresence('issue_date', 'create')
            ->notEmptyDate('issue_date', 'Unesite datum.')
            ->requirePresence('employee_id', 'create')
            ->notEmptyString('employee_id', 'Izaberite zaposlenog.')
            ->scalar('note')
            ->allowEmptyString('note');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['number'], 'Broj reversa već postoji.'));
        $rules->add($rules->existsIn(['employee_id'], 'Employees'), ['errorField' => 'employee_id']);

        return $rules;
    }

    /**
     * Sledeći broj reversa za godinu: REV-2026-0001, REV-2026-0002 ...
     */
    public function nextNumber(?Date $date = null): string
    {
        $year = ($date ?? Date::now())->format('Y');
        $prefix = 'REV-' . $year . '-';
        $last = $this->find()
            ->select(['number'])
            ->where(['number LIKE' => $prefix . '%'])
            ->orderBy(['number' => 'DESC'])
            ->first();
        $next = $last ? ((int)substr($last->number, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }
}
