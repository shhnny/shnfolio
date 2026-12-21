<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class ExpertiseSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('portfolio.owner.email');

        if (! is_string($email) || $email === '') {
            $this->command?->error('Portfolio owner email is not configured.');

            return;
        }

        $owner = User::query()->where('email', $email)->first();

        if (! $owner) {
            $this->command?->error('Portfolio owner account was not found.');

            return;
        }

        if ($owner->expertises()->exists()) {
            $this->command?->info('Expertise records already exist. Skipping.');

            return;
        }

        $expertises = [
            ['name' => 'Web Development', 'percentage' => 90],
            ['name' => 'Motion Graphics', 'percentage' => 78],
            ['name' => 'Photography', 'percentage' => 96],
            ['name' => 'Graphic Design / Editing', 'percentage' => 88],
            ['name' => 'UI/UX Design', 'percentage' => 90],
        ];

        foreach ($expertises as $index => $expertise) {
            $owner->expertises()->create([
                ...$expertise,
                'display_order' => $index + 1,
                'is_published' => true,
            ]);
        }

        $this->command?->info('Seeded 5 expertise records.');
    }
}
