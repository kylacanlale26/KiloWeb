<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AnnouncementController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Announcement::query()->with('recipient:id,name,email')->latest('created_at')->get()->map(fn (Announcement $item) => $this->format($item)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $item = Announcement::create($this->announcementData($data, $request->user()->id));
        $this->storeAttachment($request, $item);

        return response()->json($this->format($item->refresh()->load('recipient:id,name,email')), 201);
    }

    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $data = $this->validated($request);
        $announcement->fill($this->announcementData($data, $announcement->created_by))->save();
        $this->storeAttachment($request, $announcement);

        return response()->json($this->format($announcement->refresh()->load('recipient:id,name,email')));
    }

    public function updateStatus(Request $request, Announcement $announcement): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['Draft', 'Scheduled', 'Published', 'Archived'])]]);
        $publicationAt = $announcement->publication_at;
        if ($data['status'] === 'Published' && ! $publicationAt) $publicationAt = now();
        if ($data['status'] === 'Draft') $publicationAt = null;
        if ($data['status'] === 'Archived') $publicationAt ??= now();
        $announcement->forceFill(['status' => $data['status'], 'publication_at' => $publicationAt])->save();

        return response()->json($this->format($announcement->refresh()));
    }

    public function destroy(Announcement $announcement): JsonResponse
    {
        if ($announcement->attachment_path) Storage::disk('local')->delete($announcement->attachment_path);
        $announcement->delete();

        return response()->json(['ok' => true]);
    }

    public function attachment(Request $request, Announcement $announcement): BinaryFileResponse
    {
        abort_unless($request->user()->role === 'admin' || $announcement->isVisibleToCustomers($request->user()), 404);
        abort_unless($announcement->attachment_path && Storage::disk('local')->exists($announcement->attachment_path), 404);

        return response()->file(Storage::disk('local')->path($announcement->attachment_path), [
            'Content-Type' => $announcement->attachment_type ?? 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.addslashes($announcement->attachment_name ?? 'attachment').'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'content' => ['required', 'string', 'max:5000'],
            'category' => ['required', Rule::in(['General', 'System Updates', 'Promotions', 'Maintenance', 'Important Notice'])],
            'publication_option' => ['required', Rule::in(['draft', 'publish', 'schedule'])],
            'publication_date' => ['nullable', 'required_if:publication_option,schedule', 'date'],
            'publication_time' => ['nullable', 'required_if:publication_option,schedule', 'date_format:H:i'],
            'expiration_date' => ['nullable', 'date', 'after_or_equal:publication_date'],
            'recipient_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'customer'))],
            'attachment' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,pdf', 'max:5120'],
        ]);
    }

    private function announcementData(array $data, ?int $creatorId): array
    {
        $publicationAt = match ($data['publication_option']) {
            'publish' => now(),
            'schedule' => Carbon::parse($data['publication_date'].' '.$data['publication_time']),
            default => null,
        };
        if ($data['publication_option'] === 'schedule' && $publicationAt && $publicationAt->lte(now())) {
            abort(response()->json(['message' => 'The publication time must be in the future.'], 422));
        }
        if (! empty($data['expiration_date']) && $publicationAt && Carbon::parse($data['expiration_date'])->endOfDay()->lte($publicationAt)) {
            abort(response()->json(['message' => 'Expiration date must be after publication.'], 422));
        }

        return [
            'created_by' => $creatorId,
            'recipient_user_id' => $data['recipient_user_id'] ?? null,
            'title' => $data['title'],
            'content' => $data['content'],
            'category' => $data['category'],
            'status' => match ($data['publication_option']) { 'publish' => 'Published', 'schedule' => 'Scheduled', default => 'Draft' },
            'publication_at' => $publicationAt,
            'expiration_date' => $data['expiration_date'] ?? null,
        ];
    }

    private function storeAttachment(Request $request, Announcement $announcement): void
    {
        if (! $request->hasFile('attachment')) return;
        if ($announcement->attachment_path) Storage::disk('local')->delete($announcement->attachment_path);
        $file = $request->file('attachment');
        $announcement->forceFill([
            'attachment_path' => $file->store("announcements/{$announcement->id}", 'local'),
            'attachment_name' => $file->getClientOriginalName(),
            'attachment_type' => $file->getMimeType(),
        ])->save();
    }

    private function format(Announcement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'content' => $announcement->content,
            'category' => $announcement->category,
            'recipientUserId' => $announcement->recipient_user_id,
            'recipientName' => $announcement->recipient?->name,
            'recipientEmail' => $announcement->recipient?->email,
            'createdAt' => $announcement->created_at?->toIso8601String(),
            'publicationAt' => $announcement->publication_at?->toIso8601String(),
            'expirationDate' => $announcement->expiration_date?->toDateString(),
            'status' => $announcement->status,
            'attachment' => $announcement->attachment_path ? [
                'name' => $announcement->attachment_name,
                'type' => $announcement->attachment_type,
                'url' => route('announcements.attachment', $announcement),
            ] : null,
        ];
    }
}
