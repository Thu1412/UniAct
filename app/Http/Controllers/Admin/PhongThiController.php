<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Room;
use App\Models\Exam;
use Carbon\Carbon;
use App\Models\Lecture;
class PhongThiController extends Controller
{
    
    public function index()
    {
        $user = Auth::user();

        $rooms = Room::where('university_id', $user->university_id)
                     ->where('category', 'thi')
                     ->orderBy('created_at','asc')
                     ->get();

        $availableRoomsForSelect = Room::where('university_id', $user->university_id)
            ->where(function($q){
                $q->whereNull('category')
                  ->orWhere('category','');
            })
            ->get();

        return view('admin.phongthi.index', compact('rooms','availableRoomsForSelect'));
    }
    public function autoAssign(Request $request)
{
    $user = Auth::user();

    $data = $request->validate([
        'room_count'  => 'required|integer|min:1',
        'assign_date' => 'required|date',
    ]);

    $roomCount  = (int) $data['room_count'];
    $assignDate = Carbon::parse($data['assign_date'])->startOfDay();

    // ✅ CHỈ LẤY PHÒNG TRỐNG: category null hoặc ''
    // ✅ KHÔNG take sớm, vì phải duyệt để né phòng bị conflict
    $rooms = Room::where('university_id', $user->university_id)
        ->where('is_locked', 0)
        ->where(function ($q) {
            $q->whereNull('category')->orWhere('category', '');
        })
        ->orderBy('created_at', 'asc')
        ->get();

    if ($rooms->isEmpty()) {
        return response()->json([
            'success' => false,
            'message' => 'Không còn phòng trống (chưa gán phòng học/thi) để xếp lịch.'
        ]);
    }

    $examShifts = [
        ['07:30', '09:30'],
        ['09:45', '11:45'],
        ['13:00', '15:00'],
        ['15:15', '17:15'],
    ];

    $scheduled  = [];
    $shiftIndex = 0;

    DB::beginTransaction();
    try {
        foreach ($rooms as $room) {
            if (count($scheduled) >= $roomCount) break; // ✅ xếp đủ số lượng cần

            $shift = $examShifts[$shiftIndex % count($examShifts)];

            $start = Carbon::parse($assignDate->format('Y-m-d') . ' ' . $shift[0]);
            $end   = Carbon::parse($assignDate->format('Y-m-d') . ' ' . $shift[1]);

            $conflict = Exam::where('room_id', $room->id)
                ->where(function ($q) use ($start, $end) {
                    $q->whereBetween('exam_start', [$start, $end])
                      ->orWhereBetween('exam_end', [$start, $end])
                      ->orWhere(function ($q2) use ($start, $end) {
                          $q2->where('exam_start', '<=', $start)
                             ->where('exam_end', '>=', $end);
                      });
                })
                ->exists();

            if ($conflict) {
                $shiftIndex++;
                continue;
            }

            $exam = Exam::create([
                'exam_name' => "Thi tự động - {$room->name}",
                'exam_type' => 'Thi tự động',
                'exam_start'=> $start,
                'exam_end'  => $end,
                'room_id'   => $room->id,
                'status_id' => 1,
                'expected_students' => $room->capacity ?? null,
            ]);

            // ✅ gán phòng thi
            $room->update(['category' => 'thi']);

            $scheduled[] = $exam->id;
            $shiftIndex++;
        }

        DB::commit();

        if (empty($scheduled)) {
            return response()->json([
                'success' => false,
                'message' => 'Không có phòng trống phù hợp vào ngày đã chọn (do trùng lịch).'
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã xếp tự động ' . count($scheduled) . ' phòng cho ngày ' . $assignDate->format('d-m-Y'),
            'scheduled_ids' => $scheduled
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()], 500);
    }
}

public function autoCreateAndAssign()
{
    $user = Auth::user();
    $today = Carbon::today();

    // Lấy tất cả phòng thuộc trường và chưa bị khóa
    $rooms = Room::where('university_id', $user->university_id)
                 ->where('is_locked', 0)
                 ->orderBy('created_at')
                 ->get();

    if ($rooms->isEmpty()) {
        return response()->json(['success' => false, 'message' => 'Không có phòng trống nào để xếp lịch.']);
    }

    // Các ca thi mẫu (giữ định dạng HH:mm)
    $examShifts = [
        ['07:30', '09:30'],
        ['09:45', '11:45'],
        ['13:00', '15:00'],
        ['15:15', '17:15'],
    ];

    $scheduled = [];
    $shiftIndex = 0;

    DB::beginTransaction();
    try {
        foreach ($rooms as $room) {
            $shift = $examShifts[$shiftIndex % count($examShifts)];

            $start = Carbon::createFromFormat('d-m-Y H:i', $today->format('d-m-Y') . ' ' . $shift[0]);
            $end   = Carbon::createFromFormat('d-m-Y H:i', $today->format('d-m-Y') . ' ' . $shift[1]);

            // Kiểm tra phòng có trùng giờ không
            $conflict = Exam::where('room_id', $room->id)
                ->where(function($q) use ($start, $end){
                    $q->whereBetween('exam_start', [$start, $end])
                      ->orWhereBetween('exam_end', [$start, $end])
                      ->orWhere(function($q2) use ($start, $end){
                          $q2->where('exam_start', '<=', $start)
                             ->where('exam_end', '>=', $end);
                      });
                })
                ->exists();

            if ($conflict) {
                $shiftIndex++;
                continue;
            }

            // Tạo kỳ thi mới
            $exam = Exam::create([
                'exam_name' => "Thi tự động - {$room->name}",
                'exam_type' => 'Thi tự động',
                'exam_start' => $start,
                'exam_end' => $end,
                'room_id' => $room->id,
                'expected_students' => $room->capacity,
                'status_id' => 1, // trạng thái mặc định, chỉnh theo bảng StatusCode
            ]);

            // Đánh dấu phòng là phòng thi
            $room->category = 'thi';
            $room->save();

            $scheduled[] = $exam->id;
            $shiftIndex++;
        }

        DB::commit();

        if (empty($scheduled)) {
            return response()->json(['success' => false, 'message' => 'Không có phòng trống phù hợp hôm nay.']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo và xếp tự động ' . count($scheduled) . ' kỳ thi/phòng',
            'scheduled_ids' => $scheduled
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['success' => false, 'message' => 'Lỗi khi xếp phòng: ' . $e->getMessage()]);
    }
}

    public function store(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'room_id'=>'required|exists:rooms,id',
            'exam_start'=>'required|date',
            'exam_end'=>'required|date|after:exam_start',
            'exam_name'=>'nullable|string|max:250',
            'exam_type'=>'nullable|string|max:50',
        ]);

        // Bắt đầu transaction
        DB::beginTransaction();
        try {
            // Check trùng giờ phòng
            $conflict = Exam::where('room_id', $request->room_id)
                ->where(function($q) use ($request) {
                    $q->whereBetween('exam_start', [$request->exam_start, $request->exam_end])
                      ->orWhereBetween('exam_end', [$request->exam_start, $request->exam_end])
                      ->orWhere(function($q2) use ($request){
                          $q2->where('exam_start', '<=', $request->exam_start)
                             ->where('exam_end', '>=', $request->exam_end);
                      });
                })
                ->exists();

            if($conflict){
                return response()->json([
                    'success'=>false,
                    'errors'=>['room_id'=>['Phòng này đã có lịch thi trùng giờ']]
                ]);
            }

            // Cập nhật category phòng khi exam được tạo thành công
            $room = Room::findOrFail($request->room_id);

            $exam = Exam::updateOrCreate(
                ['id'=>$request->id],
                [
                    'room_id'=>$request->room_id,
                    'exam_start'=>$request->exam_start,
                    'exam_end'=>$request->exam_end,
                    'exam_name'=>$request->exam_name ?? 'Thi',
                    'exam_type'=>$request->exam_type ?? 'Thi',
                ]
            );

            $room->category = 'thi';
            $room->save();

            DB::commit();

            return response()->json([
                'success'=>true,
                'room'=>[
                    'id'=>$room->id,
                    'name'=>$room->name,
                    'type'=>$room->type,
                    'capacity'=>$room->capacity,
                    'location'=>$room->location,
                    'status_id'=>$room->status_id,
                    'updated_at'=>$room->updated_at->format('d-m-Y'),
                    'created_at'=>$room->created_at->format('d-m-Y'),
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success'=>false,
                'errors'=>['exception'=>[$e->getMessage()]]
            ]);
        }
    }

    public function destroy($id)
{
    try {
        DB::transaction(function() use ($id) {
            $room = Room::findOrFail($id);
            $room->update(['category' => null]);
            Exam::where('room_id', $id)->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Đã bỏ gán phòng thi thành công!'
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Lỗi khi bỏ gán phòng thi: ' . $e->getMessage()
        ]);
    }
}


    public function destroyMultiple(Request $request)
{
    $ids = $request->input('ids') ?? $request->json('ids', []);

    if (empty($ids)) {
        return response()->json([
            'success' => false,
            'message' => 'Không nhận được danh sách phòng thi cần bỏ gán.'
        ]);
    }

    try {
        DB::transaction(function() use ($ids) {
            // Bỏ gán category 'thi'
            Room::whereIn('id', $ids)->update(['category' => '']);

            // Xóa các exam gắn với phòng thi đó
            Exam::whereIn('room_id', $ids)->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Đã bỏ gán các phòng thi thành công!'
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Lỗi khi bỏ gán phòng thi: ' . $e->getMessage()
        ]);
    }
}



    public function show($id)
{
    $exam = Exam::where('room_id', $id)->latest()->first();
    $room = Room::find($id);

    if (!$room) {
        return response()->json(['success' => false, 'message' => 'Không tìm thấy phòng']);
    }

    return response()->json([
        'success' => true,
        'room' => [
            'id' => $room->id,
            'name' => $room->name,
            'type' => $room->type,
            'capacity' => $room->capacity,
            'location' => $room->location,
            'status_id' => $room->status_id,
            'exam_start' => optional($exam)->exam_start,
            'exam_end' => optional($exam)->exam_end,
        ]
    ]);
}

}
