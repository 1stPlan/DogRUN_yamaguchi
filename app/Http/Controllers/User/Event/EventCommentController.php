<?php

namespace App\Http\Controllers\User\Event;

use App\Http\Controllers\Controller;
use App\Models\Event\EventComment;
use App\Models\Event\EventPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class EventCommentController extends Controller
{
    /**
     * コメント投稿（会員・ゲスト共通）
     * ゲストはログインなしで投稿でき、削除用トークンをCookieに保存する
     */
    public function store(Request $request, $post)
    {
        $event_id = EventPost::id($post)->first()->event_id;
        $redirect = redirect()->action('User\Event\EventPostController@show', $event_id);

        // ハニーポット: 人には見えない欄が埋まっていたらボットとみなし、何もせず戻す
        if ($request->filled('website')) {
            return $redirect;
        }

        $this->validate($request, [
            'body' => 'required|string|max:255',
            'guest_name' => 'nullable|string|max:50',
        ]);

        if (Auth::check()) {
            EventComment::create([
                'event_post_id' => $post,
                'body' => $request->body,
                'user_id' => Auth::id(),
            ]);

            return $redirect;
        }

        // ゲスト投稿: 削除用トークンを発行し、ハッシュだけをDBに保存する
        $token = $request->cookie('dogrun_guest_token');
        if (!$token) {
            $token = Str::random(40);
        }

        EventComment::create([
            'event_post_id' => $post,
            'body' => $request->body,
            'user_id' => null,
            'guest_name' => trim((string) $request->guest_name) !== '' ? trim((string) $request->guest_name) : '名無しさん',
            'delete_token' => hash('sha256', $token),
        ]);

        return $redirect->withCookie(cookie('dogrun_guest_token', $token, 60 * 24 * 365));
    }

    /**
     * コメント削除（投稿本人だけ: 会員はログイン、ゲストはCookieのトークン一致）
     */
    public function destroy(Request $request, EventComment $Comment)
    {
        $isOwner = Auth::check() && $Comment->user_id !== null && $Comment->user_id == Auth::id();

        $token = $request->cookie('dogrun_guest_token');
        $isGuestOwner = $token && $Comment->delete_token
            && hash_equals($Comment->delete_token, hash('sha256', $token));

        if (!$isOwner && !$isGuestOwner) {
            abort(403);
        }

        $Comment->delete();

        return redirect()->back();
    }
}
