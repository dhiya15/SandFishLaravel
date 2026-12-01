<!-- This file is used to store sidebar items, starting with Backpack\Base 0.9.0 -->
<li class="nav-item"><a class="nav-link" href="{{ backpack_url('dashboard') }}"><i class="la la-home nav-icon"></i> {{ trans('backpack::base.dashboard') }}</a></li>

<li class="nav-title">Registrations</li>
<li class="nav-item"><a class="nav-link" href="{{ backpack_url('registration') }}"><i class="nav-icon la la-address-book"></i> Registrations</a></li>
<li class="nav-item"><a class="nav-link" href="{{ backpack_url('specialty') }}"><i class="nav-icon la la-shapes"></i> Specialties</a></li>
<li class="nav-item"><a class="nav-link" href="{{ route('registration-settings.edit') }}"><i class="nav-icon la la-door-open"></i> Open / close</a></li>

<li class="nav-title">Website</li>
<li class='nav-item'><a class='nav-link' href='{{ backpack_url('magasin') }}'><i class='nav-icon la la-store-alt'></i> Club</a></li>
<li class='nav-item'><a class='nav-link' href='{{ backpack_url('contact') }}'><i class='nav-icon la la-address-card'></i> Contact</a></li>
<li class='nav-item'><a class='nav-link' href='{{ backpack_url('section') }}'><i class='nav-icon la la-puzzle-piece'></i> Sections</a></li>
<li class='nav-item'><a class='nav-link' href='{{ backpack_url('publication') }}'><i class='nav-icon la la-ad'></i> Publications</a></li>

<!--<li class='nav-item'><a class='nav-link' href='{{ backpack_url('user') }}'><i class='nav-icon la la-question'></i> Users</a></li>-->

<li class="nav-item"><a class="nav-link" href="{{ backpack_url('caravan') }}"><i class="nav-icon la la-bus"></i> Caravans</a></li>
