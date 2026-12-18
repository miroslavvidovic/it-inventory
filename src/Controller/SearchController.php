<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Routing\Router;

/**
 * Brza pretraga za paletu komandi (Ctrl+K): sredstva, zaposleni, reversi.
 */
class SearchController extends AppController
{
    public function index()
    {
        $q = trim((string)$this->request->getQuery('q'));
        $result = ['assets' => [], 'employees' => [], 'reverses' => []];

        if (mb_strlen($q) >= 2) {
            $like = '%' . $q . '%';

            $assets = $this->fetchTable('Assets')->find()
                ->contain(['Employees', 'Categories'])
                ->where(['OR' => [
                    'Assets.inventory_number LIKE' => $like,
                    'Assets.serial_number LIKE' => $like,
                    'Assets.model LIKE' => $like,
                    'Assets.manufacturer LIKE' => $like,
                    "CONCAT(Employees.first_name, ' ', Employees.last_name) LIKE" => $like,
                    "CONCAT(Employees.last_name, ' ', Employees.first_name) LIKE" => $like,
                ]])
                ->orderBy(['Assets.inventory_number' => 'ASC'])
                ->limit(8)
                ->all();
            foreach ($assets as $a) {
                $result['assets'][] = [
                    'title' => $a->inventory_number,
                    'sub' => trim($a->name . ($a->employee ? ', ' . $a->employee->full_name : '')),
                    'status' => $a->status,
                    'url' => Router::url(['controller' => 'Assets', 'action' => 'view', $a->id]),
                ];
            }

            $employees = $this->fetchTable('Employees')->find()
                ->contain(['Sectors'])
                ->where(['OR' => [
                    "CONCAT(Employees.first_name, ' ', Employees.last_name) LIKE" => $like,
                    "CONCAT(Employees.last_name, ' ', Employees.first_name) LIKE" => $like,
                    'Employees.position LIKE' => $like,
                ]])
                ->orderBy(['Employees.last_name' => 'ASC', 'Employees.first_name' => 'ASC'])
                ->limit(6)
                ->all();
            foreach ($employees as $e) {
                $result['employees'][] = [
                    'title' => $e->full_name,
                    'sub' => (string)($e->sector?->name ?? $e->position ?? ''),
                    'url' => Router::url(['controller' => 'Employees', 'action' => 'view', $e->id]),
                ];
            }

            $reverses = $this->fetchTable('Reverses')->find()
                ->where(['OR' => [
                    'Reverses.number LIKE' => $like,
                    'Reverses.employee_name LIKE' => $like,
                ]])
                ->orderBy(['Reverses.issue_date' => 'DESC'])
                ->limit(4)
                ->all();
            foreach ($reverses as $r) {
                $result['reverses'][] = [
                    'title' => $r->number,
                    'sub' => $r->type_label . ', ' . $r->employee_name . ', ' . $r->issue_date->format('d.m.Y.'),
                    'url' => Router::url(['controller' => 'Reverses', 'action' => 'view', $r->id]),
                ];
            }
        }

        return $this->response
            ->withType('json')
            ->withStringBody((string)json_encode($result, JSON_UNESCAPED_UNICODE));
    }
}
