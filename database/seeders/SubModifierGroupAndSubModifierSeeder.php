<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SubModifierGroup;
use App\Models\SubModifier;

class SubModifierGroupAndSubModifierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subModifierGroupSequence = SubModifierGroup::max('sequence_number') + 1 ?? 1;

        $submodifierGroups = SubModifierGroup::factory()
            ->count(5)
            ->create()
            ->each(function ($submodifierGroup) use (&$subModifierGroupSequence) {
                $submodifierGroup->sequence_number = $subModifierGroupSequence++;
                $submodifierGroup->save();
            });

        foreach ($submodifierGroups as $submodifierGroup) {
            foreach (range(1, 3) as $i) {
                $sequenceNumber = SubModifier::max('sequence_number') + 1 ?? 1;

                SubModifier::factory()->create([
                    'submodifier_group_id' => $submodifierGroup->id,
                    'sequence_number' => $sequenceNumber,
                ]);
            }
        }
    }
}
