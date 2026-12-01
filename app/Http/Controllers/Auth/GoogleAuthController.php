<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            if (!$googleUser->getEmail() || !$googleUser->getId()) {
                return redirect('/login')
                 ->with('error', 'Data akun Google tidak lengkap.');
            }

            $user = User::where('google_id', $googleUser->getId())
                ->first();

                 if (!$user) {
                $user = User::where('email', $googleUser->getEmail())
                    ->first();

                if ($user && $user->role !== 'peserta') {
                    return redirect('/login')
                        ->with('error', 'Akun ini tidak dapat digunakan untuk login peserta.');
                }

                if (!$user) {
                    $user = new User();
                    $user->name = $googleUser->getName() ?? 'Peserta';
                    $user->email = $googleUser->getEmail();
                    $user->password = Hash::make(Str::random(40));
                    $user->role = 'peserta';
                }

                $user->google_id = $googleUser->getId();
                $user->save();
            }

            if ($user->role !== 'peserta') {
                return redirect('/login')
                    ->with('error', 'Akun ini bukan akun peserta.');
            }

            Auth::login($user);

            request()->session()->regenerate();

            return redirect('/dashboard');

        } catch (Throwable $e) {
            report($e);

            return redirect('/login')
                ->with('error', 'Login Google gagal. Silakan coba lagi.');
        }
        }
    }
