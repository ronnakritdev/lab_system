
<?php
use Illuminate\Support\Facades\Schedule;

Schedule::command('lab:calibration-remind')->dailyAt('08:00');
