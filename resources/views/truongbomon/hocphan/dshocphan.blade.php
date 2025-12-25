@extends('layouts.appbomon')

@section('title', 'Học phần theo CTĐT')

@section('content')
<style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f9fafb;
        margin: 0;
    }
    .dark-mode { background: #1f2937; color: #f3f4f6; }

    .container {
        max-width: 1200px;
        margin: 20px auto;
        background: #fff;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    .dark-mode .container {
        background: #2c2c3e;
        color: #f1f1f1;
        box-shadow: 0 6px 18px rgba(0,0,0,0.35);
    }

    h1 { font-size: 22px; font-weight: 600; margin-bottom: 16px; color: #333; }
    .dark-mode h1 { color: #f3f4f6; }

    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: center;
        margin-bottom: 16px;
        justify-content: space-between;
    }

    .filter-group {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }

    .filter-group label {
        font-size: 14px;
        font-weight: 500;
    }

    .filter-group select,
    .filter-group input[type="text"] {
        padding: 6px 10px;
        border-radius: 6px;
        border: 1px solid #d1d5db;
        font-size: 14px;
        min-width: 160px;
    }

    .dark-mode .filter-group select,
    .dark-mode .filter-group input[type="text"] {
        background: #374151;
        color: #f3f4f6;
        border-color: #6b7280;
    }

    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        transition: 0.2s;
    }

    .btn-secondary { background:#f3f4f6; color:#111827; }
    .btn-secondary:hover { background: #e5e7eb; }

    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    table th, table td {
        padding: 12px 10px;
        border-bottom: 1px solid #e5e7eb;
        text-align:center;
        font-size:14px;
    }
    table th { background: #f1f5f9; font-weight:600; }
    .dark-mode table th { background: #374151; color: #f3f4f6; }
    .dark-mode table td { border-bottom:1px solid #374151; color:#f3f4f6; }

    tbody tr:hover { background-color: #f3f4f6; }
    .dark-mode tbody tr:hover { background:#2b3443; }

    /* Dòng header Học kỳ */
    .semester-row { background: #e5e7eb; }
    .semester-row td {
        font-weight: 600;
        text-align: left;
    }
    .semester-header-main {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .semester-header-main .left { font-size: 14px; }
    .semester-header-main .right { font-size: 13px; color: #4b5563; }
    .semester-header-main .badge {
        padding: 3px 8px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        margin-left: 4px;
    }
    .badge-count  { background:#eff6ff; color:#1d4ed8; }
    .badge-credit { background:#ecfdf3; color:#15803d; }

    .semester-badge {
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        display: inline-block;
        text-transform: capitalize;
    }
    .semester-1 { background: #dcfce7; color: #16a34a; }
    .semester-2 { background: #fef9c3; color: #ca3c04ff; }
    .semester-3 { background: #dbeafe; color: #2563eb; }
</style>

<div class="container">
    <h1>Danh sách học phần theo Chương trình đào tạo (thuộc Bộ môn của bạn)</h1>

    {{-- Thanh filter --}}
    <form method="GET" action="{{ route('truongbomon.quanlyhocphan.dshocphan') }}" class="filter-bar">
        {{-- Khóa D19, D20, ... K25 --}}
        <div class="filter-group">
            <label for="cohort">Khóa:</label>
            <select name="cohort" id="cohort" onchange="this.form.submit()">
                <option value="">-- Tất cả Khóa --</option>
                @foreach($cohorts as $cohort)
                    <option value="{{ $cohort }}"
                        {{ ($selectedCohort ?? '') == $cohort ? 'selected' : '' }}>
                        {{ $cohort }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- CTĐT chỉ trong Bộ môn của trưởng bộ môn --}}
        <div class="filter-group">
            <label for="program_id">CTĐT:</label>
            <select name="program_id" id="program_id" onchange="this.form.submit()">
                <option value="">-- Tất cả CTĐT --</option>
                @foreach($programs as $p)
                    <option value="{{ $p->id }}"
                        data-cohort="{{ $p->cohort_code }}"
                        {{ ($selectedProgramId ?? '') == $p->id ? 'selected' : '' }}>
                        {{ $p->program_name }}
                        @if($p->cohort_code)
                            ({{ $p->cohort_code }})
                        @endif
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Tìm kiếm học phần --}}
        <div class="filter-group">
            <input type="text"
                   name="q"
                   placeholder="Tìm mã / tên học phần..."
                   value="{{ $search ?? '' }}">
            <button type="submit" class="btn btn-secondary">Tìm kiếm</button>
        </div>
    </form>

    @php
        // Gom nhóm theo Học kỳ + Năm học để hiển thị đẹp
        $groupedCourses = $courses->getCollection()->groupBy(function($c) {
            $cs = $c->courseSemesters->first();
            if (!$cs || !$cs->semester) {
                return 'Khác||';
            }
            $semName  = $cs->semester->semester_name;
            $yearCode = $cs->semester->academicYear->year_code ?? '';
            return $semName.'||'.$yearCode;
        });
    @endphp

    <table>
        <thead>
            <tr>
                <th>Mã HP</th>
                <th>Tên HP</th>
                <th>Nhóm HP</th>
                <th>Tín chỉ</th>
                <th>Lý thuyết</th>
                <th>Thực hành</th>
                <th>CTĐT</th>
                <th>Khóa</th>
                <th>Học kỳ</th>
                <th>Năm học</th>
                <th>Ngày tạo</th>
                <th>Ngày cập nhật</th>
            </tr>
        </thead>
        <tbody>
        @forelse($groupedCourses as $key => $items)
            @php
                [$semName, $yearCode] = explode('||', $key);
                $totalCredits = $items->sum('credit');
                $totalCourses = $items->count();
            @endphp

            {{-- Header của từng Học kỳ --}}
            <tr class="semester-row">
                <td colspan="12">
                    <div class="semester-header-main">
                        <div class="left">
                            {{ $semName ?: 'Khác' }}
                            @if($yearCode)
                                - Năm học {{ $yearCode }}
                            @endif
                        </div>
                        <div class="right">
                            <span class="badge badge-count">{{ $totalCourses }} học phần</span>
                            <span class="badge badge-credit">{{ $totalCredits }} tín chỉ</span>
                        </div>
                    </div>
                </td>
            </tr>

            {{-- Các học phần thuộc Học kỳ đó --}}
            @foreach($items as $c)
                @php $cs = $c->courseSemesters->first(); @endphp
                <tr>
                    <td>{{ $c->course_code }}</td>
                    <td style="text-align:left;">{{ $c->course_name }}</td>
                    <td>{{ $c->course_group ?? '-' }}</td>
                    <td>{{ $c->credit }}</td>
                    <td>{{ $c->theory_credits }}</td>
                    <td>{{ $c->practice_credits }}</td>
                    <td>{{ $c->educationProgram?->program_name ?? '-' }}</td>
                    <td>{{ $c->educationProgram?->cohort_code ?? '-' }}</td>
                    <td>
                        @if($cs && $cs->semester)
                            @php
                                $semesterName = strtolower($cs->semester->semester_name);
                                $cls = '';
                                if(in_array($semesterName, ['học kỳ 1','học kỳ i']))      $cls = 'semester-1';
                                elseif(in_array($semesterName, ['học kỳ 2','học kỳ ii'])) $cls = 'semester-2';
                                elseif(in_array($semesterName, ['học kỳ 3','học kỳ iii']))$cls = 'semester-3';
                            @endphp
                            <span class="semester-badge {{ $cls }}">{{ $cs->semester->semester_name }}</span>
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $cs?->semester?->academicYear?->year_code ?? '-' }}</td>
                    <td>{{ $c->created_at?->format('d-m-Y') }}</td>
                    <td>{{ $c->updated_at?->format('d-m-Y') }}</td>
                </tr>
            @endforeach
        @empty
            <tr>
                <td colspan="12">Chưa có học phần nào thuộc bộ môn của bạn.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="mt-3 d-flex justify-content-end">
        {{ $courses->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
</div>

<script>
    // JS nhỏ: khi chọn Khóa, ẩn CTĐT không thuộc Khóa đó (cho trực quan)
    const cohortSelect  = document.getElementById('cohort');
    const programSelect = document.getElementById('program_id');

    function handleCohortChange() {
        const selectedCohort = cohortSelect.value;

        [...programSelect.options].forEach((opt, idx) => {
            if (idx === 0) { // "-- Tất cả CTĐT --"
                opt.hidden = false;
                return;
            }
            const optCohort = opt.dataset.cohort || '';
            if (!selectedCohort) {
                opt.hidden = false;
            } else {
                opt.hidden = (optCohort !== selectedCohort);
            }
        });

        // Nếu CTĐT đang chọn không thuộc Khóa đã chọn thì reset
        const currentSelected = programSelect.value;
        if (currentSelected) {
            const currentOpt = programSelect.querySelector(`option[value="${currentSelected}"]`);
            if (currentOpt && currentOpt.hidden) {
                programSelect.value = '';
            }
        }
    }

    if (cohortSelect && programSelect) {
        cohortSelect.addEventListener('change', handleCohortChange);
        // chạy 1 lần lúc load để sync UI với giá trị đang chọn
        handleCohortChange();
    }
</script>
@endsection
