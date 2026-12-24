<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('wagateway:sync-nodes')->everyMinute()->withoutOverlapping();
Schedule::command('wagateway:process-campaigns')->everyMinute()->withoutOverlapping();
// Media yang sudah diunduh disimpan permanen (tidak dihapus otomatis).
// Schedule::command('wagateway:prune-media')->dailyAt('02:30')->withoutOverlapping();
