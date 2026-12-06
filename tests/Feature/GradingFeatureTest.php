<?php

namespace Tests\Feature;

use App\Exports\GradesExport;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Extracurricular;
use App\Models\ExtracurricularStudent;
use App\Models\Grade;
use App\Models\GradeLock;
use App\Models\GradingPeriod;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradingFeatureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{admin: User, instructor: User, otherInstructor: User, studentA: Student, studentB: Student, ekskul: Extracurricular, otherEkskul: Extracurricular, period: GradingPeriod}
     */
    private function seedGradingFixtures(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Sekolah']);
        $instructor = User::factory()->create(['role' => 'instructor', 'name' => 'Pak Budi Pembina']);
        $otherInstructor = User::factory()->create(['role' => 'instructor', 'name' => 'Bu Rina Pembina']);

        $ekskul = Extracurricular::create([
            'name' => 'Basket',
            'category' => Extracurricular::CATEGORY_EXTRACURRICULAR,
            'sub_category' => 'Olahraga',
            'schedule' => 'Senin, 15:30 - 17:00',
            'user_id' => $instructor->id,
        ]);

        $otherEkskul = Extracurricular::create([
            'name' => 'Futsal',
            'category' => Extracurricular::CATEGORY_EXTRACURRICULAR,
            'sub_category' => 'Olahraga',
            'schedule' => 'Rabu, 15:30 - 17:00',
            'user_id' => $otherInstructor->id,
        ]);

        $studentUserA = User::factory()->create(['role' => 'student', 'name' => 'Andi Pratama']);
        $studentA = Student::create([
            'user_id' => $studentUserA->id,
            'nis' => '123001',
            'full_name' => 'Andi Pratama',
            'grade_class' => 'XI PPLG 1',
            'gender' => 'L',
        ]);

        $studentUserB = User::factory()->create(['role' => 'student', 'name' => 'Siti Lestari']);
        $studentB = Student::create([
            'user_id' => $studentUserB->id,
            'nis' => '123002',
            'full_name' => 'Siti Lestari',
            'grade_class' => 'XI PPLG 2',
            'gender' => 'P',
        ]);

        foreach ([$studentA, $studentB] as $student) {
            ExtracurricularStudent::create([
                'student_id' => $student->id,
                'extracurricular_id' => $ekskul->id,
                'registration_status' => 'accepted',
                'registered_at' => now(),
            ]);
        }

        $period = GradingPeriod::create([
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        return compact('admin', 'instructor', 'otherInstructor', 'studentA', 'studentB', 'ekskul', 'otherEkskul', 'period');
    }

    public function test_admin_can_manage_and_activate_grading_periods(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Tahun ajaran tidak berurutan harus ditolak
        $this->actingAs($admin)
            ->post(route('admin.grading-periods.store'), [
                'academic_year' => '2026/2028',
                'semester' => 'Ganjil',
            ])
            ->assertSessionHasErrors('academic_year');

        // Periode pertama otomatis menjadi aktif
        $this->actingAs($admin)
            ->post(route('admin.grading-periods.store'), [
                'academic_year' => '2026/2027',
                'semester' => 'Ganjil',
            ])
            ->assertRedirect();

        $first = GradingPeriod::firstOrFail();
        $this->assertTrue($first->is_active);

        // Tambah periode kedua lalu aktifkan
        $this->actingAs($admin)
            ->post(route('admin.grading-periods.store'), [
                'academic_year' => '2026/2027',
                'semester' => 'Genap',
            ])
            ->assertRedirect();

        $second = GradingPeriod::where('semester', 'Genap')->firstOrFail();
        $this->assertFalse($second->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.grading-periods.activate', $second))
            ->assertRedirect();

        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
    }

    public function test_instructor_sees_attendance_summary_and_can_save_grades_with_predicates(): void
    {
        $ctx = $this->seedGradingFixtures();

        $act1 = Activity::create([
            'extracurricular_id' => $ctx['ekskul']->id,
            'title' => 'Latihan 1',
            'activity_date' => '2026-10-01',
        ]);
        $act2 = Activity::create([
            'extracurricular_id' => $ctx['ekskul']->id,
            'title' => 'Latihan 2',
            'activity_date' => '2026-10-08',
        ]);

        Attendance::create(['activity_id' => $act1->id, 'student_id' => $ctx['studentA']->id, 'status' => 'hadir']);
        Attendance::create(['activity_id' => $act2->id, 'student_id' => $ctx['studentA']->id, 'status' => 'izin']);

        $this->actingAs($ctx['instructor'])
            ->get(route('instructor.grades.index'))
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('50% hadir')
            ->assertSee('Siti Lestari');

        // Simpan nilai Andi = 92 (A), sedangkan Siti dibiarkan kosong (belum dinilai)
        $this->actingAs($ctx['instructor'])
            ->post(route('instructor.grades.store'), [
                'grading_period_id' => $ctx['period']->id,
                'extracurricular_id' => $ctx['ekskul']->id,
                'grades' => [
                    $ctx['studentA']->id => ['score' => 92, 'note' => 'Sangat disiplin dan aktif bertanding'],
                    $ctx['studentB']->id => ['score' => '', 'note' => ''],
                ],
            ])
            ->assertRedirect();

        $gradeA = Grade::where('student_id', $ctx['studentA']->id)->firstOrFail();
        $this->assertSame(92, $gradeA->score);
        $this->assertSame('A', $gradeA->predicate());
        $this->assertSame('Sangat disiplin dan aktif bertanding', $gradeA->note);
        $this->assertSame($ctx['instructor']->id, $gradeA->graded_by);

        $this->assertDatabaseMissing('grades', [
            'student_id' => $ctx['studentB']->id,
            'extracurricular_id' => $ctx['ekskul']->id,
        ]);

        $this->assertSame('A', Grade::predicateFor(90));
        $this->assertSame('B', Grade::predicateFor(85));
        $this->assertSame('C', Grade::predicateFor(70));
        $this->assertSame('D', Grade::predicateFor(65));
        $this->assertSame('-', Grade::predicateFor(null));
    }

    public function test_instructor_cannot_access_or_grade_another_instructors_extracurricular(): void
    {
        $ctx = $this->seedGradingFixtures();

        $this->actingAs($ctx['instructor'])
            ->get(route('instructor.grades.index', ['extracurricular_id' => $ctx['otherEkskul']->id]))
            ->assertForbidden();

        $this->actingAs($ctx['instructor'])
            ->post(route('instructor.grades.store'), [
                'grading_period_id' => $ctx['period']->id,
                'extracurricular_id' => $ctx['otherEkskul']->id,
                'grades' => [],
            ])
            ->assertForbidden();
    }

    public function test_locking_blocks_instructor_edits_while_admin_can_still_override_and_unlock(): void
    {
        $ctx = $this->seedGradingFixtures();

        Grade::create([
            'grading_period_id' => $ctx['period']->id,
            'student_id' => $ctx['studentA']->id,
            'extracurricular_id' => $ctx['ekskul']->id,
            'score' => 84,
            'note' => 'Nilai awal pembina',
            'graded_by' => $ctx['instructor']->id,
        ]);

        // Admin mengunci nilai ekskul Basket
        $this->actingAs($ctx['admin'])
            ->post(route('admin.grades.lock'), [
                'grading_period_id' => $ctx['period']->id,
                'extracurricular_id' => $ctx['ekskul']->id,
            ])
            ->assertRedirect();

        $this->assertTrue(GradeLock::where('grading_period_id', $ctx['period']->id)
            ->where('extracurricular_id', $ctx['ekskul']->id)
            ->exists());

        // Pembina mencoba mengubah nilai saat terkunci -> ditolak, nilai tetap 84
        $this->actingAs($ctx['instructor'])
            ->post(route('instructor.grades.store'), [
                'grading_period_id' => $ctx['period']->id,
                'extracurricular_id' => $ctx['ekskul']->id,
                'grades' => [
                    $ctx['studentA']->id => ['score' => 99, 'note' => 'Coba ubah saat terkunci'],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertSame(84, Grade::where('student_id', $ctx['studentA']->id)->value('score'));

        // Admin tetap bisa mengubah nilai walaupun terkunci
        $this->actingAs($ctx['admin'])
            ->post(route('admin.grades.store'), [
                'grading_period_id' => $ctx['period']->id,
                'extracurricular_id' => $ctx['ekskul']->id,
                'grades' => [
                    $ctx['studentA']->id => ['score' => 91, 'note' => 'Koreksi akhir admin'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(91, Grade::where('student_id', $ctx['studentA']->id)->value('score'));

        // Admin membuka kunci kembali
        $this->actingAs($ctx['admin'])
            ->delete(route('admin.grades.unlock'), [
                'grading_period_id' => $ctx['period']->id,
                'extracurricular_id' => $ctx['ekskul']->id,
            ])
            ->assertRedirect();

        $this->assertFalse(GradeLock::where('grading_period_id', $ctx['period']->id)
            ->where('extracurricular_id', $ctx['ekskul']->id)
            ->exists());
    }

    public function test_students_cannot_access_grading_routes_and_admin_can_export_excel(): void
    {
        $ctx = $this->seedGradingFixtures();

        Grade::create([
            'grading_period_id' => $ctx['period']->id,
            'student_id' => $ctx['studentA']->id,
            'extracurricular_id' => $ctx['ekskul']->id,
            'score' => 88,
            'note' => 'Konsisten hadir',
            'graded_by' => $ctx['instructor']->id,
        ]);

        // Siswa tidak boleh mengakses halaman penilaian admin maupun pembina
        $this->actingAs($ctx['studentA']->user)
            ->get(route('admin.grades.index'))
            ->assertForbidden();

        $this->actingAs($ctx['studentA']->user)
            ->get(route('instructor.grades.index'))
            ->assertForbidden();

        // Verifikasi mapping GradesExport (termasuk siswa yang "Belum dinilai")
        $export = new GradesExport($ctx['period'], $ctx['ekskul']->id);
        $rows = $export->collection()->map(fn ($row) => $export->map($row))->all();

        $this->assertCount(2, $rows);
        $this->assertSame(88, $rows[0][7]);
        $this->assertSame('B', $rows[0][8]);
        $this->assertSame('Belum dinilai', $rows[1][7]);
        $this->assertSame('-', $rows[1][8]);

        // Endpoint download Excel admin berhasil dijalankan
        $this->actingAs($ctx['admin'])
            ->get(route('admin.grades.export', ['grading_period_id' => $ctx['period']->id]))
            ->assertOk();
    }
}
