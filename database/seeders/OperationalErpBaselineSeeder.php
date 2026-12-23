<?php

namespace Database\Seeders;

use App\Modules\AbsensiPerizinan\Models\StudentAttendance;
use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\FeeType;
use App\Modules\KeuanganPondok\Services\FinanceService;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\ManajemenAsrama\Models\DormitoryPlacement;
use App\Modules\ManajemenAsrama\Models\DormitoryRoom;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\TahfidzKeagamaan\Models\ReligiousActivity;
use App\Modules\TahfidzKeagamaan\Models\TahfidzRecord;
use Illuminate\Database\Seeder;

/**
 * Seeds idempotent Phase 6 baseline fee types, dormitories, attendance, and tahfidz/activity samples.
 */
class OperationalErpBaselineSeeder extends Seeder
{
    public function run(): void
    {
        $actor = User::query()->orderBy('id')->first();
        if (! $actor) {
            return;
        }

        $syahriah = FeeType::query()->updateOrCreate(
            ['code' => 'SYH-BULANAN'],
            [
                'name' => 'Syahriah & Konsumsi Bulanan',
                'billing_cycle' => 'bulanan',
                'default_amount' => 550000,
                'description' => 'Iuran bulanan pendidikan kepesantrenan dan konsumsi.',
                'is_active' => true,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]
        );

        FeeType::query()->updateOrCreate(
            ['code' => 'ASM-TAHUNAN'],
            [
                'name' => 'Pemeliharaan Asrama Tahunan',
                'billing_cycle' => 'tahunan',
                'default_amount' => 750000,
                'description' => 'Biaya pemeliharaan fasilitas asrama santri.',
                'is_active' => true,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]
        );

        $buildingPutra = DormitoryBuilding::query()->updateOrCreate(
            ['code' => 'GD-PUTRA-A'],
            [
                'name' => 'Asrama Putra Abu Bakar',
                'gender_policy' => 'putra',
                'description' => 'Kompleks asrama santri putra.',
                'is_active' => true,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]
        );

        $buildingPutri = DormitoryBuilding::query()->updateOrCreate(
            ['code' => 'GD-PUTRI-A'],
            [
                'name' => 'Asrama Putri Khadijah',
                'gender_policy' => 'putri',
                'description' => 'Kompleks asrama santri putri.',
                'is_active' => true,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]
        );

        $roomPutra = DormitoryRoom::query()->updateOrCreate(
            ['code' => 'KM-AB-01'],
            [
                'dormitory_building_id' => $buildingPutra->id,
                'name' => 'Abu Bakar 01',
                'floor' => '1',
                'capacity' => 20,
                'is_active' => true,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]
        );

        $roomPutri = DormitoryRoom::query()->updateOrCreate(
            ['code' => 'KM-KH-01'],
            [
                'dormitory_building_id' => $buildingPutri->id,
                'name' => 'Khadijah 01',
                'floor' => '1',
                'capacity' => 20,
                'is_active' => true,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]
        );

        $firstMale = Student::query()->where('status', 'aktif')->where('gender', 'L')->first();
        if ($firstMale && ! DormitoryPlacement::query()->where('student_id', $firstMale->id)->where('status', 'active')->exists()) {
            DormitoryPlacement::query()->create([
                'student_id' => $firstMale->id,
                'dormitory_room_id' => $roomPutra->id,
                'status' => DormitoryPlacement::STATUS_ACTIVE,
                'started_at' => now()->toDateString(),
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $firstMale->update(['current_dormitory_label' => "{$buildingPutra->name} / {$roomPutra->name}"]);
        }

        $firstFemale = Student::query()->where('status', 'aktif')->where('gender', 'P')->first();
        if ($firstFemale && ! DormitoryPlacement::query()->where('student_id', $firstFemale->id)->where('status', 'active')->exists()) {
            DormitoryPlacement::query()->create([
                'student_id' => $firstFemale->id,
                'dormitory_room_id' => $roomPutri->id,
                'status' => DormitoryPlacement::STATUS_ACTIVE,
                'started_at' => now()->toDateString(),
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $firstFemale->update(['current_dormitory_label' => "{$buildingPutri->name} / {$roomPutri->name}"]);
        }

        $sampleStudent = $firstMale ?? $firstFemale;
        if ($sampleStudent) {
            if (! $sampleStudent->hasAttribute('id') || ! \App\Modules\KeuanganPondok\Models\StudentInvoice::query()->where('student_id', $sampleStudent->id)->exists()) {
                $financeService = app(FinanceService::class);
                $invoice = $financeService->issueInvoice([
                    'student_id' => $sampleStudent->id,
                    'fee_type_id' => $syahriah->id,
                    'academic_year_id' => AcademicYear::query()->active()->value('id'),
                    'billing_period' => now()->format('Y-m'),
                    'due_date' => now()->addDays(14)->toDateString(),
                    'discount_amount' => 50000,
                    'discount_note' => 'Keringanan Santri Berprestasi',
                ], $actor);

                $financeService->recordPayment($invoice, [
                    'amount' => 250000,
                    'payment_method' => 'tunai',
                    'notes' => 'Pembayaran awal semester',
                ], $actor);
            }

            if (! StudentAttendance::query()->where('student_id', $sampleStudent->id)->whereDate('attendance_date', now()->toDateString())->exists()) {
                StudentAttendance::query()->create([
                    'student_id' => $sampleStudent->id,
                    'attendance_date' => now()->toDateString(),
                    'session_type' => 'harian',
                    'scope_key' => 'pondok',
                    'status' => 'hadir',
                    'recorded_by' => $actor->id,
                ]);
            }

            if (! TahfidzRecord::query()->where('student_id', $sampleStudent->id)->exists()) {
                TahfidzRecord::query()->create([
                    'student_id' => $sampleStudent->id,
                    'mentor_user_id' => $actor->id,
                    'record_date' => now()->toDateString(),
                    'record_type' => 'ziyadah',
                    'juz_number' => 30,
                    'surah_name' => 'An-Naba',
                    'ayah_start' => 1,
                    'ayah_end' => 20,
                    'quality_grade' => 'mumtaz',
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
            }
        }

        if (! ReligiousActivity::query()->exists()) {
            ReligiousActivity::query()->create([
                'title' => 'Kajian Kitab Kuning Ba\'da Maghrib',
                'activity_type' => 'kajian_kitab',
                'activity_date' => now()->toDateString(),
                'location' => 'Masjid Utama Pondok',
                'participant_count' => 150,
                'summary' => 'Pembacaan rutin kitab adab dan fiqih santri.',
                'recorded_by' => $actor->id,
            ]);
        }
    }
}
