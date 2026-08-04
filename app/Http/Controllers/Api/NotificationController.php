<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifs = Notification::where('user_id',$request->user()->id)
            ->orderByDesc('created_at')->take(50)->get();
        return response()->json(['notifications' => $notifs->map(fn($n) => [
            'id'         => $n->id,
            'type'       => $n->type,
            'title'      => $n->title,
            'body'       => $n->body,
            'is_read'    => $n->is_read,
            'meta'       => $n->meta,
            'created_at' => $n->created_at,
        ])]);
    }

    public function markRead(Request $request, int $id)
    {
        Notification::where('user_id',$request->user()->id)->where('id',$id)->update(['is_read'=>true]);
        return response()->json(['success' => true]);
    }

    public function markAllRead(Request $request)
    {
        Notification::where('user_id',$request->user()->id)->update(['is_read'=>true]);
        return response()->json(['success' => true]);
    }

    public function unreadCount(Request $request)
    {
        $count = Notification::where('user_id',$request->user()->id)->where('is_read',false)->count();
        return response()->json(['count' => $count]);
    }
}
