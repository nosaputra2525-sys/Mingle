<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Profil provider (FR-12). provider_type dan verification_status hanya diubah Admin. */
class ProviderProfileService
{
    public function __construct(private ImageUploadService $images) {}

    public static function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'min:3', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'skills' => ['nullable', 'string', 'max:300'],
            'contact' => ['nullable', 'string', 'max:100'],
            'university' => ['nullable', 'string', 'max:150'],
            'nim' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function update(User $user, array $data, ?UploadedFile $photo = null): ProviderProfile
    {
        $profile = $user->providerProfile;
        abort_unless($profile && $profile->isApproved() && $user->is_active, 403);

        $input = Validator::make($data, self::rules())->validate();
        $skills = collect(explode(',', (string) ($input['skills'] ?? '')))
            ->map(fn ($s) => mb_substr(trim(strip_tags($s)), 0, 30))->filter()->unique()->take(8)->values()->all();

        return DB::transaction(function () use ($profile, $user, $input, $skills, $photo) {
            $profile->fill([
                'display_name' => $input['display_name'], 'bio' => $input['bio'] ?? null, 'skills' => $skills,
                'contact' => $input['contact'] ?? null, 'university' => $input['university'] ?? null, 'nim' => $input['nim'] ?? null,
            ]);

            if ($photo) {
                $old = $profile->photo_media_id ? \App\Models\Media::find($profile->photo_media_id) : null;
                $new = $this->images->store($photo, $user, 'Foto '.$input['display_name']);
                $profile->photo_media_id = $new->id;
                $profile->save();
                if ($old) {
                    $this->images->delete($old);
                }
            } else {
                $profile->save();
            }

            AuditLog::record('Ubah profil provider', 'provider_profile', $profile->id, $profile->display_name, null, $user->id);

            return $profile;
        });
    }
}
