<?php

use App\Models\User;
use Database\Seeders\LatinSetSeeder;

test('the latin seeder gives the newest user the latin set only once', function () {
    User::factory()->create();
    $user = User::factory()->create();

    $this->seed(LatinSetSeeder::class);
    $this->seed(LatinSetSeeder::class);

    $studySet = $user->studySets()->sole();
    expect($studySet->cards()->count())->toBe(57);
});
