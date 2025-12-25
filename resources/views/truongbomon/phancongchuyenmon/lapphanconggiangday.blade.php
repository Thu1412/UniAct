@extends('layouts.appbomon')

@section('title', 'Lập phân công giảng dạy')

@section('content')
<style>
    .page-container {
        max-width: 1200px;
        margin: 20px auto;
        background: #ffffff;
        border-radius: 12px;
        padding: 20px 24px 32px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    }

    .page-title {
        font-size: 22px;
        font-weight: 600;
        margin-bottom: 16px;
        color: #111827;
    }

    .filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }

    .filter-group {
        flex: 1;
        min-width: 220px;
    }

    .filter-group label {
        display: block;
        font-size: 13px;
        margin-bottom: 4px;
        color: #4b5563;
        font-weight: 500;
    }

    .filter-group select {
        width: 100%;
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 14px;
    }

    .btn-primary {
        background: #2563eb;
        border-radius: 999px;
        border: none;
        color: #fff;
        padding: 8px 18px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
    }

    .btn-primary:hover {
        background: #1d4ed8;
    }

    .btn-save {
        margin-top: 18px;
        padding: 10px 22px;
        font-size: 15px;
        font-weight: 600;
    }

    table.assignment-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
        font-size: 13px;
    }

    table.assignment-table th,
    table.assignment-table td {
        border: 1px solid #e5e7eb;
        padding: 6px 8px;
        text-align: left;
        vertical-align: middle;
    }

    table.assignment-table th {
        background: #f3f4f6;
        font-weight: 600;
        white-space: nowrap;
    }

    table.assignment-table tbody tr:nth-child(even) {
        background: #f9fafb;
    }

    .text-center {
        text-align: center;
    }

    .badge-warning {
        display: inline-block;
        padding: 2px 8px;
        background: #f59e0b1a;
        color: #92400e;
        border-radius: 999px;
        font-size: 11px;
        border: 1px solid #fbbf24;
    }

    .badge-closed {
        display: inline-block;
        padding: 2px 8px;
        background: #fee2e2;
        color: #b91c1c;
        border-radius: 999px;
        font-size: 11px;
        border: 1px solid #fecaca;
    }

    .alert {
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 13px;
        margin-bottom: 12px;
    }

    .alert-success {
        background: #ecfdf5;
        border: 1px solid #6ee7b7;
        color: #166534;
    }

    .alert-warning {
        background: #fffbeb;
        border: 1px solid #fbbf24;
        color: #92400e;
    }

    .alert-danger {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }

    .text-muted {
        color: #6b7280;
        font-size: 13px;
    }
</style>

