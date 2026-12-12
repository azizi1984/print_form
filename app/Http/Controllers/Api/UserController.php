<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Enums\Status;
use App\Models\User;

class UserController extends Controller
{
    public function getAllUsers()
    {
        $user = User::all();
        return response()->json([
            'status' => Status::Active->value,
            'message' => 'get success',
            'user' => $user,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'comp_tax' => 'required|string',
            'profile_id' => 'required|string',
            'service' => 'nullable|array',
        ]);

        $user = User::where('username', $request->username)
            ->where('profile_id', $request->profile_id)
            ->first();

        if ($user) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'User already exists',
            ], 200);
        }

        DB::beginTransaction();

        try {
            $user = User::create([
                'username' => $request->username,
                'password' => Hash::make($request->password),
                'firstname' => $request->firstname ?? '',
                'lastname' => $request->lastname ?? '',
                'email' => $request->email ?? '',
                'comp_tax' => $request->comp_tax,
                'profile_id' => $request->profile_id,
                'status' => $request->status ?? Status::Active->value,
                'lsp_tax_no' => $request->lsp_tax_no ?? '',
                'lsp_comp_nmt' => $request->lsp_comp_nmt ?? '',
                'lsp' => $request->lsp ?? '',
                'remark' => $request->remark ?? '',
            ]);

            if ($request->has('service')) {
                $permissions = collect($request->input('service'))->flatten()->filter()->values()->toArray();
                $user->syncPermissions($permissions);
            }

            DB::commit();

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'create success',
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('API Error creating user: ' . $e->getMessage(), [
                'username' => $request->username,
                'profile_id' => $request->profile_id,
                'exception' => $e,
            ]);

            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Error creating user',
                'description' => 'An internal server error occurred while creating the user.',
            ], 500);
        }
    }

    public function update(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'profile_id' => 'required|string',
            'password' => 'nullable|string',
            'service' => 'nullable|array',
        ]);

        $user = User::where('username', $request->username)
            ->where('profile_id', $request->profile_id)
            ->first();

        if (!$user) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Cannot update user. Please check user username or profile id',
            ], 200);
        }

        DB::beginTransaction();
        try {
            $user->update([
                'password' => $request->filled('password') ? Hash::make($request->password) : $user->password,
                'firstname' => isset($request->firstname) ? $request->firstname : $user->firstname,
                'lastname' => isset($request->lastname) ? $request->lastname : $user->lastname,
                'comp_tax' => isset($request->comp_tax) ? $request->comp_tax : $user->comp_tax,
                'email' => isset($request->email) ? $request->email : $user->email,
                'status' => isset($request->status) ? $request->status : $user->status,
                'lsp_tax_no' => isset($request->lsp_tax_no) ? $request->lsp_tax_no : $user->lsp_tax_no,
                'lsp_comp_nmt' => isset($request->lsp_comp_nmt) ? $request->lsp_comp_nmt : $user->lsp_comp_nmt,
                'lsp' => isset($request->lsp) ? $request->lsp : $user->lsp,
                'remark' => isset($request->remark) ? $request->remark : $user->remark,
            ]);

            if ($request->has('service')) {
                $permissions = collect($request->input('service'))->flatten()->filter()->values()->toArray();
                $user->syncPermissions($permissions);
            }

            DB::commit();

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'update success',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('API Error updating user: ' . $e->getMessage(), [
                'username' => $request->username,
                'profile_id' => $request->profile_id,
                'exception' => $e,
            ]);

            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Error updating user',
                'description' => 'An internal server error occurred while updating the user.',
            ], 500);
        }
    }

    public function destroy(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'profile_id' => 'required|string',
        ]);

        $user = User::where('username', $request->username)
            ->where('profile_id', $request->profile_id)
            ->first();

        if (!$user) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Cannot delete user. Please check user username or profile id',
            ], 200);
        }

        DB::beginTransaction();
        try {
            $user->delete();
            DB::commit();

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'delete success'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('API Error deleting user: ' . $e->getMessage(), [
                'username' => $request->username,
                'profile_id' => $request->profile_id,
                'exception' => $e,
            ]);

            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Error deleting user',
                'description' => 'An internal server error occurred while deleting the user.',
            ], 500);
        }
    }
}
