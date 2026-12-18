<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\UsersTable;
use Cake\Event\EventInterface;

/**
 * @property \App\Model\Table\UsersTable $Users
 */
class UsersController extends AppController
{
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['login']);
    }

    public function login()
    {
        $this->viewBuilder()->setLayout('login');
        $result = $this->Authentication->getResult();
        if ($result && $result->isValid()) {
            $target = $this->Authentication->getLoginRedirect() ?? ['controller' => 'Assets', 'action' => 'index'];

            return $this->redirect($target);
        }
        if ($this->request->is('post')) {
            $this->Flash->error('Pogrešno korisničko ime ili lozinka.');
        }
    }

    public function logout()
    {
        $this->Authentication->logout();

        return $this->redirect(['action' => 'login']);
    }

    public function index()
    {
        $users = $this->Users->find()->orderBy(['Users.active' => 'DESC', 'Users.full_name' => 'ASC'])->all();
        $this->set(compact('users'));
        $this->set('roles', UsersTable::ROLES);
    }

    public function add()
    {
        $user = $this->Users->newEmptyEntity();
        $user->active = true;
        $user->role = 'viewer';
        if ($this->request->is('post')) {
            $user = $this->Users->patchEntity($user, $this->request->getData());
            if ($this->Users->save($user)) {
                $this->Flash->success('Korisnik je dodat.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Korisnik nije sačuvan. Proverite polja.');
        }
        $this->set(compact('user'));
        $this->set('roles', UsersTable::ROLES);
        $this->render('form');
    }

    public function edit(?string $id = null)
    {
        $user = $this->Users->get($id);
        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            if (($data['password'] ?? '') === '') {
                unset($data['password']);
            }
            $isSelf = (int)$user->id === (int)$this->currentUser()->getIdentifier();
            if ($isSelf) {
                // Sopstvenu ulogu i status ne menjamo, da se niko ne zaključa slučajno
                unset($data['role'], $data['active']);
            }
            $user = $this->Users->patchEntity($user, $data);
            if ($this->Users->save($user)) {
                $this->Flash->success('Korisnik je sačuvan.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Korisnik nije sačuvan. Proverite polja.');
        }
        $user->password = '';
        $this->set(compact('user'));
        $this->set('roles', UsersTable::ROLES);
        $this->render('form');
    }

    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $user = $this->Users->get($id);
        if ((int)$user->id === (int)$this->currentUser()->getIdentifier()) {
            $this->Flash->error('Ne možete obrisati sopstveni nalog.');
        } elseif ($this->Users->delete($user)) {
            $this->Flash->success('Korisnik je obrisan.');
        } else {
            $this->Flash->error('Korisnik nije obrisan.');
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Promena sopstvene lozinke (dostupno i ulozi viewer).
     */
    public function password()
    {
        $user = $this->Users->get($this->currentUser()->getIdentifier());
        if ($this->request->is(['post', 'put'])) {
            $current = (string)$this->request->getData('current_password');
            $new = (string)$this->request->getData('new_password');
            $repeat = (string)$this->request->getData('repeat_password');
            $hasher = new \Authentication\PasswordHasher\DefaultPasswordHasher();
            $row = $this->Users->find()->select(['password'])->where(['id' => $user->id])->firstOrFail();

            if (!$hasher->check($current, $row->password)) {
                $this->Flash->error('Trenutna lozinka nije tačna.');
            } elseif ($new !== $repeat) {
                $this->Flash->error('Nove lozinke se ne poklapaju.');
            } else {
                $user = $this->Users->patchEntity($user, ['password' => $new], ['fields' => ['password']]);
                if ($this->Users->save($user)) {
                    $this->Flash->success('Lozinka je promenjena.');

                    return $this->redirect(['controller' => 'Assets', 'action' => 'index']);
                }
                $this->Flash->error(implode(' ', \Cake\Utility\Hash::flatten($user->getErrors())));
            }
        }
    }
}
