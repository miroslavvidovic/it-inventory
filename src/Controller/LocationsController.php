<?php
declare(strict_types=1);

namespace App\Controller;

class LocationsController extends LookupController
{
    protected string $title = 'Lokacije';
    protected string $singular = 'lokacija';
    protected bool $hasNote = true;
}
