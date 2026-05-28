<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RealtimeController extends Controller
{
    /**
     * GET /api/realtime/stream
     * Establish an SSE connection for real-time updates.
     */
    public function stream(Request $request): StreamedResponse
    {
        set_time_limit(0);
        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        $response = new StreamedResponse(function () use ($request) {
            $user = null;
            if ($token = $request->query('token')) {
                try {
                    $user = \Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->authenticate();
                } catch (\Exception $e) {}
            }
            if (!$user) {
                $user = auth('api')->user() ?: User::first();
            }
            
            // Register presence
            $userId = $user->id;
            $presenceKey = "user_presence_{$userId}";
            Cache::put($presenceKey, [
                'id' => $userId,
                'name' => $user->name,
                'role' => $user->role,
                'last_active' => now()->toIso8601String()
            ], 60);

            $lastTaskCheck = now()->subSeconds(2);
            $lastCommentCheck = now()->subSeconds(2);

            $loopCount = 0;
            while (!connection_aborted() && $loopCount < 3) {
                $loopCount++;
                // Keep presence fresh
                Cache::put($presenceKey, [
                    'id' => $userId,
                    'name' => $user->name,
                    'role' => $user->role,
                    'last_active' => now()->toIso8601String()
                ], 60);

                // Check for live task changes
                $newTasks = Task::where('updated_at', '>', $lastTaskCheck)->get();
                if ($newTasks->count() > 0) {
                    echo "event: task_updated\n";
                    echo "data: " . json_encode($newTasks) . "\n\n";
                    $lastTaskCheck = now();
                }

                // Check for new comments
                $newComments = TaskComment::with('user:id,name')->where('created_at', '>', $lastCommentCheck)->get();
                if ($newComments->count() > 0) {
                    echo "event: comment_added\n";
                    echo "data: " . json_encode($newComments) . "\n\n";
                    $lastCommentCheck = now();
                }

                // Get typing indicators
                $typing = Cache::get('typing_indicators', []);
                // Clean stale typing indicators (> 3 seconds old)
                $typing = array_filter($typing, function ($item) {
                    return strtotime($item['at']) > (time() - 3);
                });
                Cache::put('typing_indicators', $typing, 60);
                
                echo "event: typing_status\n";
                echo "data: " . json_encode(array_values($typing)) . "\n\n";

                // Get online presence list
                $onlineUsers = [];
                $allUsers = User::all();
                foreach ($allUsers as $u) {
                    if (Cache::has("user_presence_{$u->id}")) {
                        $onlineUsers[] = Cache::get("user_presence_{$u->id}");
                    }
                }
                echo "event: presence_list\n";
                echo "data: " . json_encode($onlineUsers) . "\n\n";

                // Heartbeat to keep connection alive
                echo ": heartbeat\n\n";

                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();

                sleep(1);
            }
        });

        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('X-Accel-Buffering', 'no');
        $response->headers->set('Cache-Control', 'no-cache');
        $response->headers->set('Connection', 'keep-alive');

        return $response;
    }

    /**
     * POST /api/realtime/typing
     * Broadcast that a user is typing in a specific task.
     */
    public function setTyping(Request $request)
    {
        $request->validate([
            'task_id' => 'required|integer',
            'is_typing' => 'required|boolean'
        ]);

        $user = auth('api')->user();
        if (!$user) return response()->json(['success' => false], 401);

        $typing = Cache::get('typing_indicators', []);
        
        $key = "{$request->task_id}_{$user->id}";

        if ($request->is_typing) {
            $typing[$key] = [
                'task_id' => $request->task_id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'at' => now()->toIso8601String()
            ];
        } else {
            unset($typing[$key]);
        }

        Cache::put('typing_indicators', $typing, 60);

        return response()->json(['success' => true]);
    }
}
