<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sheets:import --scheduled')->dailyAt('02:00')->withoutOverlapping();
