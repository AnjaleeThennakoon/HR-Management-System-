<?php

namespace App\Designation\UseCases;

use App\Designation\Entities\Models\Designation;
use App\Designation\UseCases\Request\DesignationRequest;
use Illuminate\Support\Facades\DB;

class UpdateDesignationInteractor
{
    public function execute(DesignationRequest $designationRequest): Designation
    {
        $designationData = $designationRequest->validated();

        return DB::transaction(function () use ($designationRequest, $designationData) {
            $id = $designationRequest->route('designation')
                ?? $designationRequest->route('id')
                ?? $designationRequest->input('id');

            $designation = Designation::findOrFail($id);

            $newUpperLevel = array_key_exists('upper_level', $designationData)
                ? ($designationData['upper_level'] ?: null)
                : $designation->upper_level;

            if ($designation->upper_level != $newUpperLevel) {
                $this->relinkHierarchy($designation, $newUpperLevel);
            }

            $designation->update([
                'name' => $designationData['name'],
            ]);

            $this->recalculateAllLevels();

            return $designation->refresh();
        });
    }

    private function relinkHierarchy(Designation $designation, ?int $newUpperLevel): void
    {
        $childOfCurrent = Designation::where('upper_level', $designation->id)->first();
        if ($childOfCurrent) {
            $childOfCurrent->update(['upper_level' => $designation->upper_level]);
        }

        $existingChildUnderNewUpper = Designation::where('upper_level', $newUpperLevel)
            ->whereKeyNot($designation->id)
            ->first();

        $designation->update(['upper_level' => $newUpperLevel]);

        if ($existingChildUnderNewUpper) {
            $existingChildUnderNewUpper->update(['upper_level' => $designation->id]);
        }
    }

    private function recalculateAllLevels(): void
    {
        $roots = Designation::whereNull('upper_level')->get();

        foreach ($roots as $root) {
            $root->update(['level' => 1]);
            $this->updateChildrenLevels($root);
        }
    }

    private function updateChildrenLevels(Designation $parent): void
    {
        $children = Designation::where('upper_level', $parent->id)->get();

        foreach ($children as $child) {
            $child->update(['level' => $parent->level + 1]);
            $this->updateChildrenLevels($child);
        }
    }
}
