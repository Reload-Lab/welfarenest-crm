<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Database\Seeders\WnPlusRoleSeeder;
use Database\Seeders\WnPlusLevelSeeder;


class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'alessio.attanasio@reloadlab.it'],
            [
                'name' => 'Alessio Attanasio',
                'password' => Hash::make('C4rt3s10'),
            ]
        );

        $this->call([
            OrganizationTypeSeeder::class,
            OrganizationNatureSeeder::class,
            OrganizationSizeSeeder::class,
            OrganizationSectorSeeder::class,
            OrganizationRoleSeeder::class,
            QualificationSeeder::class,
            DepartmentSeeder::class,
            ContactTypeSeeder::class,
            ContactUsageSeeder::class,
            AddressTypeSeeder::class,
            LeadStatusSeeder::class,
            LeadSourceSeeder::class,
            ConsentTypeSeeder::class,
            ConsentVersionSeeder::class,
            WnPlusRoleSeeder::class,
            WnPlusLevelSeeder::class,
        ]);
    }
}
