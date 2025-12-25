<?php
namespace App\Services;

use App\Models\Exam;
use App\Models\ExamProctoring;
use App\Models\Lecture;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExamAutoAssignService
{
    // Assign n proctors for one exam trying to balance workloads and avoid conflicts
    public function assignProctorsForExam(Exam $exam, int $needed = 2): array
    {
        // 1. gather candidate lectures in same university
        $candidates = Lecture::where('university_id', $exam->course->department->faculty->university_id ?? $exam->course->department->faculty->university_id)
            ->get();

        // 2. compute current proctor count (workload)
        $workload = [];
        foreach ($candidates as $c) {
            $workload[$c->id] = ExamProctoring::where('lecture_id',$c->id)->count();
        }

        // 3. filter out those busy at this exam time
        $free = $candidates->filter(function($lec) use($exam){
            return !ExamProctoring::where('lecture_id',$lec->id)
                ->whereHas('exam', function($q) use($exam){
                    $q->where('exam_start','<',$exam->exam_end)
                      ->where('exam_end','>',$exam->exam_start);
                })->exists();
        });

        // 4. sort free by workload asc, prioritize same department (if possible)
        $free = $free->sortBy(function($lec) use($workload, $exam){
            $sameDept = ($lec->department_id == $exam->course->department_id) ? 0 : 1;
            return $workload[$lec->id] + ($sameDept * 5); // small bias to same-department
        });

        $assigned = [];
        foreach ($free as $lec) {
            if (count($assigned) >= $needed) break;
            // create proctoring record
            $record = ExamProctoring::create([
                'exam_id'=>$exam->id,
                'lecture_id'=>$lec->id,
                'assignment_type'=>count($assigned)==0 ? 'giamthi1' : 'giamthi2',
                'proctor_order'=>count($assigned)+1,
                'status_id'=>1,
                'created_at'=>now(),
                'updated_at'=>now()
            ]);
            $assigned[] = ['lecture_id'=>$lec->id,'proctoring_id'=>$record->id];
        }

        return $assigned;
    }

    // Assign rooms for a list of exams (simple greedy)
    public function autoAssignRooms($exams, $rooms)
    {
        // sort exams by expected_students desc
        $exams = $exams->sortByDesc('expected_students');
        $assigned = [];
        foreach ($exams as $exam) {
            foreach ($rooms as $room) {
                $busy = Exam::where('room_id',$room->id)
                    ->where(function($q) use($exam){
                        $q->where('exam_start','<',$exam->exam_end)
                          ->where('exam_end','>',$exam->exam_start);
                    })->exists();
                if (!$busy && (!$exam->expected_students || $room->capacity >= $exam->expected_students)) {
                    $exam->room_id = $room->id;
                    $exam->save();
                    $assigned[] = ['exam_id'=>$exam->id,'room_id'=>$room->id];
                    break;
                }
            }
        }
        return $assigned;
    }
}
