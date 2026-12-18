<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Controller\Controller;
use Cake\Event\EventInterface;

/**
 * Zajednička osnova svih kontrolera.
 *
 * @property \Authentication\Controller\Component\AuthenticationComponent $Authentication
 */
class AppController extends Controller
{
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Flash');
        $this->loadComponent('Authentication.Authentication');
    }

    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);
        $user = $this->currentUser();
        $this->set('currentUser', $user);
        $this->set('canEdit', $user !== null && $user['role'] === 'editor');
    }

    /**
     * Prijavljeni korisnik ili null.
     */
    protected function currentUser(): mixed
    {
        return $this->request->getAttribute('identity');
    }

    /**
     * Opcije za snimanje sredstava, da bi se izmena upisala u istoriju.
     *
     * @return array<string, mixed>
     */
    protected function logOptions(array $extra = []): array
    {
        $user = $this->currentUser();

        return ['_user' => [
            'id' => $user?->getIdentifier(),
            'username' => $user['username'] ?? null,
            'full_name' => $user['full_name'] ?? null,
        ]] + $extra;
    }
}
