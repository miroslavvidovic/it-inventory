<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\TagsTable;

/**
 * Šifarnik tagova (naziv + boja).
 *
 * @property \App\Model\Table\TagsTable $Tags
 */
class TagsController extends AppController
{
    public function index()
    {
        $query = $this->Tags->find();
        $tags = $query
            ->select($this->Tags)
            ->select(['used' => $query->func()->count('Assets.id')])
            ->leftJoinWith('Assets')
            ->groupBy(['Tags.id'])
            ->orderBy(['Tags.name' => 'ASC'])
            ->all();
        $this->set(compact('tags'));
        $this->set('colors', TagsTable::COLORS);
    }

    public function add()
    {
        $tag = $this->Tags->newEntity(['color' => 'blue'], ['validate' => false]);
        if ($this->request->is('post')) {
            $tag = $this->Tags->patchEntity($tag, $this->request->getData());
            if ($this->Tags->save($tag)) {
                $this->Flash->success('Tag „' . $tag->name . '" je dodat.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Tag nije sačuvan. Proverite polja.');
        }
        $this->set(compact('tag'));
        $this->set('colors', TagsTable::COLORS);
        $this->render('form');
    }

    public function edit(?string $id = null)
    {
        $tag = $this->Tags->get($id);
        if ($this->request->is(['post', 'put', 'patch'])) {
            $tag = $this->Tags->patchEntity($tag, $this->request->getData());
            if ($this->Tags->save($tag)) {
                $this->Flash->success('Tag je sačuvan.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Tag nije sačuvan. Proverite polja.');
        }
        $this->set(compact('tag'));
        $this->set('colors', TagsTable::COLORS);
        $this->render('form');
    }

    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $tag = $this->Tags->get($id);
        if ($this->Tags->delete($tag)) {
            $this->Flash->success('Tag „' . $tag->name . '" je obrisan i uklonjen sa opreme.');
        } else {
            $this->Flash->error('Tag nije obrisan.');
        }

        return $this->redirect(['action' => 'index']);
    }
}
