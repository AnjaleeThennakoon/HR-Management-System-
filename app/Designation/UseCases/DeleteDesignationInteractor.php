<?php

namespace App\Designation\UseCases;

use App\Designation\Entities\Models\Designation;

class DeleteDesignationInteractor
{
    public function execute(string $id): void
    {
        $designation = Designation::findOrFail($id);

        $designation->delete();
    }
}
