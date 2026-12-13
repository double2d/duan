<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::withCount('orders')->latest();

        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('is_admin', $request->input('role') === 'admin');
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user)
    {
        $orders = $user->orders()->with('items')->latest()->paginate(10);

        return view('admin.users.show', compact('user', 'orders'));
    }

    public function toggleActive(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Bạn không thể tự khóa tài khoản của chính mình.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        $state = $user->is_active ? 'mở khóa' : 'khóa';

        return back()->with('success', "Đã {$state} tài khoản {$user->email}.");
    }

    public function toggleAdmin(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Bạn không thể tự thu hồi quyền quản trị của chính mình.');
        }

        $user->update(['is_admin' => ! $user->is_admin]);

        return back()->with('success', "Đã cập nhật quyền cho {$user->email}.");
    }

    public function resetPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6', 'regex:/^[^\x00]{0,72}$/sD'],
        ], [
            'new_password.min' => 'Mật khẩu mới tối thiểu 6 ký tự.',
            'new_password.regex' => 'Mật khẩu quá dài hoặc chứa ký tự không hợp lệ.',
        ]);

        $user->update(['password' => Hash::make($validated['new_password']), 'remember_token' => Str::random(60)]);
        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }

        return back()->with('success', "Đã đặt lại mật khẩu cho {$user->email}.");
    }
}
