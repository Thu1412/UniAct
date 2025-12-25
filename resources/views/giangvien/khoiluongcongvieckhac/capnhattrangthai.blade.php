@extends('layouts.appGV')

@section('title', 'Khai báo khối lượng công việc khác')

@section('content')
<div class="container mt-3">
    <h2 class="mb-3">🛠 Khai báo / cập nhật khối lượng công việc khác</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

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
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th>Năm học</th>
                    <th>Học kỳ</th>
                    <th>Giờ công việc khác</th>
                    <th>Ghi chú</th>
                    <th>Cập nhật</th>
                </tr>
            </thead>
            <tbody>
                @forelse($workloads as $w)
                    <tr>
                        <td>{{ $w->academicYear?->year_code }}</td>
                        <td>{{ $w->semester?->semester_name }}</td>
                        <td>
                            <form method="POST" action="{{ route('giangvien.khoiluongcongvieckhac.capnhattrangthai') }}">
                                @csrf
                                <input type="hidden" name="workload_id" value="{{ $w->id }}">
                                <input type="number" step="0.25" min="0"
                                       name="other_duty_hours"
                                       class="form-control"
                                       value="{{ old('other_duty_hours', $w->other_duty_hours) }}">
                        </td>
                        <td>
                                <input type="text"
                                       name="notes"
                                       class="form-control"
                                       value="{{ old('notes', $w->notes) }}">
                        </td>
                        <td>
                                <button type="submit" class="btn btn-primary btn-sm">
                                    Lưu
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted">Chưa có bản ghi workload nào cho giảng viên.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    </div>
</div>
@endsection
