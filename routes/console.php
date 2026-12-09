<?php

use Illuminate\Support\Facades\Schedule;

// Purge des messages du formulaire au-delà de la durée de conservation (politique de confidentialité).
// 3 h 30 : après la sauvegarde nocturne (2 h 55), pour qu'un message soit sauvegardé jusqu'au bout.
Schedule::command('formulaires:purger')->dailyAt('03:30')->timezone('Europe/Paris');
