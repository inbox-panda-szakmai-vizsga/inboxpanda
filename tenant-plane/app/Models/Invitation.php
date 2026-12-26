<?php

namespace App\Models;

use App\Casts\StringArray;
use App\Notifications\UserInviteNotification;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Notification;

#[Fillable(['email', 'roles', 'token_hash'])]
#[Hidden(['token_hash'])]
class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'roles' => StringArray::class,
        ];
    }

    /**
     * @param  string[]  $roles
     * @return array{self, string}
     */
    public static function generate(string $email, array $roles, Workspace $workspace, ?User $inviter = null): array
    {
        $token = \Str::random(64);

        $invitation = \DB::transaction(function () use ($email, $roles, $workspace, $inviter, $token) {
            $workspace->invitations()->where('email', $email)->delete();
            $invite = $workspace->invitations()->make([
                'email' => $email,
                'roles' => $roles,
                'token_hash' => hash('sha256', $token),
            ]);

            if ($inviter !== null) {
                $invite->inviter()->associate($inviter);
            }

            $invite->save();

            return $invite;
        });

        return [$invitation, $token];
    }

    public function send(string $token)
    {
        Notification::route('mail', $this->email)->notify(new UserInviteNotification($token, $this));
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
