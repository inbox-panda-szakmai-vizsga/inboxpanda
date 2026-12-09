<?php

namespace App\Models;

use App\Casts\StringArray;
use Database\Factories\TicketCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'pretty_name', 'color_hex', 'required_roles_any', 'required_roles_all'])]
class TicketCategory extends Model
{
    /** @use HasFactory<TicketCategoryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'required_roles_any' => StringArray::class,
            'required_roles_all' => StringArray::class,
        ];
    }

    /**
     * Whether the user's roles satisfy both the "any of" and the "all of" requirements.
     */
    public function isAccessibleBy(User $user): bool
    {
        $roles = $user->roles ?? [];

        if ($this->required_roles_any !== null && $this->required_roles_any !== []
            && array_intersect($this->required_roles_any, $roles) === []) {
            return false;
        }

        return array_diff($this->required_roles_all ?? [], $roles) === [];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'category_id');
    }
}
