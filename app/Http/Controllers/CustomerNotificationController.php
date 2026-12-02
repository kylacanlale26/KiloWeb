<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerNotificationController extends Controller
{
    public function markAllRead(Request $request): RedirectResponse
    {
        $announcementIds = Announcement::query()
            ->where(fn ($query) => $query->whereNull('recipient_user_id')->orWhere('recipient_user_id', $request->user()->id))
            ->where(fn ($query) => $query->where('status', 'Published')->orWhere(function ($scheduled) {
                $scheduled->where('status', 'Scheduled')->whereNotNull('publication_at')->where('publication_at', '<=', now());
            }))
            ->where(fn ($query) => $query->whereNull('expiration_date')->orWhereDate('expiration_date', '>=', today()))
            ->pluck('id');
        $timestamp = now();

        if ($announcementIds->isNotEmpty()) {
            DB::table('announcement_reads')->upsert(
                $announcementIds->map(fn ($id) => [
                    'user_id' => $request->user()->id,
                    'announcement_id' => $id,
                    'read_at' => $timestamp,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])->all(),
                ['user_id', 'announcement_id'],
                ['read_at', 'updated_at'],
            );
        }

        return back()->with('notifications_read', 'All notifications marked as read.');
    }
}
