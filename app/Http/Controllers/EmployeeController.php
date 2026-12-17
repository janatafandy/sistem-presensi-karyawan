<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    protected function ensureAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403, 'Hanya admin yang dapat mengelola karyawan.');
    }

    public function index()
    {
        $this->ensureAdmin();

        $employees = User::where('role', 'karyawan')->get();
        $employeesOnLeave = Attendance::query()
            ->leaveBlocksAttendanceOnDate(now('Asia/Jakarta')->toDateString())
            ->pluck('user_id')
            ->map(fn ($userId) => (int) $userId)
            ->all();

        return view('employees.index', compact('employees', 'employeesOnLeave'));
    }

    public function create()
    {
        $this->ensureAdmin();

        return view('employees.create');
    }

    public function store(Request $request)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:16|max:100',
            'division' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => 'required|min:6',
        ]);

        $validated['email'] = strtolower(trim($validated['email']));

        User::create([
            'name' => trim($validated['name']),
            'age' => $validated['age'],
            'division' => trim($validated['division']),
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'karyawan',
        ]);

        return redirect()->route('employees.index')->with('success', 'Karyawan berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $this->ensureAdmin();

        $employee = User::findOrFail($id);

        return view('employees.edit', compact('employee'));
    }

    public function update(Request $request, $id)
    {
        $this->ensureAdmin();

        $employee = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:16|max:100',
            'division' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->id)],
            'password' => 'nullable|min:6',
        ]);

        $data = [
            'name' => trim($validated['name']),
            'age' => $validated['age'],
            'division' => trim($validated['division']),
            'email' => strtolower(trim($validated['email'])),
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($validated['password']);
        }

        $employee->update($data);

        return redirect()->route('employees.index')->with('success', 'Karyawan berhasil diupdate!');
    }

    public function destroy($id)
    {
        $this->ensureAdmin();

        User::destroy($id);

        return redirect()->route('employees.index')->with('success', 'Karyawan berhasil dihapus!');
    }
}
