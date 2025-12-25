<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamRequest extends FormRequest
{
    public function authorize() { return true; }

    public function rules()
    {
        return [
            'course_id' => 'required|exists:courses,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'required|exists:semesters,id',
            'exam_name' => 'required|string|max:250',
            'exam_type' => 'nullable|string|max:50',
            'exam_batch' => 'nullable|string|max:50',
            'exam_form' => 'nullable|string|max:100',
            'room_id' => 'required|exists:rooms,id',
            'expected_students' => 'nullable|integer|min:0',
            'exam_start' => 'required|date',
            'exam_end' => 'required|date|after:exam_start',
            'notes' => 'nullable|string|max:2000',
        ];
    }
}
