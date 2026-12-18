<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\ORM\Table;

/**
 * Zajednička logika za jednostavne šifarnike (kategorije, lokacije, sektori).
 * Šabloni su u templates/Lookup.
 */
abstract class LookupController extends AppController
{
    /** Naslov liste, npr. "Kategorije" */
    protected string $title = '';

    /** Jednina, npr. "kategorija" */
    protected string $singular = '';

    /** Asocijacija za brojanje upotrebe, npr. "Assets" */
    protected string $usedBy = 'Assets';

    /** Naziv kolone za broj upotreba */
    protected string $usedByLabel = 'Sredstava';

    /** Da li šifarnik ima polje napomena */
    protected bool $hasNote = false;

    protected function table(): Table
    {
        return $this->fetchTable();
    }

    public function beforeRender(\Cake\Event\EventInterface $event): void
    {
        parent::beforeRender($event);
        $this->set([
            'title' => $this->title,
            'singular' => $this->singular,
            'usedByLabel' => $this->usedByLabel,
            'hasNote' => $this->hasNote,
        ]);
    }

    public function index()
    {
        $table = $this->table();
        $query = $table->find();
        $usedBy = $table->getAssociation($this->usedBy);
        $query->select($table)
            ->select(['used' => $query->func()->count($usedBy->aliasField('id'))])
            ->leftJoinWith($this->usedBy)
            ->groupBy([$table->aliasField('id')])
            ->orderBy([$table->aliasField('name') => 'ASC']);
        $this->set('items', $query->all());
        $this->render('/Lookup/index');
    }

    public function add()
    {
        $table = $this->table();
        $item = $table->newEmptyEntity();
        if ($this->request->is('post')) {
            $item = $table->patchEntity($item, $this->request->getData());
            if ($table->save($item)) {
                $this->Flash->success('Sačuvano.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Nije sačuvano. Proverite polja.');
        }
        $this->set('item', $item);
        $this->render('/Lookup/form');
    }

    public function edit(?string $id = null)
    {
        $table = $this->table();
        $item = $table->get($id);
        if ($this->request->is(['post', 'put', 'patch'])) {
            $item = $table->patchEntity($item, $this->request->getData());
            if ($table->save($item)) {
                $this->Flash->success('Sačuvano.');

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error('Nije sačuvano. Proverite polja.');
        }
        $this->set('item', $item);
        $this->render('/Lookup/form');
    }

    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $table = $this->table();
        $item = $table->get($id);
        if ($table->delete($item)) {
            $this->Flash->success('Obrisano.');
        } else {
            $this->Flash->error('Nije obrisano.');
        }

        return $this->redirect(['action' => 'index']);
    }
}
