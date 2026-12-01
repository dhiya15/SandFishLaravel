<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Registration extends Model
{
    use \Backpack\CRUD\app\Models\Traits\CrudTrait;
    use HasFactory;

    const STATUS_PENDING = 'pending';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_WAITLISTED = 'waitlisted';
    const STATUS_REFUSED = 'refused';

    const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_ACCEPTED => 'Accepted',
        self::STATUS_WAITLISTED => 'Waiting list',
        self::STATUS_REFUSED => 'Refused',
    ];

    const STATUS_COLORS = [
        self::STATUS_PENDING => 'warning',
        self::STATUS_ACCEPTED => 'success',
        self::STATUS_WAITLISTED => 'info',
        self::STATUS_REFUSED => 'danger',
    ];

    /** Statuses that occupy a seat in a specialty. */
    const SEAT_STATUSES = [self::STATUS_PENDING, self::STATUS_ACCEPTED];

    /** Private disk: children's documents are only reachable through the admin panel. */
    const FILES_DISK = 'local';

    protected $fillable = [
        'reference',
        'specialty_id',
        'season',
        'status',
        'student_full_name',
        'student_birth_date',
        'student_gender',
        'student_school',
        'parent_full_name',
        'parent_email',
        'parent_phone_number',
        'student_photo',
        'student_birth_certificate',
        'notes',
        'admin_notes',
    ];

    protected $casts = [
        'student_birth_date' => 'date:Y-m-d',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    public static function boot()
    {
        parent::boot();
        static::creating(function (Registration $registration) {
            if (empty($registration->reference)) {
                $registration->reference = static::newReference();
            }
            if (empty($registration->season)) {
                $registration->season = Magasin::club()->currentSeason();
            }
        });
        static::deleted(function (Registration $registration) {
            foreach (['student_photo', 'student_birth_certificate'] as $field) {
                if ($registration->$field && !$registration->isLegacyPath($registration->$field)) {
                    Storage::disk(self::FILES_DISK)->delete($registration->$field);
                }
            }
        });
    }

    public static function newReference()
    {
        do {
            $reference = 'SF-' . now()->format('y') . '-' . strtoupper(Str::random(5));
        } while (static::where('reference', $reference)->exists());
        return $reference;
    }

    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Files
    |--------------------------------------------------------------------------
    */

    public function setStudentPhotoAttribute($value)
    {
        $this->storeFile('student_photo', $value, 'photos');
    }

    public function setStudentBirthCertificateAttribute($value)
    {
        $this->storeFile('student_birth_certificate', $value, 'certificates');
    }

    private function storeFile($attribute, $value, $folder)
    {
        if ($value instanceof UploadedFile) {
            $value = $value->store('registrations/' . $folder, self::FILES_DISK);
        }
        $this->attributes[$attribute] = $value;
    }

    /**
     * Registrations made before the redesign stored their files in the public folder.
     */
    public function isLegacyPath($path)
    {
        return Str::startsWith($path, ['/', 'uploads/']);
    }

    public function fileUrl($field)
    {
        return $this->$field ? backpack_url('registration/' . $this->id . '/file/' . $field) : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function age()
    {
        return $this->student_birth_date ? Carbon::parse($this->student_birth_date)->age : null;
    }

    public function statusLabel()
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /*
    |--------------------------------------------------------------------------
    | Backpack columns & buttons
    |--------------------------------------------------------------------------
    */

    public function statusBadge($crud = false)
    {
        $color = self::STATUS_COLORS[$this->status] ?? 'secondary';
        return '<span class="badge badge-pill badge-' . $color . '">' . e($this->statusLabel()) . '</span>';
    }

    public function ageColumn($crud = false)
    {
        $age = $this->age();
        return $age === null ? '-' : $age . ' y';
    }

    public function photoThumb($crud = false)
    {
        if (!$this->student_photo) {
            return '-';
        }
        return '<img src="' . e($this->fileUrl('student_photo')) . '" style="height:44px;width:44px;object-fit:cover;border-radius:50%">';
    }

    public function filesButtons($crud = false)
    {
        $html = '';
        if ($this->student_photo) {
            $html .= '<a class="btn btn-sm btn-link" target="_blank" href="' . e($this->fileUrl('student_photo')) . '"><i class="la la-image"></i> Photo</a>';
        }
        if ($this->student_birth_certificate) {
            $html .= '<a class="btn btn-sm btn-link" target="_blank" href="' . e($this->fileUrl('student_birth_certificate')) . '"><i class="la la-file-pdf"></i> Certificate</a>';
        }
        return $html;
    }

    public function statusButtons($crud = false)
    {
        $buttons = [
            self::STATUS_ACCEPTED => ['la-check', 'Accept', 'text-success'],
            self::STATUS_WAITLISTED => ['la-hourglass-half', 'Waitlist', 'text-info'],
            self::STATUS_REFUSED => ['la-times', 'Refuse', 'text-danger'],
        ];
        $html = '';
        foreach ($buttons as $status => [$icon, $label, $class]) {
            if ($this->status === $status) {
                continue;
            }
            $html .= '<form method="POST" action="' . backpack_url('registration/' . $this->id . '/status') . '" class="d-inline">'
                . csrf_field()
                . '<input type="hidden" name="status" value="' . $status . '">'
                . '<button type="submit" class="btn btn-sm btn-link ' . $class . '"><i class="la ' . $icon . '"></i> ' . $label . '</button></form>';
        }
        return $html;
    }
}
