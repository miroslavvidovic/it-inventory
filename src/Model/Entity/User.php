<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $username
 * @property string $password
 * @property string $full_name
 * @property string $role
 * @property bool $active
 */
class User extends Entity
{
    protected array $_accessible = [
        'username' => true,
        'password' => true,
        'full_name' => true,
        'role' => true,
        'active' => true,
    ];

    protected array $_hidden = ['password'];

    protected function _setPassword(?string $password): ?string
    {
        if ($password === null || $password === '') {
            return $password;
        }

        return (new DefaultPasswordHasher())->hash($password);
    }
}
