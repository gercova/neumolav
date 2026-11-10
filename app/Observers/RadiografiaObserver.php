<?php

namespace App\Observers;

use App\Models\Radiografia;

class RadiografiaObserver
{
    public function created(Radiografia $radiografia): void
    {
        $radiografia->logModuleAccess('Radiografia', $radiografia->id);
    }
}

