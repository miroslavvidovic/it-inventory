<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Servis i kvarovi sredstva. Forme su na kartici sredstva.
 *
 * @property \App\Model\Table\AssetServicesTable $AssetServices
 */
class AssetServicesController extends AppController
{
    public function add(?string $assetId = null)
    {
        $assets = $this->fetchTable('Assets');
        $asset = $assets->get($assetId);
        $service = $this->AssetServices->newEmptyEntity();

        if ($this->request->is('post')) {
            $service = $this->AssetServices->patchEntity($service, $this->request->getData());
            $service->set('asset_id', $asset->id);
            $user = $this->currentUser();
            $service->set('user_id', $user->getIdentifier());
            $service->set('user_name', (string)($user['full_name'] ?? $user['username']));

            $ok = $this->AssetServices->getConnection()->transactional(function () use ($service, $asset, $assets) {
                if (!$this->AssetServices->save($service, ['atomic' => false])) {
                    return false;
                }
                $assets->writeLog($asset, 'servis', [
                    'Servis' => ['—', $service->problem . ($service->vendor ? ' (' . $service->vendor . ')' : '')],
                ], $this->logOptions()['_user'], (int)$asset->id);

                // Ako sredstvo odlazi na servis, menja se i status
                if (!$service->returned_date && $this->request->getData('set_status') && $asset->status !== 'na_servisu') {
                    $asset = $assets->patchEntity($asset, ['status' => 'na_servisu'], ['fields' => ['status']]);
                    $assets->saveOrFail($asset, $this->logOptions(['atomic' => false]));
                }

                return true;
            });

            if ($ok) {
                $this->Flash->success('Servis je upisan.');
            } else {
                $this->Flash->error('Servis nije upisan: ' . implode(' ', \Cake\Utility\Hash::flatten($service->getErrors())));
            }
        }

        return $this->redirect(['controller' => 'Assets', 'action' => 'view', $asset->id, '#' => 'servis']);
    }

    public function edit(?string $id = null)
    {
        $service = $this->AssetServices->get($id, contain: ['Assets']);
        $asset = $service->asset;
        $wasOpen = $service->is_open;

        if ($this->request->is(['post', 'put', 'patch'])) {
            $service = $this->AssetServices->patchEntity($service, $this->request->getData());
            $assets = $this->fetchTable('Assets');
            $ok = $this->AssetServices->getConnection()->transactional(function () use ($service, $asset, $assets, $wasOpen) {
                if (!$this->AssetServices->save($service, ['atomic' => false])) {
                    return false;
                }
                // Vraćeno sa servisa: status se vraća na "U upotrebi" (ako je zaduženo) ili "Na skladištu"
                if ($wasOpen && $service->returned_date && $asset->status === 'na_servisu') {
                    $fresh = $assets->get($asset->id);
                    $fresh = $assets->patchEntity($fresh, [
                        'status' => $fresh->employee_id ? 'u_upotrebi' : 'na_skladistu',
                    ], ['fields' => ['status']]);
                    $assets->saveOrFail($fresh, $this->logOptions(['atomic' => false]));
                }

                return true;
            });
            if ($ok) {
                $this->Flash->success('Servis je sačuvan.');

                return $this->redirect(['controller' => 'Assets', 'action' => 'view', $asset->id, '#' => 'servis']);
            }
            $this->Flash->error('Servis nije sačuvan. Proverite polja.');
        }
        $this->set(compact('service', 'asset'));
    }

    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $service = $this->AssetServices->get($id);
        if ($this->AssetServices->delete($service)) {
            $this->Flash->success('Zapis o servisu je obrisan.');
        } else {
            $this->Flash->error('Zapis nije obrisan.');
        }

        return $this->redirect(['controller' => 'Assets', 'action' => 'view', $service->asset_id, '#' => 'servis']);
    }
}
