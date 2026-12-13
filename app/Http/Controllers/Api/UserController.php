<?php

namespace App\Http\Controllers\Api;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeleteUserRequest;
use App\Http\Requests\Api\StoreUserRequest;
use App\Http\Requests\Api\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    public function getAllUsers(Request $request)
    {
        if ($request->filled('per_page')) {
            $perPage = max(1, min((int) $request->input('per_page'), 100));
            $paginated = User::paginate($perPage);

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'get success',
                'user' => $paginated->items(),
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'per_page' => $paginated->perPage(),
                    'total' => $paginated->total(),
                    'last_page' => $paginated->lastPage(),
                ],
            ]);
        }

        $user = User::all();

        return response()->json([
            'status' => Status::Active->value,
            'message' => 'get success',
            'user' => $user,
        ]);
    }

    public function store(StoreUserRequest $request)
    {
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
                'password' => $request->password,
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

    public function update(UpdateUserRequest $request)
    {
        $user = User::where('username', $request->username)
            ->where('profile_id', $request->profile_id)
            ->first();

        if (! $user) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Cannot update user. Please check user username or profile id',
            ], 200);
        }

        DB::beginTransaction();
        try {
            $updateData = [
                'firstname' => $request->has('firstname') ? $request->firstname : $user->firstname,
                'lastname' => $request->has('lastname') ? $request->lastname : $user->lastname,
                'comp_tax' => $request->has('comp_tax') ? $request->comp_tax : $user->comp_tax,
                'email' => $request->has('email') ? $request->email : $user->email,
                'status' => $request->has('status') ? $request->status : $user->status,
                'lsp_tax_no' => $request->has('lsp_tax_no') ? $request->lsp_tax_no : $user->lsp_tax_no,
                'lsp_comp_nmt' => $request->has('lsp_comp_nmt') ? $request->lsp_comp_nmt : $user->lsp_comp_nmt,
                'lsp' => $request->has('lsp') ? $request->lsp : $user->lsp,
                'remark' => $request->has('remark') ? $request->remark : $user->remark,
            ];

            if ($request->filled('password')) {
                $updateData['password'] = $request->password;
            }

            if ($request->has('status') && (int) $request->status === Status::InActive->value) {
                $updateData['temporary_token'] = null;
                $updateData['temporary_token_expires_at'] = null;
            }

            $user->update($updateData);

            if ($request->has('status') && (int) $request->status === Status::InActive->value) {
                $user->tokens()->delete();
            }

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

    public function destroy(DeleteUserRequest $request)
    {
        $user = User::where('username', $request->input('username'))
            ->where('profile_id', $request->input('profile_id'))
            ->first();

        if (! $user) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Cannot delete user. Please check user username or profile id',
            ], 200);
        }

        DB::beginTransaction();
        try {
            $user->temporary_token = null;
            $user->temporary_token_expires_at = null;
            $user->save();
            $user->tokens()->delete();
            $user->delete();
            DB::commit();

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'delete success',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('API Error deleting user: ' . $e->getMessage(), [
                'username' => $request->input('username'),
                'profile_id' => $request->input('profile_id'),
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
