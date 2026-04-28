<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\User;
use App\Notifications\NewComplaintNotification;
use App\Notifications\ComplaintStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class ComplaintController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $complaints = Complaint::with('user', 'assignee')
            ->where('user_id', Auth::id())
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return response()->json($complaints);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title'       => 'required|string|max:200',
            'description' => 'required|string|max:2000',
            'category'    => 'required|in:kebersihan,keamanan,fasilitas,tagihan,lainnya',
            'attachment'  => 'nullable|file|max:5120',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')
                ->store('complaints/' . now()->format('Y/m'), 'public');
        }

        $complaint = Complaint::create([
            'user_id'       => Auth::id(),
            'ticket_number' => Complaint::generateTicketNumber(),
            'title'         => $request->title,
            'description'   => $request->description,
            'category'      => $request->category,
            'priority'      => $this->autoPriority($request->category),
            'attachment'    => $attachmentPath,
        ]);

        $this->autoAssign($complaint);

        $managers = User::role('pengurus')->get();
        foreach ($managers as $manager) {
            $manager->notify(new NewComplaintNotification($complaint));
        }

        return response()->json([
            'message'       => 'Keluhan berhasil dibuat',
            'ticket_number' => $complaint->ticket_number,
            'complaint'     => $complaint,
        ], 201);
    }

    public function show(Complaint $complaint): JsonResponse
{
    /** @var User $authUser */
    $authUser = Auth::user();

    if ($complaint->user_id !== Auth::id() && !$authUser->hasAnyRole(['pengurus', 'bendahara'])) {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    return response()->json($complaint->load('user', 'assignee', 'activities'));
}

    public function update(Request $request, Complaint $complaint): JsonResponse
    {
        if ($complaint->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'title'       => 'sometimes|string|max:200',
            'description' => 'sometimes|string|max:2000',
        ]);

        $complaint->update($data);

        return response()->json(['message' => 'Keluhan berhasil diperbarui', 'complaint' => $complaint]);
    }

    public function destroy(Complaint $complaint): JsonResponse
    {
        if ($complaint->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $complaint->delete();

        return response()->json(['message' => 'Keluhan berhasil dihapus']);
    }

    public function updateStatus(Request $request, Complaint $complaint): JsonResponse
{
    /** @var User $authUser */
    $authUser = Auth::user();

    if (!$authUser->hasAnyRole(['pengurus', 'bendahara'])) {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    $request->validate([
        'status'      => 'required|in:open,in_progress,resolved,closed',
        'notes'       => 'nullable|string|max:500',
        'assigned_to' => 'nullable|exists:users,id',
    ]);

    $updateData = [
        'status'      => $request->status,
        'resolved_at' => $request->status === 'resolved' ? now() : null,
    ];

    if ($request->filled('assigned_to')) {
        $updateData['assigned_to'] = $request->assigned_to;
    }

    $complaint->update($updateData);

    $complaintUser = User::findOrFail($complaint->user_id);
    $complaintUser->notify(new ComplaintStatusNotification($complaint));

    return response()->json(['message' => 'Status keluhan berhasil diperbarui']);
}

    public function rate(Request $request, Complaint $complaint): JsonResponse
    {
        if ($complaint->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'rating'   => 'required|integer|min:1|max:5',
            'feedback' => 'nullable|string|max:500',
        ]);

        $complaint->update($data);

        return response()->json(['message' => 'Penilaian berhasil dikirim']);
    }

    // Semua keluhan untuk pengurus
    public function indexAll(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = Auth::user();

        if (!$authUser->hasAnyRole(['pengurus', 'bendahara'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $complaints = Complaint::with('user', 'assignee')
            ->when($request->status,   fn($q) => $q->where('status', $request->status))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->when($request->search,   fn($q) => $q->where('title', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20);

        return response()->json($complaints);
    }

    private function autoPriority(string $category): string
    {
        return match($category) {
            'keamanan'  => 'high',
            'fasilitas' => 'medium',
            default     => 'low',
        };
    }

    private function autoAssign(Complaint $complaint): void
    {
        $assignee = User::role('pengurus')
            ->withCount(['complaints as open_complaints' => fn($q) =>
                $q->whereIn('status', ['open', 'in_progress'])
            ])
            ->orderBy('open_complaints')
            ->first();

        if ($assignee) {
            $complaint->update(['assigned_to' => $assignee->id]);
        }
    }
}