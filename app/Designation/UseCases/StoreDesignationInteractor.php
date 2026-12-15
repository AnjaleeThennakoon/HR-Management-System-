<?php

namespace App\Designation\UseCases;

use App\Designation\Entities\Models\Designation;
use App\Designation\UseCases\Data\DesignationDTO;

class StoreDesignationInteractor
{
    public function execute(DesignationDTO $dto): DesignationDTO
    {
        $designationData = $this->getDesignationWithNewLevel([
            'name' => $dto->name,
            'upper_level' => $dto->upperLevel,
        ]);

        $designation = Designation::create($designationData);

        return DesignationDTO::fromModel($designation);
    }

    private function getDesignationWithNewLevel(array $designation): array
    {
        if (empty($designation['upper_level'])) {
            $designation['level'] = $this->getNextLevel();

            return $designation;
        }

        $parent = Designation::findOrFail($designation['upper_level']);
        $designation['level'] = $parent->level + 1;
        $this->shiftLevelsForFirstChild($parent, $designation['level']);

        return $designation;
    }

    private function getNextLevel(): int
    {
        return (Designation::max('level') ?? 0) + 1;
    }

    private function shiftLevelsForFirstChild(Designation $parent, int $level): void
    {
        $hasSibling = Designation::where('upper_level', $parent->id)->exists();

        if ($hasSibling) {
            return;
        }

        Designation::where('level', '>=', $level)->increment('level');
    }
}
