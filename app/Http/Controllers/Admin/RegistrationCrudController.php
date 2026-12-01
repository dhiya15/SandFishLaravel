<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\RegistrationRequest;
use App\Models\Magasin;
use App\Models\Registration;
use App\Models\Specialty;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RegistrationCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;

    public function setup()
    {
        CRUD::setModel(Registration::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/registration');
        CRUD::setEntityNameStrings('registration', 'registrations');
    }

    /**
     * Filters come from the query string (?season=…&specialty=…&status=…) so they can be
     * bookmarked; Backpack forwards the query string to its ajax search endpoint.
     */
    private function applyFilters($query, Request $request)
    {
        $season = $request->query('season', Magasin::club()->currentSeason());
        if ($season !== 'all') {
            $query->where('season', $season);
        }
        if ($request->filled('specialty')) {
            $query->where('specialty_id', $request->query('specialty'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        return $query;
    }

    protected function setupListOperation()
    {
        $this->applyFilters($this->crud->query, request());
        $this->crud->orderBy('created_at', 'desc');
        $this->crud->addButtonFromView('top', 'registration_filters', 'registration_filters', 'end');

        CRUD::addColumn([
            'name' => 'student_photo',
            'label' => '',
            'type' => 'model_function',
            'function_name' => 'photoThumb',
            'escaped' => false,
            'limit' => 2000,
            'orderable' => false,
        ]);
        CRUD::column('reference')->label('Ref.');
        CRUD::column('student_full_name')->label('Student');
        CRUD::addColumn([
            'name' => 'student_age',
            'label' => 'Age',
            'type' => 'model_function',
            'function_name' => 'ageColumn',
        ]);
        CRUD::addColumn([
            'name' => 'specialty_id',
            'label' => 'Specialty',
            'type' => 'select',
            'entity' => 'specialty',
            'attribute' => 'name',
            'model' => Specialty::class,
        ]);
        CRUD::column('parent_phone_number')->label('Phone');
        CRUD::addColumn([
            'name' => 'status',
            'label' => 'Status',
            'type' => 'model_function',
            'function_name' => 'statusBadge',
            'escaped' => false,
            'limit' => 2000,
        ]);
        CRUD::column('created_at')->label('Received')->type('datetime')->format('DD/MM/YYYY HH:mm');

        $this->crud->addButtonFromModelFunction('line', 'status_buttons', 'statusButtons', 'beginning');
    }

    protected function setupShowOperation()
    {
        $this->crud->set('show.setFromDb', false);

        CRUD::column('reference')->label('Reference');
        CRUD::addColumn([
            'name' => 'status',
            'label' => 'Status',
            'type' => 'model_function',
            'function_name' => 'statusBadge',
            'escaped' => false,
            'limit' => 2000,
        ]);
        CRUD::column('season');
        CRUD::addColumn([
            'name' => 'specialty_id',
            'label' => 'Specialty',
            'type' => 'select',
            'entity' => 'specialty',
            'attribute' => 'name',
            'model' => Specialty::class,
        ]);
        CRUD::addColumn([
            'name' => 'student_photo',
            'label' => 'Photo',
            'type' => 'model_function',
            'function_name' => 'photoThumb',
            'escaped' => false,
            'limit' => 2000,
        ]);
        CRUD::column('student_full_name')->label('Student');
        CRUD::column('student_birth_date')->label('Birth date')->type('date');
        CRUD::addColumn([
            'name' => 'student_age',
            'label' => 'Age',
            'type' => 'model_function',
            'function_name' => 'ageColumn',
        ]);
        CRUD::column('student_gender')->label('Gender');
        CRUD::column('student_school')->label('School');
        CRUD::addColumn([
            'name' => 'files',
            'label' => 'Documents',
            'type' => 'model_function',
            'function_name' => 'filesButtons',
            'escaped' => false,
            'limit' => 2000,
        ]);
        CRUD::column('parent_full_name')->label('Parent');
        CRUD::column('parent_phone_number')->label('Phone');
        CRUD::column('parent_email')->label('E-mail')->type('email');
        CRUD::column('notes')->label('Parent notes');
        CRUD::column('admin_notes')->label('Admin notes');
        CRUD::column('created_at')->label('Received')->type('datetime');

        $this->crud->addButtonFromModelFunction('line', 'status_buttons', 'statusButtons', 'beginning');
    }

    protected function setupCreateOperation()
    {
        CRUD::setValidation(RegistrationRequest::class);

        $club = Magasin::club();

        CRUD::addField([
            'name' => 'specialty_id',
            'label' => 'Specialty',
            'type' => 'select_from_array',
            'options' => Specialty::ordered()->pluck('name', 'id')->toArray(),
            'allows_null' => false,
            'wrapper' => ['class' => 'form-group col-md-4'],
            'tab' => 'Student',
        ]);
        CRUD::addField([
            'name' => 'status',
            'label' => 'Status',
            'type' => 'select_from_array',
            'options' => Registration::STATUSES,
            'default' => Registration::STATUS_ACCEPTED,
            'allows_null' => false,
            'wrapper' => ['class' => 'form-group col-md-4'],
            'tab' => 'Student',
        ]);
        CRUD::addField([
            'name' => 'season',
            'label' => 'Season',
            'type' => 'text',
            'default' => $club->currentSeason(),
            'wrapper' => ['class' => 'form-group col-md-4'],
            'tab' => 'Student',
        ]);
        CRUD::addField([
            'name' => 'student_full_name',
            'label' => 'Full name',
            'type' => 'text',
            'wrapper' => ['class' => 'form-group col-md-6'],
            'tab' => 'Student',
        ]);
        CRUD::addField([
            'name' => 'student_birth_date',
            'label' => 'Birth date',
            'type' => 'date',
            'wrapper' => ['class' => 'form-group col-md-3'],
            'tab' => 'Student',
        ]);
        CRUD::addField([
            'name' => 'student_gender',
            'label' => 'Gender',
            'type' => 'select_from_array',
            'options' => ['male' => 'Boy', 'female' => 'Girl'],
            'allows_null' => true,
            'wrapper' => ['class' => 'form-group col-md-3'],
            'tab' => 'Student',
        ]);
        CRUD::addField([
            'name' => 'student_school',
            'label' => 'School',
            'type' => 'text',
            'tab' => 'Student',
        ]);
        CRUD::addField([
            'name' => 'student_photo',
            'label' => 'Photo (JPG/PNG, max 1 MB)',
            'type' => 'upload',
            'upload' => true,
            'wrapper' => ['class' => 'form-group col-md-6'],
            'tab' => 'Student',
        ]);
        CRUD::addField([
            'name' => 'student_birth_certificate',
            'label' => 'Birth certificate (PDF, max 2 MB)',
            'type' => 'upload',
            'upload' => true,
            'wrapper' => ['class' => 'form-group col-md-6'],
            'tab' => 'Student',
        ]);

        CRUD::addField([
            'name' => 'parent_full_name',
            'label' => 'Parent full name',
            'type' => 'text',
            'tab' => 'Parent',
        ]);
        CRUD::addField([
            'name' => 'parent_phone_number',
            'label' => 'Phone',
            'type' => 'text',
            'wrapper' => ['class' => 'form-group col-md-6'],
            'tab' => 'Parent',
        ]);
        CRUD::addField([
            'name' => 'parent_email',
            'label' => 'E-mail',
            'type' => 'email',
            'wrapper' => ['class' => 'form-group col-md-6'],
            'tab' => 'Parent',
        ]);
        CRUD::addField([
            'name' => 'notes',
            'label' => 'Parent notes',
            'type' => 'textarea',
            'tab' => 'Parent',
        ]);

        CRUD::addField([
            'name' => 'admin_notes',
            'label' => 'Internal notes (never shown to parents)',
            'type' => 'textarea',
            'tab' => 'Admin',
        ]);
    }

    protected function setupUpdateOperation()
    {
        $this->setupCreateOperation();
    }

    public function setStatus(Request $request, $id)
    {
        $request->validate(['status' => ['required', Rule::in(array_keys(Registration::STATUSES))]]);
        $registration = Registration::findOrFail($id);
        $registration->update(['status' => $request->input('status')]);
        \Alert::add('success', "{$registration->student_full_name} → {$registration->statusLabel()}")->flash();
        return redirect()->back();
    }

    /**
     * Documents are stored privately and streamed to logged-in admins only.
     */
    public function file($id, $field)
    {
        abort_unless(in_array($field, ['student_photo', 'student_birth_certificate']), 404);
        $registration = Registration::findOrFail($id);
        $path = $registration->$field;
        abort_unless($path, 404);

        if ($registration->isLegacyPath($path)) {
            return redirect(url($path));
        }
        abort_unless(Storage::disk(Registration::FILES_DISK)->exists($path), 404);
        return Storage::disk(Registration::FILES_DISK)->response($path);
    }

    public function export(Request $request)
    {
        $query = $this->applyFilters(Registration::with('specialty'), $request)->orderBy('created_at');
        $filename = 'registrations-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows accents and Arabic correctly
            fputcsv($out, [
                'Reference', 'Season', 'Specialty', 'Status', 'Student', 'Birth date', 'Age', 'Gender',
                'School', 'Parent', 'Phone', 'E-mail', 'Parent notes', 'Admin notes', 'Received',
            ]);
            $query->chunk(200, function ($registrations) use ($out) {
                foreach ($registrations as $r) {
                    fputcsv($out, [
                        $r->reference,
                        $r->season,
                        optional($r->specialty)->name,
                        $r->statusLabel(),
                        $r->student_full_name,
                        optional($r->student_birth_date)->format('Y-m-d'),
                        $r->age(),
                        $r->student_gender,
                        $r->student_school,
                        $r->parent_full_name,
                        $r->parent_phone_number,
                        $r->parent_email,
                        $r->notes,
                        $r->admin_notes,
                        optional($r->created_at)->format('Y-m-d H:i'),
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
