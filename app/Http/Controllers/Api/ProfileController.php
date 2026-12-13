<?php

namespace App\Http\Controllers\Api;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureCentralProfile;
use App\Http\Requests\Api\DeleteProfileRequest;
use App\Http\Requests\Api\StoreProfileRequest;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Resources\Api\ProfileResource;
use App\Models\DetailTemplate;
use App\Models\FooterTemplate;
use App\Models\FormTemplate;
use App\Models\HeaderTemplate;
use App\Models\Profile;
use App\Models\ProfileTemplate;
use App\Models\User;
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
                'profile' => ProfileResource::collection($paginated->getCollection())->resolve(),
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
            'profile' => ProfileResource::collection($profile)->resolve(),
        ]);
    }

    public function store(StoreProfileRequest $request)
    {
        DB::beginTransaction();

        try {
            $profile = Profile::where('profile_id', $request->profile_id)
                ->lockForUpdate()
                ->first();

            if ($profile) {
                DB::rollBack();

                return response()->json([
                    'status' => Status::InActive->value,
                    'message' => 'Profile already exists',
                ], 200);
            }

            $profile = Profile::create([
                'profile_id' => $request->profile_id,
                'profile_tax' => $request->profile_tax,
                'status' => $request->filled('status') ? (int) $request->status : Status::Active->value,
                'remark' => $this->normalizeRemark($request->input('profile_remark')),
            ]);

            DB::commit();

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'create success',
                'profile' => (new ProfileResource($profile))->resolve(),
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
        DB::beginTransaction();

        try {
            $profile = Profile::where('profile_id', $request->profile_id)
                ->lockForUpdate()
                ->first();

            if (! $profile) {
                DB::rollBack();

                return response()->json([
                    'status' => Status::InActive->value,
                    'message' => 'Cannot update profile. Please check profile id',
                ], 200);
            }

            $nextStatus = $request->filled('status') ? (int) $request->status : $profile->status;

            if ($this->isCentralProfile($profile->profile_id) && $nextStatus === Status::InActive->value) {
                DB::rollBack();

                return response()->json([
                    'status' => Status::InActive->value,
                    'message' => 'Cannot deactivate central profile (ZZ00)',
                ], 200);
            }

            $profile->update([
                'profile_tax' => $request->has('profile_tax') ? $request->profile_tax : $profile->profile_tax,
                'remark' => $request->has('profile_remark')
                    ? $this->normalizeRemark($request->input('profile_remark'))
                    : $profile->remark,
                'status' => $nextStatus,
            ]);

            if ($nextStatus === Status::InActive->value) {
                $this->revokeProfileUserTokens($profile->profile_id);
            }

            DB::commit();

            return response()->json([
                'status' => Status::Active->value,
                'message' => 'update success',
                'profile' => (new ProfileResource($profile->fresh()))->resolve(),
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
        if ($this->isCentralProfile($request->input('profile_id'))) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Cannot delete central profile (ZZ00)',
            ], 200);
        }

        DB::beginTransaction();

        try {
            $profile = Profile::where('profile_id', $request->input('profile_id'))
                ->lockForUpdate()
                ->first();

            if (! $profile) {
                DB::rollBack();

                return response()->json([
                    'status' => Status::InActive->value,
                    'message' => 'Cannot delete profile. Please check profile id',
                ], 200);
            }

            if ($this->isCentralProfile($profile->profile_id)) {
                DB::rollBack();

                return response()->json([
                    'status' => Status::InActive->value,
                    'message' => 'Cannot delete central profile (ZZ00)',
                ], 200);
            }

            if ($this->hasDependentRecords($profile->profile_id)) {
                DB::rollBack();

                return response()->json([
                    'status' => Status::InActive->value,
                    'message' => 'Cannot delete profile because it has associated users or templates',
                ], 200);
            }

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

    private function isCentralProfile(?string $profileId): bool
    {
        return strtoupper(trim((string) $profileId)) === EnsureCentralProfile::CENTRAL_PROFILE_ID;
    }

    private function normalizeRemark(mixed $remark): ?string
    {
        if (! is_string($remark)) {
            return null;
        }

        $trimmed = trim($remark);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function hasDependentRecords(string $profileId): bool
    {
        return User::where('profile_id', $profileId)->exists()
            || HeaderTemplate::where('profile_id', $profileId)->exists()
            || DetailTemplate::where('profile_id', $profileId)->exists()
            || FooterTemplate::where('profile_id', $profileId)->exists()
            || ProfileTemplate::where('profile_id', $profileId)->exists()
            || FormTemplate::where('profile_id', $profileId)->exists();
    }

    private function revokeProfileUserTokens(string $profileId): void
    {
        $users = User::where('profile_id', $profileId)->get();

        foreach ($users as $user) {
            $user->forceFill([
                'temporary_token' => null,
                'temporary_token_expires_at' => null,
            ])->save();
            $user->tokens()->delete();
        }
    }
}
