<?php

namespace App\Exports;

use App\Models\ExtracurricularStudent;
use App\Models\Grade;
use App\Models\GradingPeriod;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class GradesExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    private int $rowNumber = 0;

    /** @var Collection<string, Grade> */
    private Collection $gradesByKey;

    public function __construct(
        protected GradingPeriod $period,
        protected ?int $extracurricularId = null,
    ) {
        $this->gradesByKey = Grade::query()
            ->with('grader')
            ->where('grading_period_id', $period->id)
            ->when($extracurricularId, fn ($query) => $query->where('extracurricular_id', $extracurricularId))
            ->get()
            ->keyBy(fn (Grade $grade): string => $grade->student_id.'-'.$grade->extracurricular_id);
    }

    /**
     * Seluruh siswa aktif (accepted) beserta nilainya pada periode terpilih.
     */
    public function collection(): Collection
    {
        return ExtracurricularStudent::query()
            ->with(['student', 'extracurricular'])
            ->where('registration_status', 'accepted')
            ->when($this->extracurricularId, fn ($query) => $query->where('extracurricular_id', $this->extracurricularId))
            ->get()
            ->sortBy(fn (ExtracurricularStudent $row): string => ($row->extracurricular?->name ?? '').'|'.($row->student?->full_name ?? ''))
            ->values();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'No',
            'NIS',
            'Nama Lengkap',
            'Kelas',
            'Ekstrakurikuler',
            'Semester',
            'Tahun Ajaran',
            'Nilai',
            'Predikat',
            'Catatan',
            'Dinilai Oleh',
        ];
    }

    /**
     * @param  ExtracurricularStudent  $row
     * @return list<int|string>
     */
    public function map($row): array
    {
        $this->rowNumber++;
        $grade = $this->gradesByKey->get($row->student_id.'-'.$row->extracurricular_id);

        return [
            $this->rowNumber,
            $row->student?->nis ?? '-',
            $row->student?->full_name ?? '-',
            $row->student?->grade_class ?? '-',
            $row->extracurricular?->name ?? '-',
            $this->period->semester,
            $this->period->academic_year,
            $grade?->score ?? 'Belum dinilai',
            $grade && $grade->score !== null ? $grade->predicate() : '-',
            $grade?->note ?? '-',
            $grade?->grader?->name ?? '-',
        ];
    }
}
