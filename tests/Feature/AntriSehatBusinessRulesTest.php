<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Queue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AntriSehatBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleDoctor(array $overrides = []): Doctor
    {
        return Doctor::create(array_merge([
            'name' => 'dr. Andi Pratama',
            'poli' => 'Poli Umum',
            'poli_prefix' => 'PU',
            'practice_day' => 'Monday',
            'start_time' => '08:00:00',
            'end_time' => '14:00:00',
            'max_quota' => 2,
        ], $overrides));
    }

    public function test_br01_nomor_antrean_terbit_berurutan_dan_tolak_jika_kuota_penuh(): void
    {
        $doctor = $this->createSampleDoctor(['max_quota' => 2]);

        // Pasien ke-1: mendapat PU-001
        $res1 = $this->postJson('/api/queues', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Budi Santoso',
        ]);
        $res1->assertStatus(201)
             ->assertJsonPath('data.queue_number', 'PU-001');

        // Pasien ke-2: mendapat PU-002
        $res2 = $this->postJson('/api/queues', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Siti Aminah',
        ]);
        $res2->assertStatus(201)
             ->assertJsonPath('data.queue_number', 'PU-002');

        // Pasien ke-3: ditolak (422) karena kuota sesi (2) sudah penuh
        $res3 = $this->postJson('/api/queues', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Andi Wijaya',
        ]);
        $res3->assertStatus(422);
    }

    public function test_br02_janji_temu_tolak_luar_jam_praktik_dan_jadwal_bentrok(): void
    {
        $doctor = $this->createSampleDoctor([
            'practice_day' => 'Monday',
            'start_time' => '08:00:00',
            'end_time' => '14:00:00',
        ]);

        // Ambil tanggal hari Senin berikutnya
        $nextMonday = Carbon::parse('next monday')->toDateString();

        // 1. Gagal jika jam di luar jadwal praktik dokter (20:00)
        $outsideHours = $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Rina Kartika',
            'appointment_date' => $nextMonday,
            'appointment_time' => '20:00',
        ]);
        $outsideHours->assertStatus(422);

        // 2. Berhasil pada jam praktik valid (09:00)
        $validBooking = $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Rina Kartika',
            'appointment_date' => $nextMonday,
            'appointment_time' => '09:00',
        ]);
        $validBooking->assertStatus(201);

        // 3. Gagal jika pasien lain memesan tanggal & jam yang sama (bentrok)
        $conflictBooking = $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Dedi Kusuma',
            'appointment_date' => $nextMonday,
            'appointment_time' => '09:00',
        ]);
        $conflictBooking->assertStatus(422);
    }

    public function test_br03_reset_antrean_harian_mengembalikan_nomor_urut_ke_001(): void
    {
        $doctor = $this->createSampleDoctor(['max_quota' => 30]);

        // Terbitkan antrean pertama -> PU-001
        $this->postJson('/api/queues', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Pasien Sebelum Reset',
        ])->assertStatus(201)
          ->assertJsonPath('data.queue_number', 'PU-001');

        // Jalankan command reset harian
        $this->artisan('queue:reset-daily')->assertExitCode(0);

        // Terbitkan antrean baru setelah reset -> kembali menjadi PU-001
        $afterReset = $this->postJson('/api/queues', [
            'doctor_id' => $doctor->id,
            'patient_name' => 'Pasien Setelah Reset',
        ]);
        $afterReset->assertStatus(201)
                   ->assertJsonPath('data.queue_number', 'PU-001');
    }
}
