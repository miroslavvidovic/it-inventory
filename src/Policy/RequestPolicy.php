<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Authorization\Policy\RequestPolicyInterface;
use Cake\Http\ServerRequest;

/**
 * Dvije uloge:
 *  - editor: sve (pregled, unos, izmjena, brisanje, korisnici)
 *  - viewer: samo pregled, pretraga, export i PDF; može promijeniti svoju lozinku
 */
class RequestPolicy implements RequestPolicyInterface
{
    /**
     * Akcije dozvoljene ulozi viewer.
     */
    public const READ_ACTIONS = ['index', 'view', 'export', 'pdf', 'login', 'logout', 'password', 'consumption'];

    public function canAccess(?IdentityInterface $identity, ServerRequest $request): bool
    {
        // Neprijavljeni korisnik: o tome odlučuje Authentication (preusmjerava na login)
        if ($identity === null) {
            return true;
        }

        if ($identity['role'] === 'editor') {
            return true;
        }

        $controller = $request->getParam('controller');
        $action = $request->getParam('action');

        if ($controller === 'Error') {
            return true;
        }

        // Upravljanje korisnicima je samo za editora
        if ($controller === 'Users') {
            return in_array($action, ['login', 'logout', 'password'], true);
        }

        return in_array($action, self::READ_ACTIONS, true);
    }
}
