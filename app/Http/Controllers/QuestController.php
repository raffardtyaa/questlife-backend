<?php

namespace App\Http\Controllers;

use App\Models\Quest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class QuestController extends Controller
{
    // Mapping reward gamifikasi berdasarkan difficulty
    private array $rewardTable = [
        'easy'   => ['exp' => 10, 'coins' => 5],
        'medium' => ['exp' => 25, 'coins' => 15],
        'hard'   => ['exp' => 50, 'coins' => 30],
    ];

    private const EXP_PER_LEVEL = 100;

    // READ - List semua quest milik user yang login
    public function index(Request $request)
    {
        $quests = $request->user()
            ->quests()
            ->orderBy('is_completed', 'asc')
            ->orderBy('deadline', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $quests,
        ], 200);
    }

    // CREATE - Buat quest baru
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'difficulty' => 'required|in:easy,medium,hard',
            'deadline' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $quest = $request->user()->quests()->create([
            'title' => $request->title,
            'description' => $request->description,
            'difficulty' => $request->difficulty,
            'deadline' => $request->deadline,
            'is_completed' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Quest berhasil dibuat',
            'data' => $quest,
        ], 201);
    }

    // READ - Detail satu quest
    public function show(Request $request, Quest $quest)
    {
        $this->authorizeQuest($request, $quest);

        return response()->json([
            'success' => true,
            'data' => $quest,
        ], 200);
    }

    // UPDATE - Edit detail quest (bukan untuk complete)
    public function update(Request $request, Quest $quest)
    {
        $this->authorizeQuest($request, $quest);

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'difficulty' => 'sometimes|required|in:easy,medium,hard',
            'deadline' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $quest->update($request->only(['title', 'description', 'difficulty', 'deadline']));

        return response()->json([
            'success' => true,
            'message' => 'Quest berhasil diperbarui',
            'data' => $quest,
        ], 200);
    }

    // DELETE - Hapus quest
    public function destroy(Request $request, Quest $quest)
    {
        $this->authorizeQuest($request, $quest);

        $quest->delete();

        return response()->json([
            'success' => true,
            'message' => 'Quest berhasil dihapus',
        ], 200);
    }

    /**
     * UPDATE khusus - Tandai quest selesai.
     * Logika inti gamifikasi: tambah EXP, Coin, dan cek Level Up.
     */
    public function complete(Request $request, Quest $quest)
    {
        $this->authorizeQuest($request, $quest);

        if ($quest->is_completed) {
            return response()->json([
                'success' => false,
                'message' => 'Quest ini sudah diselesaikan sebelumnya',
            ], 400);
        }

        $user = $request->user();
        $reward = $this->rewardTable[$quest->difficulty];

        // Tandai quest selesai
        $quest->is_completed = true;
        $quest->save();

        // Tambahkan EXP dan Coin
        $user->exp += $reward['exp'];
        $user->coins += $reward['coins'];

        // Hitung Level Up (mendukung multiple level up sekaligus)
        $leveledUp = false;
        $levelsGained = 0;

        while ($user->exp >= self::EXP_PER_LEVEL) {
            $user->exp -= self::EXP_PER_LEVEL;
            $user->level += 1;
            $leveledUp = true;
            $levelsGained++;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => $leveledUp
                ? "Quest selesai! Selamat, kamu naik {$levelsGained} level!"
                : 'Quest selesai! EXP dan Coin bertambah.',
            'data' => [
                'quest' => $quest,
                'reward' => $reward,
                'leveled_up' => $leveledUp,
                'levels_gained' => $levelsGained,
                'user' => [
                    'level' => $user->level,
                    'exp' => $user->exp,
                    'coins' => $user->coins,
                    'exp_to_next_level' => self::EXP_PER_LEVEL - $user->exp,
                ],
            ],
        ], 200);
    }

    /**
     * Helper: pastikan quest milik user yang sedang login.
     * Mencegah user A mengakses/mengubah quest milik user B.
     */
    private function authorizeQuest(Request $request, Quest $quest)
    {
        if ($quest->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke quest ini');
        }
    }
}