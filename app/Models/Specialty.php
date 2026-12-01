<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Specialty extends Model
{
    use \Backpack\CRUD\app\Models\Traits\CrudTrait;
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'color',
        'min_age',
        'max_age',
        'capacity',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'min_age' => 'integer',
        'max_age' => 'integer',
        'capacity' => 'integer',
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function (Specialty $specialty) {
            // New specialties go to the end of the reorderable list.
            if (!$specialty->lft) {
                $specialty->lft = (int) static::max('lft') + 2;
                $specialty->rgt = $specialty->lft + 1;
                $specialty->depth = 1;
            }
        });
        static::saving(function (Specialty $specialty) {
            if (empty($specialty->slug)) {
                $specialty->slug = static::uniqueSlug($specialty->name, $specialty->id);
            }
        });
    }

    private static function uniqueSlug($name, $ignoreId = null)
    {
        $base = Str::slug($name) ?: 'specialty';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('lft')->orderBy('id');
    }

    /**
     * Registrations that occupy a seat (pending or accepted) in the given season.
     */
    public function seatsTaken($season)
    {
        return $this->registrations()
            ->where('season', $season)
            ->whereIn('status', Registration::SEAT_STATUSES)
            ->count();
    }

    public function acceptsAge($age)
    {
        return ($this->min_age === null || $age >= $this->min_age)
            && ($this->max_age === null || $age <= $this->max_age);
    }

    public function ageRangeLabel()
    {
        if ($this->min_age !== null && $this->max_age !== null) {
            return "{$this->min_age} – {$this->max_age} years";
        }
        if ($this->min_age !== null) {
            return "{$this->min_age}+ years";
        }
        if ($this->max_age !== null) {
            return "Up to {$this->max_age} years";
        }
        return 'All ages';
    }

    public function capacityLabel($crud = false)
    {
        $season = Magasin::club()->currentSeason();
        $taken = $this->seatsTaken($season);
        if ($this->capacity === null) {
            return "$taken / ∞";
        }
        $percent = $this->capacity > 0 ? min(100, round($taken / $this->capacity * 100)) : 100;
        $bar = $percent >= 100 ? 'bg-danger' : ($percent >= 80 ? 'bg-warning' : 'bg-success');
        return '<div style="min-width:120px"><small>' . $taken . ' / ' . $this->capacity . '</small>'
            . '<div class="progress" style="height:6px"><div class="progress-bar ' . $bar . '" style="width:' . $percent . '%"></div></div></div>';
    }

    public function activeBadge($crud = false)
    {
        return $this->is_active
            ? '<span class="badge badge-success">Open</span>'
            : '<span class="badge badge-secondary">Hidden</span>';
    }

    public function toggleActiveButton($crud = false)
    {
        $label = $this->is_active ? 'Hide' : 'Show';
        $icon = $this->is_active ? 'la-eye-slash' : 'la-eye';
        return '<form method="POST" action="' . backpack_url('specialty/' . $this->id . '/toggle') . '" class="d-inline">'
            . csrf_field()
            . '<button type="submit" class="btn btn-sm btn-link"><i class="la ' . $icon . '"></i> ' . $label . '</button></form>';
    }
}