<div class="page-container">
    <h1 class="page-title">Lập phân công chuyên môn theo chương trình đào tạo</h1>

    {{-- Thông báo --}}
    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            Lỗi nhập liệu:
            <ul>
                @foreach ($errors->all() as $error)
                    <li>- {{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('warnings') && count(session('warnings')) > 0)
        <div class="alert alert-warning">
            @foreach (session('warnings') as $w)
                <div>- {{ $w }}</div>
            @endforeach
            <div class="text-muted mt-1">
                (* Hệ thống chỉ cảnh báo, vẫn cho phép lưu đúng như trao đổi với thầy.)
            </div>
        </div>
    @endif

    {{-- Form lọc CTĐT / Năm học / Học kỳ --}}
    <form method="GET" action="{{ route('truongbomon.phancongchuyenmon.index') }}">
        <div class="filter-row">
            <div class="filter-group">
                <label for="academic_year_id">Năm học</label>
                <select name="academic_year_id" id="academic_year_id">
                    <option value="">-- Chọn năm học --</option>
                    @foreach ($academicYears as $y)
                        <option value="{{ $y->id }}"
                            {{ $y->id == $selectedAcademicYearId ? 'selected' : '' }}>
                            {{ $y->year_code ?? ($y->start_date . ' - ' . $y->end_date) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-group">
                <label for="semester_id">Học kỳ</label>
                <select name="semester_id" id="semester_id">
                    <option value="">-- Chọn học kỳ --</option>
                    @foreach ($semesters as $s)
                        <option value="{{ $s->id }}"
                            {{ $s->id == $selectedSemesterId ? 'selected' : '' }}>
                            {{ $s->semester_name ?? ('HK ' . $s->id) }}
                        </option>
                    @endforeach
                </select>
                @if(!$selectedAcademicYearId)
                    <div class="text-muted" style="margin-top:4px;">
                        * Vui lòng chọn năm học trước để lọc học kỳ.
                    </div>
                @endif
            </div>

            <div class="filter-group">
                <label for="curriculum_id">Chương trình đào tạo (theo khóa)</label>
                <select name="curriculum_id" id="curriculum_id">
                    <option value="">-- Chọn CTĐT / Khóa --</option>
                    @foreach ($curricula as $c)
                        <option value="{{ $c->id }}"
                            {{ $c->id == $selectedCurriculumId ? 'selected' : '' }}>
                            {{ $c->program_name }}
                            @if (!empty($c->cohort_code))
                                (Khóa {{ $c->cohort_code }})
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="align-self: flex-end;">
                <button type="submit" class="btn-primary">
                    Lọc học phần
                </button>
            </div>
        </div>
    </form>

    {{-- Lọc trên view: trạng thái & tìm kiếm --}}
    @if ($selectedAcademicYearId && $selectedSemesterId && $selectedCurriculumId)
        @if ($coursesInProgram->count() > 0)
            <div class="filter-row" style="margin-top: 4px; margin-bottom: 4px;">
                <div class="filter-group" style="max-width: 260px;">
                    <label for="filter_status">Hiển thị học phần</label>
                    <select id="filter_status">
                        <option value="all">
                            Tất cả học phần ({{ $coursesInProgram->count() }})
                        </option>
                        <option value="open">
                            Chỉ học phần đang mở ({{ $openCount ?? 0 }})
                        </option>
                        <option value="closed">
                            Chỉ học phần đã khóa ({{ $closedCount ?? 0 }})
                        </option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="search_course">Tìm nhanh theo mã / tên học phần</label>
                    <input type="text" id="search_course"
                           placeholder="Nhập mã hoặc tên học phần..."
                           style="width: 100%; padding: 6px 10px; border-radius: 8px; border: 1px solid #d1d5db; font-size: 14px;">
                </div>
            </div>
        @endif
    @endif

    <hr>

    @if ($selectedAcademicYearId && $selectedSemesterId && $selectedCurriculumId)
        @if ($coursesInProgram->count() === 0)
            <p class="text-muted">
                Chưa có học phần nào được khai báo trong CTĐT cho năm học / học kỳ này.
                Thầy/cô vui lòng thêm học phần ở màn <strong>Chương trình đào tạo</strong> trước.
            </p>
        @else
            {{-- Form lưu phân công chuyên môn --}}
            <form method="POST" action="{{ route('truongbomon.phancongchuyenmon.store') }}">
                @csrf

                <input type="hidden" name="academic_year_id" value="{{ $selectedAcademicYearId }}">
                <input type="hidden" name="semester_id" value="{{ $selectedSemesterId }}">
                <input type="hidden" name="curriculum_id" value="{{ $selectedCurriculumId }}">

                <div class="text-muted" style="margin-bottom: 5px;">
                    * Số tiết được tính tự động từ số tín chỉ:
                    <strong>LT: 1 TC = 15 tiết</strong>,
                    <strong>TH: 1 TC = 30 tiết</strong>.
                    <br>
                    * Chỉ các học phần ở trạng thái <strong>mở</strong> mới cho phép phân công giảng viên.
                </div>

                <table class="assignment-table">
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Mã HP</th>
                            <th>Tên học phần</th>
                            <th class="text-center">TC LT</th>
                            <th class="text-center">TC TH</th>
                            <th class="text-center">Tiết LT</th>
                            <th class="text-center">Tiết TH</th>
                            <th class="text-center">Tổng tiết</th>
                            <th>Trạng thái</th>
                            <th>Giảng viên phụ trách</th>
                            <th>Phân công hiện tại</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($coursesInProgram as $index => $row)
                            @php
                                // $row = CourseSemester, course thật ở quan hệ course
                                $course = $row->course;
                                $ltCredits = $course->theory_credits  ?? 0;
                                $thCredits = $course->practice_credits ?? 0;
                                $ltHours   = $ltCredits * 15;
                                $thHours   = $thCredits * 30;
                                $totalHours = $ltHours + $thHours;

                                $currentAssign = $existingAssign[$row->id] ?? null;

                                // Ưu tiên status_id: ví dụ 13 = mở, 14 = khóa (anh chỉnh theo hệ thống thật)
                                if (!is_null($row->status_id)) {
                                    $isOpen = in_array($row->status_id, [13]);
                                } else {
                                    $isOpen = ($row->status === 'open' || $row->status === null);
                                }

                                // text để search (mã + tên học phần, lower-case)
                                $courseSearchText = strtolower(
                                    ($course->course_code ?? '') . ' ' . ($course->course_name ?? '')
                                );
                            @endphp
                            <tr data-status="{{ $isOpen ? 'open' : 'closed' }}"
                                data-course-text="{{ $courseSearchText }}">
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>{{ $course->course_code ?? $course->id }}</td>
                                <td>{{ $course->course_name ?? '---' }}</td>

                                <td class="text-center">{{ $ltCredits }}</td>
                                <td class="text-center">{{ $thCredits }}</td>
                                <td class="text-center">{{ $ltHours }}</td>
                                <td class="text-center">{{ $thHours }}</td>
                                <td class="text-center">{{ $totalHours }}</td>

                                <td>
                                    @if ($isOpen)
                                        <span class="badge-warning">Đang mở</span>
                                    @else
                                        <span class="badge-closed">Đã khóa</span>
                                    @endif
                                </td>

                                {{-- Input ẩn: lưu course_semester_id --}}
                                <input type="hidden"
                                       name="assignments[{{ $index }}][course_semester_id]"
                                       value="{{ $row->id }}">

                                <td>
                                    <select name="assignments[{{ $index }}][lecture_id]"
                                            style="width: 100%; padding: 4px 6px; border-radius: 6px; border: 1px solid #d1d5db;"
                                            {{ $isOpen ? '' : 'disabled' }}>
                                        <option value="">-- Chọn giảng viên --</option>
                                        @foreach ($lectures as $lec)
                                            <option value="{{ $lec->id }}"
                                                @if ($currentAssign && $currentAssign->lecture_id == $lec->id)
                                                    selected
                                                @endif
                                            >
                                                {{ $lec->full_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @unless($isOpen)
                                        <div class="text-muted" style="margin-top: 3px; font-size: 12px;">
                                            Học phần đã khóa, không thể chỉnh phân công.
                                        </div>
                                    @endunless
                                </td>

                                <td>
                                    @if ($currentAssign && $currentAssign->lecture)
                                        <span>{{ $currentAssign->lecture->full_name }}</span>
                                        <br>
                                        <span class="badge-warning">
                                            Đã phân {{ $currentAssign->total_periods }} tiết
                                        </span>
                                    @else
                                        <span class="text-muted">Chưa phân công</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <button type="submit" class="btn-primary btn-save">
                    Lưu phân công chuyên môn
                </button>
            </form>
        @endif
    @else
        <p class="text-muted">
            Vui lòng chọn đủ <strong>Năm học, Học kỳ, Chương trình đào tạo</strong> rồi nhấn nút
            <strong>"Lọc học phần"</strong> để lập phân công chuyên môn.
        </p>
    @endif
</div>

{{-- Auto submit khi đổi năm học + lọc trên view --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const yearSelect   = document.getElementById('academic_year_id');
        const filterStatus = document.getElementById('filter_status');
        const searchInput  = document.getElementById('search_course');
        const tableBody    = document.querySelector('table.assignment-table tbody');

        // Auto submit khi đổi năm học để reload học kỳ
        if (yearSelect) {
            yearSelect.addEventListener('change', function () {
                // Xóa học kỳ & CTĐT đã chọn trước đó để tránh lệch
                const semSelect = document.getElementById('semester_id');
                const curSelect = document.getElementById('curriculum_id');
                if (semSelect) semSelect.selectedIndex = 0;
                if (curSelect) curSelect.selectedIndex = 0;

                this.form.submit();
            });
        }

        if (!tableBody) {
            return;
        }

        function applyFilter() {
            const statusValue = filterStatus ? filterStatus.value : 'all';
            const keyword     = searchInput ? searchInput.value.trim().toLowerCase() : '';

            const rows = tableBody.querySelectorAll('tr');

            rows.forEach(function (row) {
                const rowStatus = row.getAttribute('data-status');       // open / closed
                const courseTxt = row.getAttribute('data-course-text') || '';

                let visible = true;

                // Lọc theo trạng thái
                if (statusValue === 'open' && rowStatus !== 'open') {
                    visible = false;
                } else if (statusValue === 'closed' && rowStatus !== 'closed') {
                    visible = false;
                }

                // Lọc theo từ khóa
                if (keyword && !courseTxt.includes(keyword)) {
                    visible = false;
                }

                row.style.display = visible ? '' : 'none';
            });
        }

        if (filterStatus) {
            filterStatus.addEventListener('change', applyFilter);
        }

        if (searchInput) {
            searchInput.addEventListener('keyup', function () {
                applyFilter();
            });
        }
    });
</script>
@endsection
