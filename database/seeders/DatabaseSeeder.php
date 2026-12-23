<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            MasterDataPermissionSeeder::class,
            PondokSettingSeeder::class,
            EducationUnitSeeder::class,
            InitialAdminSeeder::class,
            AcademicPermissionSeeder::class,
            AcademicBaselineSeeder::class,
            ReportCardPermissionSeeder::class,
            ReportCardBaselineSeeder::class,
            WebsiteAndPpdbPermissionSeeder::class,
            WebsiteCmsBaselineSeeder::class,
            PpdbBaselineSeeder::class,
            OperationalErpPermissionSeeder::class,
            OperationalErpBaselineSeeder::class,
        ]);
    }
}
