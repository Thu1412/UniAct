<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

use App\Models\Lecture;
use App\Models\Room;

class PhongHocController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $rooms = Room::where('university_id', $user->university_id)
            ->orderBy('created_at', 'asc')
            ->paginate(10);

        return view('admin.phonghoc.index', compact('rooms'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'name'      => 'required|string|max:255',
            'type'      => 'required|string|max:255',
            'capacity'  => 'required|integer|min:1',
            'location'  => 'required|string|max:255',
            'status_id' => 'required|in:0,1',
            // category optional: 'hoc' hoặc '' hoặc null
            'category'  => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $name = strtoupper(trim($request->name));

        // Check trùng tên theo trường
        $exists = Room::where('university_id', $user->university_id)
            ->where('name', $name)
            ->when($request->id, fn($q) => $q->where('id', '!=', $request->id))
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'errors'  => ['name' => ['Tên phòng đã tồn tại']]
            ], 422);
        }

        // ✅ Category:
        // - Nếu JS màn "phòng giảng dạy" gửi 'hoc' => gán hoc
        // - Nếu không gửi => mặc định '' (phòng thường)
        $category = $request->has('category')
            ? ($request->input('category') ?: null)
            : '';

        $room = Room::updateOrCreate(
            ['id' => $request->id],
            [
                'name'          => $name,
                'type'          => $request->type,
                'category'      => $category,         // '' | null | 'hoc'
                'capacity'      => (int)$request->capacity,
                'location'      => $request->location,
                'status_id'     => (int)$request->status_id,
                'university_id' => $user->university_id,
            ]
        );

        return response()->json([
            'success' => true,
            'room'    => [
                'id'        => $room->id,
                'name'      => $room->name,
                'type'      => $room->type,
                'category'  => $room->category,
                'capacity'  => $room->capacity,
                'location'  => $room->location,
                'status_id' => $room->status_id,
                'created_at'=> optional($room->created_at)->format('d-m-Y'),
                'updated_at'=> optional($room->updated_at)->format('d-m-Y')
            ]
        ]);
    }

    public function destroy($id)
    {
        $user = Auth::user();

        // ✅ chỉ xoá phòng thuộc trường user
        Room::where('university_id', $user->university_id)
            ->where('id', $id)
            ->delete();

        return response()->json(['success' => true]);
    }

    /**
     * ✅ XÓA VĨNH VIỄN NHIỀU PHÒNG GIẢNG DẠY (category = hoc)
     * (Nếu anh muốn xóa phòng thường luôn, bỏ where('category','hoc'))
     */
    public function destroyMultiple(Request $request)
    {
        $user = Auth::user();

        // Nhận ids từ JSON hoặc form-data
        $ids = $request->input('ids');
        if (!$ids) $ids = $request->json('ids', []);

        // Chuẩn hoá ids
        if (is_string($ids)) $ids = array_filter(array_map('trim', explode(',', $ids)));
        if (!is_array($ids)) $ids = [];
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $ids = array_values(array_filter($ids, fn($x) => $x > 0));

        if (empty($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Chưa chọn phòng để xoá.'
            ], 422);
        }

        // Chỉ lấy phòng đúng trường + đúng category hoc
        $rooms = Room::where('university_id', $user->university_id)
            ->where('category', 'hoc')
            ->whereIn('id', $ids)
            ->get(['id', 'name']);

        if ($rooms->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy phòng giảng dạy hợp lệ để xoá.'
            ], 404);
        }

        $validIds = $rooms->pluck('id')->all();

        try {
            DB::transaction(function () use ($validIds, $user) {
                // tránh lỗi FK
                Lecture::whereIn('room_id', $validIds)->delete();

                Room::where('university_id', $user->university_id)
                    ->where('category', 'hoc')
                    ->whereIn('id', $validIds)
                    ->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Đã xoá ' . count($validIds) . ' phòng giảng dạy.'
            ]);

        } catch (\Throwable $e) {
            Log::error('destroyMultiple rooms failed', [
                'user_id'        => $user->id ?? null,
                'university_id'  => $user->university_id ?? null,
                'ids'            => $ids,
                'validIds'       => $validIds,
                'error'          => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Không thể xoá phòng (có thể do đang được sử dụng ở bảng khác).',
                'debug'   => $e->getMessage(),
            ], 500);
        }
    }

    // =========================
    // 🔹 PHÒNG GIẢNG DẠY
    // =========================
    public function phonggiangday()
    {
        $user = Auth::user();

        $lectureRooms = Room::where('university_id', $user->university_id)
            ->where('category', 'hoc')
            ->orderBy('created_at', 'asc')
            ->get();

        $availableRooms = Room::where('university_id', $user->university_id)
            ->where(function ($q) {
                $q->whereNull('category')
                  ->orWhere('category', '');
            })
            ->orderBy('created_at', 'asc')
            ->get();

        return view('admin.phonghoc.phonggiangday', compact('lectureRooms', 'availableRooms'));
    }

    // 🔹 Tạo phòng giảng dạy tự động
    public function autoCreate(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'room_count' => 'required|integer|min:1|max:100',
        ]);

        $roomCount = (int) $request->room_count;

        $type     = $request->input('type', 'Phòng lý thuyết');
        $capacity = (int)$request->input('capacity', 60);
        $location = $request->input('location', 'Tầng 1 - Khu A');

        $maxNumber = Room::where('university_id', $user->university_id)
            ->where('name', 'LIKE', 'P%')
            ->select(DB::raw("MAX(CAST(SUBSTRING(name, 2) AS UNSIGNED)) AS max_num"))
            ->value('max_num');

        $maxNumber = $maxNumber ? (int) $maxNumber : 0;

        $created = 0;

        DB::beginTransaction();
        try {
            for ($i = 1; $i <= $roomCount; $i++) {
                $num  = $maxNumber + $i;
                $name = 'P' . str_pad($num, 3, '0', STR_PAD_LEFT);

                if (Room::where('university_id', $user->university_id)->where('name', $name)->exists()) {
                    continue;
                }

                Room::create([
                    'name'          => $name,
                    'type'          => $type,
                    'capacity'      => $capacity,
                    'location'      => $location,
                    'status_id'     => 1,
                    'university_id' => $user->university_id,
                    'category'      => 'hoc',
                ]);

                $created++;
            }

            DB::commit();

            if ($created === 0) {
                return response()->json(['success' => false, 'message' => 'Không tạo được phòng mới nào (có thể do trùng tên).']);
            }

            return response()->json(['success' => true, 'message' => 'Đã tạo tự động ' . $created . ' phòng giảng dạy.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }

    // 🔹 AUTO ASSIGN BUỔI HỌC
    public function autoAssignForTeaching()
    {
        $user  = Auth::user();
        $today = Carbon::today();

        $rooms = Room::where('university_id', $user->university_id)
            ->where('category', 'hoc')
            ->orderBy('created_at')
            ->get();

        if ($rooms->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Không có phòng học nào khả dụng.']);
        }

        $teachingShifts = [
            ['07:00', '10:00'],
            ['10:15', '13:15'],
            ['13:30', '16:30'],
            ['16:45', '19:45'],
        ];

        $scheduled  = [];
        $shiftIndex = 0;

        DB::beginTransaction();
        try {
            foreach ($rooms as $room) {
                $shift = $teachingShifts[$shiftIndex % count($teachingShifts)];

                $start = Carbon::createFromFormat('d-m-Y H:i', $today->format('d-m-Y') . ' ' . $shift[0]);
                $end   = Carbon::createFromFormat('d-m-Y H:i', $today->format('d-m-Y') . ' ' . $shift[1]);

                $conflict = Lecture::where('room_id', $room->id)
                    ->where(function ($q) use ($start, $end) {
                        $q->whereBetween('start_time', [$start, $end])
                          ->orWhereBetween('end_time', [$start, $end])
                          ->orWhere(function ($q2) use ($start, $end) {
                              $q2->where('start_time', '<=', $start)->where('end_time', '>=', $end);
                          });
                    })
                    ->exists();

                if ($conflict) { $shiftIndex++; continue; }

                $lecture = Lecture::create([
                    'lecture_name' => "Buổi học tự động - {$room->name}",
                    'start_time'   => $start,
                    'end_time'     => $end,
                    'room_id'      => $room->id,
                ]);

                $scheduled[] = $lecture->id;
                $shiftIndex++;
            }

            DB::commit();

            if (empty($scheduled)) {
                return response()->json(['success' => false, 'message' => 'Không có phòng học trống phù hợp.']);
            }

            return response()->json([
                'success'       => true,
                'message'       => 'Đã xếp tự động ' . count($scheduled) . ' buổi học.',
                'scheduled_ids' => $scheduled
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }
    
    public function unassign($id)
    {
        $user = Auth::user();

        try {
            DB::transaction(function () use ($id, $user) {
                $room = Room::where('university_id', $user->university_id)->findOrFail($id);
                $room->update(['category' => '']);

                Lecture::where('room_id', $id)->delete();
            });

            return response()->json(['success' => true, 'message' => 'Đã bỏ gán phòng học thành công!']);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Lỗi khi bỏ gán phòng học: ' . $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $user = Auth::user();

        $room = Room::where('university_id', $user->university_id)->find($id);
        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phòng'], 404);
        }

        $lecture = Lecture::where('room_id', $id)->latest()->first();

        return response()->json([
            'success' => true,
            'room'    => [
                'id'         => $room->id,
                'name'       => $room->name,
                'type'       => $room->type,
                'capacity'   => $room->capacity,
                'location'   => $room->location,
                'status_id'  => $room->status_id,
                'start_time' => optional($lecture)->start_time,
                'end_time'   => optional($lecture)->end_time,
            ]
        ]);
    }

    public function unassignMultiple(Request $request)
{
    $user = Auth::user();

    $ids = $request->input('ids', []);
    $ids = array_values(array_filter(array_map('intval', (array)$ids)));

    if (empty($ids)) {
        return response()->json([
            'success' => false,
            'message' => 'Không có phòng nào được chọn.'
        ], 422);
    }

    try {
        DB::transaction(function () use ($user, $ids) {

            // nếu có bảng nào dùng room_id (teaching_duties, exams, exam_proctorings...) thì detach/ set null ở đây (nếu cần)
            // VD: TeachingDuty::whereIn('room_id',$ids)->update(['room_id'=>null]);

            Room::where('university_id', $user->university_id)
                ->whereIn('id', $ids)
                ->update([
                    'category' => '' // ✅ KHÔNG NULL
                ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Đã bỏ gán phòng học thành công!'
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Lỗi khi bỏ gán phòng học: ' . $e->getMessage()
        ], 500);
    }
}

}
