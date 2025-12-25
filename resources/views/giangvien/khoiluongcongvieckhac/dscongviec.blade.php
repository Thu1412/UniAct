@extends('layouts.appGV')

@section('title', 'Danh sách khối lượng công việc khác')

@section('content')
<div class="container mt-3">
    <h2 class="mb-3">📋 Danh sách khối lượng công việc (theo năm học / học kỳ)</h2>

    <form method="GET" class="row g-3 mb-3">
        <div class="col-md-4">
            <label class="form-label">Năm học</label>
            <select name="academic_year_id" class="form-control" onchange="this.form.submit()">
                <option value="">-- Tất cả --</option>
                @foreach($academicYears as $y)
                    <option value="{{ $y->id }}" {{ $selectedYearId == $y->id ? 'selected' : '' }}>
                        {{ $y->year_code }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Học kỳ</label>
            <select name="semester_id" class="form-control" onchange="this.form.submit()">
                <option value="">-- Tất cả --</option>
                @foreach($semesters as $s)
                    <option value="{{ $s->id }}" {{ $selectedSemesterId == $s->id ? 'selected' : '' }}>
                        {{ $s->semester_name }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="card p-3 shadow-sm">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Năm học</th>
                    <th>Học kỳ</th>
                    <th>Giờ giảng dạy</th>
                    <th>Giờ coi thi</th>
                    <th>Giờ công việc khác</th>
                    <th>Định mức chuẩn</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>
            <tbody>
                @forelse($workloads as $w)
                    <tr>
                        <td>{{ $w->academicYear?->year_code }}</td>
                        <td>{{ $w->semester?->semester_name }}</td>
                        <td>{{ $w->teaching_hours }}</td>
                        <td>{{ $w->exam_proctoring_hours }}</td>
                        <td>{{ $w->other_duty_hours }}</td>
                        <td>{{ $w->standard_hours }}</td>
                        <td>{{ $w->notes }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">Chưa có dữ liệu khối lượng.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        
    </div>
</div>
@endsection
