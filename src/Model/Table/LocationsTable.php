<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class LocationsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('locations');
        $this->setDisplayField('name');
        $this->addBehavior('Timestamp');
        $this->hasMany('Assets');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('name')
            ->maxLength('name', 100)
            ->requirePresence('name', 'create')
            ->notEmptyString('name', 'Unesite naziv.')
            ->scalar('note')
            ->maxLength('note', 255)
            ->allowEmptyString('note');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['name'], 'Ovaj naziv već postoji.'));

        return $rules;
    }
}
