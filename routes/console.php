<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('feloosy:tick')->everyFiveMinutes()->withoutOverlapping();
