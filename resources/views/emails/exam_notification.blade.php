<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #fff;
            color: #333;
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 30px;
        }

        h2 {
            color: #222;
            margin-bottom: 20px;
        }

        .highlight {
            color: #d93025;
            font-weight: bold;
        }

        .signature {
            margin-top: 30px;
            font-weight: bold;
        }

        .footer {
            margin-top: 40px;
            font-size: 13px;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        @php
            $lectureName = $extra['lecture_name'] ?? ($bodyLines[0] ?? '');
            $durationText = $extra['duration_text'] ?? '';
            $durationText = $durationText ?: (($examEnd && $examStart) ? $examStart->diffInMinutes($examEnd) . ' phút' : '');
        @endphp

        <p>Kính gửi: <strong>{{ $lectureName }}</strong>,</p>

        @if($type === 'cancel')
            <p>Phân công gác thi của bạn đã bị hủy với thông tin sau:</p>
        @else
            <p>Bạn đã được phân công làm giám thị cho ca thi:</p>
        @endif

        <ul>
            <li><strong>Môn thi:</strong> {{ $exam->course->course_name ?? $exam->exam_name ?? '' }}</li>
            <li><strong>Phòng thi:</strong> {{ $exam->room->name ?? 'Chưa xác định' }}</li>
            <li><strong>Thời gian:</strong>
                <span class="highlight">{{ optional($examStart)->format('d/m/Y H:i') }}</span>
                -
                <span class="highlight">{{ optional($examEnd)->format('d/m/Y H:i') }}</span>
            </li>
            @if(!empty($durationText))
                <li><strong>Thời lượng:</strong> {{ $durationText }}</li>
            @endif
        </ul>

        @if($type === 'cancel')
            <p>Vui lòng kiểm tra lại lịch gác thi của bạn.</p>
        @else
            <p>Vui lòng có mặt đúng giờ để thực hiện nhiệm vụ gác thi.</p>
        @endif

        <p class="signature">Trân trọng,<br>Ban Quản Lý Lịch Thi</p>

        <div class="footer">
            Đây là email tự động, vui lòng không phản hồi lại email này.
        </div>
    </div>
</body>
</html>
