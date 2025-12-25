@extends('layouts.apptruongkhoa')

@section('title', 'Lịch giảng dạy & coi thi (cá nhân)')

@section('content')
<div class="container" style="max-width: 1200px; margin-top: 20px;">
    <h1 style="font-size: 22px; font-weight: 600; margin-bottom: 10px;">
        📅 Lịch giảng dạy & coi thi (cá nhân)
    </h1>

    @if($message)
        <div class="alert alert-warning">
            {{ $message }}
        </div>
    @else
        {{-- Bộ lọc --}}
        <form method="GET" class="mb-3">
            <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
                <div>
                    <label style="font-size:13px;font-weight:600;display:block;margin-bottom:4px;">
                        Năm học
                    </label>
                    <select name="academic_year_id"
                            onchange="this.form.submit()"
                            style="min-width: 180px; padding: 6px 10px; border-radius:8px; border:1px solid #e5e7eb;">
                        <option value="">-- Tất cả --</option>
                        @foreach($academicYears as $year)
                            <option value="{{ $year->id }}" {{ (string)$selectedYearId === (string)$year->id ? 'selected' : '' }}>
                                {{ $year->year_code }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="font-size:13px;font-weight:600;display:block;margin-bottom:4px;">
                        Học kỳ
                    </label>
                    <select name="semester_id"
                            onchange="this.form.submit()"
                            style="min-width: 180px; padding: 6px 10px; border-radius:8px; border:1px solid #e5e7eb;">
                        <option value="">-- Tất cả --</option>
                        @foreach($semesters as $sem)
                            <option value="{{ $sem->id }}" {{ (string)$selectedSemesterId === (string)$sem->id ? 'selected' : '' }}>
                                {{ $sem->semester_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>

        {{-- Lịch giảng dạy --}}
        <h2 style="font-size:18px;font-weight:600;margin-top:10px;">📘 Lịch giảng dạy</h2>
        <div style="border:1px solid #e5e7eb;border-radius:10px;overflow-x:auto;margin-bottom:18px;">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                <tr>
                    <th>Ngày</th>
                    <th>Thời gian</th>
                    <th>Học phần</th>
                    <th>Lớp / Nhóm</th>
                    <th>Phòng</th>
                    <th>Ghi chú</th>
                </tr>
                </thead>
                <tbody>
                @forelse($myDuties as $duty)
                    <tr>
                        <td>{{ $duty->duty_date ? \Carbon\Carbon::parse($duty->duty_date)->format('d/m/Y') : '---' }}</td>
                        <td>
                            @if($duty->start_time && $duty->end_time)
                                {{ \Carbon\Carbon::parse($duty->start_time)->format('H:i') }}
                                - {{ \Carbon\Carbon::parse($duty->end_time)->format('H:i') }}
                            @else
                                ---
                            @endif
                        </td>
                        <td>{{ $duty->course->course_name ?? '---' }}</td>
                        <td>{{ $duty->class_group ?? '---' }}</td>
                        <td>{{ $duty->room->name ?? $duty->venue ?? '---' }}</td>
                        <td>{{ $duty->notes ?? '---' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">
                            Chưa có lịch giảng dạy.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- Lịch coi thi --}}
        <h2 style="font-size:18px;font-weight:600;">📝 Lịch coi thi</h2>
        <div style="border:1px solid #e5e7eb;border-radius:10px;overflow-x:auto;">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                <tr>
                    <th>Ngày thi</th>
                    <th>Thời gian</th>
                    <th>Ca thi / Môn</th>
                    <th>Phòng</th>
                    <th>Hình thức</th>
                    <th>Ghi chú</th>
                </tr>
                </thead>
                <tbody>
                @forelse($myProctorings as $pc)
                    <tr>
                        <td>{{ $pc->exam_start ? \Carbon\Carbon::parse($pc->exam_start)->format('d/m/Y') : '---' }}</td>
                        <td>
                            @if($pc->exam_start && $pc->exam_end)
                                {{ \Carbon\Carbon::parse($pc->exam_start)->format('H:i') }}
                                - {{ \Carbon\Carbon::parse($pc->exam_end)->format('H:i') }}
                            @else
                                ---
                            @endif
                        </td>
                        <td>{{ $pc->exam_name ?? $pc->course_name ?? '---' }}</td>
                        <td>{{ $pc->room->name ?? '---' }}</td>
                        <td>{{ $pc->exam_form ?? '---' }}</td>
                        <td>{{ $pc->notes ?? '---' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">
                            Chưa có lịch coi thi.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
