<?php

use App\Console\Commands\Cleanup;
use Illuminate\Support\Facades\Schedule;

// In production the `scheduler` service runs this (deploy/docker-compose.coolify.yml).
Schedule::command(Cleanup::class)->dailyAt('03:30');
