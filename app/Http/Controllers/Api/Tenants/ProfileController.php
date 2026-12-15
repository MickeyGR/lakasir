<?php

namespace App\Http\Controllers\Api\Tenants;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProfileResource;
use App\Models\Tenants\Profile;
use App\Models\Tenants\UploadedFile;
use App\Models\Tenants\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    /**
     * Get the authenticated user's profile.
     *
     * @response array{
     *   success: true,
     *   data: array{
     *     id: 1,
     *     is_owner: 1,
     *     name: "MICKEY GUDIEL REYES",
     *     email: "mickeyanthonygudiel@gmail.com",
     *     profile: array{
     *       id: 1,
     *       address: "Bo Martin Luther King",
     *       phone: "+50589897898",
     *       locale: "en"
     *     }
     *   }
     * }
     */
    public function index()
    {
        return $this->buildResponse()
            ->setData(new ProfileResource(auth()->user()))
            ->present();
    }

    /**
     * @requestMediaType application/json
     *
     * @body array{name: "Mickey Updated", phone: "1234567890", address: "New Address", locale: "id"}
     *
     * @response array{success: true, message: "Profile updated successfully"}
     */
    public function update(Request $request)
    {
        $this->validate($request, [
            'name' => ['nullable', 'string'],
            'email' => ['nullable', 'email', 'unique:users,email,'.auth()->id()],
            'phone' => ['nullable', 'string', 'digits_between:10,13'],
            'address' => ['nullable', 'string'],
            'uploaded_file_id' => ['nullable', 'integer', 'exists:uploaded_files,id'],
        ]);

        try {
            DB::beginTransaction();
            /** @var User $user */
            $user = auth()->user();

            // A new address proves nothing, so the old verification is void.
            $attributes = $request->only('name', 'email');
            if (isset($attributes['email']) && $attributes['email'] !== $user->email) {
                $attributes['email_verified_at'] = null;
            }

            $user->update($attributes);

            /** @var Profile $profile */
            $profile = $user->profile;
            $profile = $user->profile()->updateOrCreate([
                'user_id' => $user->id,
            ], $request->only('phone', 'address', 'locale'));

            if ($request->filled('uploaded_file_id')) {
                $tmpFile = UploadedFile::find($request->uploaded_file_id);

                if ($tmpFile && $tmpFile->relative_path !== $profile->photo) {
                    $relativePath = $tmpFile->moveToPublic('profile', $profile->photo ?: null);
                    $profile->update([
                        'photo' => $relativePath,
                    ]);
                }
            }

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();

            return $this->buildResponse()
                ->setCode($e->getCode() !== 0 ? $e->getCode() : 500)
                ->setMessage($e->getMessage())
                ->present();
        }

        return $this->buildResponse()
            ->setMessage('Profile updated successfully')
            ->present();
    }
}
