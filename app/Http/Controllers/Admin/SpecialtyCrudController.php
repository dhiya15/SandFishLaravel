<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\SpecialtyRequest;
use App\Models\Specialty;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

class SpecialtyCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ReorderOperation;

    /** Icons offered in the form; any Material Design Icon name also works. */
    const ICONS = [
        'mdi-robot' => 'Robotics',
        'mdi-chip' => 'Electronics',
        'mdi-code-braces' => 'Programming',
        'mdi-telescope' => 'Astronomy',
        'mdi-flask-outline' => 'Chemistry',
        'mdi-atom' => 'Physics',
        'mdi-dna' => 'Biology',
        'mdi-rocket-launch' => 'Space',
        'mdi-printer-3d' => '3D printing',
        'mdi-drone' => 'Drones',
        'mdi-leaf' => 'Environment',
        'mdi-calculator-variant' => 'Mathematics',
        'mdi-palette' => 'Arts',
        'mdi-lightbulb-on-outline' => 'Innovation',
        'mdi-puzzle-outline' => 'Discovery',
        'mdi-rocket-launch-outline' => 'Advanced projects',
    ];

    public function setup()
    {
        CRUD::setModel(Specialty::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/specialty');
        CRUD::setEntityNameStrings('specialty', 'specialties');
    }

    protected function setupListOperation()
    {
        $this->crud->orderBy('lft');
        CRUD::column('name');
        CRUD::addColumn([
            'name' => 'age_range',
            'label' => 'Ages',
            'type' => 'model_function',
            'function_name' => 'ageRangeLabel',
        ]);
        CRUD::addColumn([
            'name' => 'capacity',
            'label' => 'Seats (this season)',
            'type' => 'model_function',
            'function_name' => 'capacityLabel',
            'escaped' => false,
            'limit' => 2000,
        ]);
        CRUD::addColumn([
            'name' => 'is_active',
            'label' => 'Visibility',
            'type' => 'model_function',
            'function_name' => 'activeBadge',
            'escaped' => false,
            'limit' => 2000,
        ]);
        $this->crud->addButtonFromModelFunction('line', 'toggle_active', 'toggleActiveButton', 'beginning');
    }

    protected function setupCreateOperation()
    {
        CRUD::setValidation(SpecialtyRequest::class);

        CRUD::addField([
            'name' => 'name',
            'label' => 'Name',
            'type' => 'text',
            'attributes' => ['placeholder' => 'e.g. Robotics & Arduino'],
            'wrapper' => ['class' => 'form-group col-md-8'],
        ]);
        CRUD::addField([
            'name' => 'is_active',
            'label' => 'Visible on the registration page',
            'type' => 'checkbox',
            'default' => true,
            'wrapper' => ['class' => 'form-group col-md-4 d-flex align-items-end'],
        ]);
        CRUD::addField([
            'name' => 'description',
            'label' => 'Short description',
            'type' => 'textarea',
            'attributes' => ['rows' => 3, 'placeholder' => 'What will the children learn?'],
        ]);
        CRUD::addField([
            'name' => 'min_age',
            'label' => 'Minimum age',
            'type' => 'number',
            'attributes' => ['min' => 3, 'max' => 99],
            'hint' => 'Leave empty for no limit.',
            'wrapper' => ['class' => 'form-group col-md-4'],
        ]);
        CRUD::addField([
            'name' => 'max_age',
            'label' => 'Maximum age',
            'type' => 'number',
            'attributes' => ['min' => 3, 'max' => 99],
            'hint' => 'Leave empty for no limit.',
            'wrapper' => ['class' => 'form-group col-md-4'],
        ]);
        CRUD::addField([
            'name' => 'capacity',
            'label' => 'Seats per season',
            'type' => 'number',
            'attributes' => ['min' => 0],
            'hint' => 'Leave empty for unlimited seats.',
            'wrapper' => ['class' => 'form-group col-md-4'],
        ]);
        CRUD::addField([
            'name' => 'icon',
            'label' => 'Icon',
            'type' => 'select_from_array',
            'options' => self::ICONS,
            'allows_null' => true,
            'default' => 'mdi-lightbulb-on-outline',
            'wrapper' => ['class' => 'form-group col-md-6'],
        ]);
        CRUD::addField([
            'name' => 'color',
            'label' => 'Accent color',
            'type' => 'color',
            'default' => '#6366f1',
            'wrapper' => ['class' => 'form-group col-md-6'],
        ]);
    }

    protected function setupUpdateOperation()
    {
        $this->setupCreateOperation();
    }

    protected function setupReorderOperation()
    {
        CRUD::set('reorder.label', 'name');
        CRUD::set('reorder.max_level', 1);
    }

    public function toggle($id)
    {
        $specialty = Specialty::findOrFail($id);
        $specialty->update(['is_active' => !$specialty->is_active]);
        \Alert::add('success', $specialty->is_active
            ? "“{$specialty->name}” is now visible on the registration page."
            : "“{$specialty->name}” is now hidden from the registration page.")->flash();
        return redirect()->back();
    }
}
