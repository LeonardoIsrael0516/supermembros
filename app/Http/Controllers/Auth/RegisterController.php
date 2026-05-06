<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function showRegistrationForm(): Response
    {
        return Inertia::render('Auth/Register', [
            'plans_enabled' => (bool) config('plans.enabled', false),
            'free_plan' => config('plans.plans.free'),
            'pro_plan' => config('plans.plans.pro'),
        ]);
    }

    public function register(Request $request)
    {
        if (! config('plans.enabled', false)) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                function ($attribute, $value, $fail) {
                    $user = \App\Models\User::where('email', $value)->first();
                    if ($user && $user->role !== \App\Models\User::ROLE_ALUNO) {
                        $fail('Este e-mail já está em uso por outro usuário.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $existingUser = User::where('email', $validated['email'])->first();

            if ($existingUser) {
                $existingUser->update([
                    'name' => $validated['name'],
                    'password' => Hash::make($validated['password']),
                    'role' => User::ROLE_INFOPRODUTOR,
                    'tenant_id' => $existingUser->id, // FORÇA O TENANT_ID PARA SER O DELE MESMO
                    'plan_slug' => 'free',
                    'plan_status' => 'active',
                    'plan_started_at' => now(),
                ]);

                return $existingUser;
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => User::ROLE_INFOPRODUTOR,
                'plan_slug' => 'free',
                'plan_status' => 'active',
                'plan_started_at' => now(),
            ]);
            $user->update(['tenant_id' => $user->id]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard')
            ->with('success', 'Conta criada com sucesso! Você está no plano Free.');
    }
}
