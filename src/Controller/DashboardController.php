<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\I18n\Date;

/**
 * Početna strana: stanje opreme na jednom mestu.
 */
class DashboardController extends AppController
{
    public function index()
    {
        $assets = $this->fetchTable('Assets');
        $today = Date::now();

        $counts = $assets->find()
            ->select(['status', 'cnt' => $assets->find()->func()->count('*')])
            ->groupBy(['status'])
            ->all()
            ->combine('status', 'cnt')
            ->toArray();

        $categoriesQuery = $assets->find();
        $byCategory = $categoriesQuery
            ->select([
                'name' => 'Categories.name',
                'category_id' => 'Assets.category_id',
                'cnt' => $categoriesQuery->func()->count('Assets.id'),
            ])
            ->leftJoinWith('Categories')
            ->where(['Assets.status !=' => 'otpisano'])
            ->groupBy(['Assets.category_id', 'Categories.name'])
            ->orderBy(['cnt' => 'DESC'])
            ->limit(8)
            ->disableHydration()
            ->all()
            ->toList();

        $warranty = $assets->find()
            ->contain(['Categories', 'Employees'])
            ->where([
                'Assets.warranty_until >=' => $today,
                'Assets.warranty_until <=' => $today->addDays(90),
                'Assets.status !=' => 'otpisano',
            ])
            ->orderBy(['Assets.warranty_until' => 'ASC'])
            ->limit(6)
            ->all();

        $attention = $assets->find()
            ->contain(['Categories', 'Employees'])
            ->where(['OR' => [
                'Assets.status' => 'na_servisu',
                ['Assets.status' => 'u_upotrebi', 'Assets.employee_id IS' => null],
            ]])
            ->orderBy(['Assets.modified' => 'DESC'])
            ->limit(6)
            ->all();

        $logs = $this->fetchTable('AssetLogs')->find()
            ->orderBy(['AssetLogs.created' => 'DESC', 'AssetLogs.id' => 'DESC'])
            ->limit(8)
            ->all();

        $reverses = $this->fetchTable('Reverses');
        $reverseCount = $reverses->find()
            ->where(['Reverses.issue_date >=' => $today->startOfYear()])
            ->count();

        $employeeCount = $this->fetchTable('Employees')->find()->where(['active' => true])->count();
        $assignedCount = $assets->find()->where(['employee_id IS NOT' => null])->count();

        $lowToners = $this->fetchTable('Toners')->find('low')->orderBy(['Toners.stock' => 'ASC', 'Toners.name' => 'ASC'])->limit(6)->all();

        $this->set(compact(
            'lowToners', 'counts', 'byCategory', 'warranty', 'attention', 'logs',
            'reverseCount', 'employeeCount', 'assignedCount'
        ));
        $this->set('statuses', \App\Model\Table\AssetsTable::STATUSES);
        $this->set('year', $today->format('Y'));
    }
}
