<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Google認証を開始
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Google認証コールバック
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // ユーザーを取得（新規会員登録は停止中のため、未登録の場合は作成しない）
            $user = $this->findOrCreateUser($googleUser);

            if (!$user) {
                return redirect()->route('login')->with('error', '新規会員登録は停止しています');
            }

            // ログイン
            Auth::login($user);

            return redirect()->intended('/user/setting')->with('success', 'Googleでログインしました！');

        } catch (\Exception $e) {
            return redirect()->route('login')->with('error', 'Google認証に失敗しました');
        }
    }

    /**
     * ユーザーを取得または作成
     */
    private function findOrCreateUser($googleUser)
    {
        // Google IDでユーザーを検索
        $user = User::where('google_id', $googleUser->getId())->first();

        if (!$user) {
            // Google Emailでユーザーを検索
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                // 既存ユーザーのGoogle情報を更新
                $user->update([
                    'google_id' => $googleUser->getId(),
                    'email' => $googleUser->getEmail(),
                ]);
            } else {
                // 新規会員登録は停止中のため、新しいユーザーは作成しない
                return null;
            }
        }

        return $user;
    }
}