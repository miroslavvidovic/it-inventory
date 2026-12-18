<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class EmployeesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employees');
        $this->setDisplayField('full_name');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Sectors');
        $this->hasMany('Assets');
        $this->hasMany('Reverses');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('first_name')
            ->maxLength('first_name', 50)
            ->requirePresence('first_name', 'create')
            ->notEmptyString('first_name', 'Unesite ime.')
            ->scalar('last_name')
            ->maxLength('last_name', 50)
            ->requirePresence('last_name', 'create')
            ->notEmptyString('last_name', 'Unesite prezime.')
            ->scalar('position')
            ->maxLength('position', 100)
            ->allowEmptyString('position')
            ->allowEmptyString('sector_id')
            ->email('email', false, 'Neispravna e-mail adresa.')
            ->allowEmptyString('email')
            ->scalar('phone')
            ->maxLength('phone', 50)
            ->allowEmptyString('phone')
            ->boolean('active');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['sector_id'], 'Sectors'), ['errorField' => 'sector_id']);

        return $rules;
    }
}
