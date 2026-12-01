<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Magasin extends Model
{
    use \Backpack\CRUD\app\Models\Traits\CrudTrait;
    use HasFactory;

    protected $fillable = [
        'logo',
        'name',
        'title',
        'description',
        'footer_short_des',
        'phone',
        'fax',
        'email',
        'country',
        'post_code',
        'address',
        'website',
        'twitter',
        'facebook',
        'instagram',
        'google_plus',
        'latitude',
        'longitude',
        'working_days',
        'working_hours',
        'website_under_maintenance',
        'registration_open',
        'registration_season',
        'registration_opens_at',
        'registration_closes_at',
        'registration_closed_message',
    ];

    protected $casts = [
        'registration_open' => 'boolean',
        'registration_opens_at' => 'datetime',
        'registration_closes_at' => 'datetime',
    ];

    /**
     * The club has a single settings row.
     */
    public static function club()
    {
        return static::find(1) ?? new static();
    }

    /**
     * The season new registrations are filed under, e.g. "2026/2027".
     * Falls back to the school year we are in when the admin did not set one.
     */
    public function currentSeason()
    {
        if (!empty($this->registration_season)) {
            return $this->registration_season;
        }
        $now = now();
        $startYear = $now->month >= 7 ? $now->year : $now->year - 1;
        return $startYear . '/' . ($startYear + 1);
    }

    /**
     * Registrations are open when the switch is on and we are inside the optional date window.
     */
    public function registrationIsOpen()
    {
        if (!$this->registration_open) {
            return false;
        }
        $now = now();
        if ($this->registration_opens_at && $now->lt($this->registration_opens_at)) {
            return false;
        }
        if ($this->registration_closes_at && $now->gt($this->registration_closes_at)) {
            return false;
        }
        return true;
    }

}
