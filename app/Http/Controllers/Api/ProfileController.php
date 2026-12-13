<?php

namespace App\Http\Controllers\Api;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeleteProfileRequest;
use App\Http\Requests\Api\StoreProfileRequest;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProfileController extends Controller
{
    public function getAllProfiles(Request $request)
    {
        if ($request->filled('per_page')) {
            $perPage = max(1, min((int) $request->input('per_page'), 100));
            $paginated = Profile::paginate($perPage);

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'get success',
                'profile' => $paginated->items(),
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'per_page' => $paginated->perPage(),
                    'total' => $paginated->total(),
                    'last_page' => $paginated->lastPage(),
                ],
            ]);
        }

        $profile = Profile::all();

        return response()->json([
            'status' => Status::Active->value,
            'message' => 'get success',
            'profile' => $profile,
        ]);
    }

    public function store(StoreProfileRequest $request)
    {
        $profile = Profile::where('profile_id', $request->profile_id)
            ->orWhere('profile_tax', $request->profile_tax)
            ->first();

        if ($profile) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Profile or Tax already exists',
            ], 200);
        }

        DB::beginTransaction();

        try {
            $profile = Profile::create([
                'profile_id' => $request->profile_id,
                'profile_tax' => $request->profile_tax,
                'status' => $request->status ?? Status::Active->value,
                'remark' => $request->profile_remark ?? '',
            ]);

            DB::commit();

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'create success',
                'profile' => $profile,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('API Error creating profile: ' . $e->getMessage(), [
                'profile_id' => $request->profile_id,
                'exception' => $e,
            ]);

            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Error creating profile',
                'description' => 'An internal server error occurred while creating the profile.',
            ], 500);
        }
    }

    public function update(UpdateProfileRequest $request)
    {
        $profile = Profile::where('profile_id', $request->profile_id)->first();

        if (! $profile) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Cannot update profile. Please check profile id or profile tax',
            ], 200);
        }

        $taxExists = Profile::where('profile_tax', $request->profile_tax)
            ->where('id', '!=', $profile->id)
            ->exists();

        if ($taxExists) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Profile or Tax already exists',
            ], 200);
        }

        DB::beginTransaction();
        try {
            $profile->update([
                'profile_tax' => $request->has('profile_tax') ? $request->profile_tax : $profile->profile_tax,
                'remark' => $request->has('profile_remark') ? $request->profile_remark : $profile->remark,
                'status' => $request->has('status') ? $request->status : $profile->status,
            ]);

            DB::commit();

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'update success',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('API Error updating profile: ' . $e->getMessage(), [
                'profile_id' => $request->profile_id,
                'exception' => $e,
            ]);

            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Error updating profile',
                'description' => 'An internal server error occurred while updating the profile.',
            ], 500);
        }
    }

    public function destroy(DeleteProfileRequest $request)
    {
        $profile = Profile::where('profile_id', $request->input('profile_id'))->first();

        if (! $profile) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Cannot delete profile. Please check profile id',
            ], 200);
        }

        DB::beginTransaction();
        try {
            $profile->delete();
            DB::commit();

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'delete success',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('API Error deleting profile: ' . $e->getMessage(), [
                'profile_id' => $request->input('profile_id'),
                'exception' => $e,
            ]);

            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Error deleting profile',
                'description' => 'An internal server error occurred while deleting the profile.',
            ], 500);
        }
    }
}
