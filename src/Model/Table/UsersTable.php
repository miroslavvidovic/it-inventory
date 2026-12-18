<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class UsersTable extends Table
{
    public const ROLES = [
        'editor' => 'Editor (unos i izmene)',
        'viewer' => 'Pregled (samo čitanje)',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('users');
        $this->setDisplayField('full_name');
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('username')
            ->maxLength('username', 50)
            ->requirePresence('username', 'create')
            ->notEmptyString('username', 'Unesite korisničko ime.')
            ->regex('username', '/^[a-zA-Z0-9._-]+$/', 'Dozvoljena su slova bez kvačica, brojevi, tačka, crtica i donja crta.')
            ->scalar('full_name')
            ->maxLength('full_name', 100)
            ->requirePresence('full_name', 'create')
            ->notEmptyString('full_name', 'Unesite ime i prezime.')
            ->requirePresence('password', 'create')
            ->notEmptyString('password', 'Unesite lozinku.', 'create')
            ->allowEmptyString('password', null, 'update')
            ->minLength('password', 8, 'Lozinka mora imati najmanje 8 znakova.')
            ->inList('role', array_keys(self::ROLES), 'Izaberite ulogu.')
            ->boolean('active');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['username'], 'Korisničko ime je zauzeto.'));

        return $rules;
    }

    public function findActive(SelectQuery $query): SelectQuery
    {
        return $query->where(['Users.active' => true]);
    }
}
